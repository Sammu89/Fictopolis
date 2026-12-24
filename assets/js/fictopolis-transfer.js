/**
 * Sends the files of an import in small pieces, so they can be larger than the
 * server accepts in one request, and downloads the files of an export.
 *
 * Without this script, the forms send a single file in one request.
 */
(function() {
	'use strict';

	const { __, sprintf } = wp.i18n;
	const config = window.fictopTransfer;
	const MAX_ATTEMPTS = 6;
	const MIN_CHUNK = 64 * 1024;

	const wait = (seconds) => new Promise((resolve) => setTimeout(resolve, seconds * 1000));

	/**
	 * Send one request, and repeat it when the connection or the web server fails.
	 *
	 * @param {Object}   fields  Fields of the request.
	 * @param {Function} onRetry Called before each repetition.
	 * @return {Promise<Object>} Data of the answer.
	 */
	async function request(fields, onRetry) {
		const body = new FormData();
		Object.entries({ action: config.action, nonce: config.nonce, ...fields }).forEach(([name, value]) => body.append(name, value));

		for (let attempt = 1; ; attempt++) {
			let status = 0;
			let answer = null;
			try {
				const response = await fetch(config.ajaxUrl, { method: 'POST', body, credentials: 'same-origin' });
				status = response.status;
				answer = await response.json();
			} catch (error) {
				// No connection, or an error page of the web server.
			}

			if (answer?.success) {
				return answer.data.data;
			}
			if (answer?.data?.message) {
				throw new Error(answer.data.message);
			}
			if (413 === status) {
				throw Object.assign(new Error(__('The server refuses even small pieces of the file. Ask your host to raise the upload limit.', 'fictopolis')), { isTooLarge: true });
			}
			if (attempt === MAX_ATTEMPTS) {
				throw new Error(__('The connection to the server failed. Try again. Stories that already arrived are not repeated.', 'fictopolis'));
			}
			onRetry();
			await wait(2 * attempt);
		}
	}

	/**
	 * Get the first line of a file when it is a part of an export.
	 *
	 * @param {File} file File.
	 * @return {Promise<string>} Empty for any other file.
	 */
	async function readHeader(file) {
		const text = await file.slice(0, config.header).text();
		const end = text.indexOf('\n');
		const line = text.slice(0, end + 1);

		return line.startsWith('{') && line.includes(config.format) ? line : '';
	}

	/**
	 * Send the chosen files.
	 *
	 * @param {string}   kind  Kind of file.
	 * @param {File[]}   files Files.
	 * @param {Function} show  Shows a text and the sent fraction.
	 * @return {Promise<string>} Token to import them.
	 */
	async function upload(kind, files, show) {
		const retrying = () => show(__('The connection failed. Trying again…', 'fictopolis'));
		const list = await Promise.all(files.map(async (file) => ({ size: file.size, header: await readHeader(file) })));
		const plan = await request({ step: 'start', kind, files: JSON.stringify(list) }, retrying);

		// The parts without their first lines, one after the other, are the exported file.
		const whole = new Blob(plan.files.map(({ index, skip }) => files[index].slice(skip)));
		let chunk = plan.chunk;
		let sent = 0;
		while (sent < plan.bytes) {
			/* translators: %d: percentage */
			show(sprintf(__('Sending: %d%%. Keep this page open.', 'fictopolis'), Math.floor((100 * sent) / plan.bytes)), sent / plan.bytes);
			try {
				const answer = await request({ step: 'chunk', token: plan.token, offset: sent, chunk: whole.slice(sent, sent + chunk) }, retrying);
				sent = answer.received;
			} catch (error) {
				// The web server may have a lower limit than the one PHP knows.
				if (!error.isTooLarge || chunk <= MIN_CHUNK) {
					throw error;
				}
				chunk = Math.max(MIN_CHUNK, Math.floor(chunk / 2));
			}
		}

		return plan.token;
	}

	/**
	 * Import the sent files, in as many requests as it takes.
	 *
	 * @param {string}   token  Token.
	 * @param {string}   dryRun "1" to only check the files.
	 * @param {Function} show   Shows a text.
	 */
	async function importFiles(token, dryRun, show) {
		show(__('Importing. This can take a few minutes. Keep this page open.', 'fictopolis'));
		for (;;) {
			const answer = await request({ step: 'import', token, dry_run: dryRun }, () => {});
			if (answer.finished) {
				return;
			}
			if (answer.busy) {
				await wait(5);
				continue;
			}
			/* translators: %d: number of stories */
			show(sprintf(__('Importing. Stories so far: %d. Keep this page open.', 'fictopolis'), answer.stories));
		}
	}

	function initImport(form) {
		const input = form.querySelector('input[type="file"]');
		const button = form.querySelector('[type="submit"]');
		const status = document.createElement('div');
		const text = document.createElement('p');
		const bar = document.createElement('progress');
		status.className = 'fictop-transfer-status';
		text.setAttribute('role', 'status');
		status.append(text, bar);
		status.hidden = true;
		form.append(status);
		input.multiple = 'settings' !== form.dataset.fictopTransfer;

		const show = (message, fraction) => {
			text.textContent = message;
			if (undefined === fraction) {
				bar.removeAttribute('value');
			} else {
				bar.value = fraction;
			}
		};
		const warn = (event) => event.preventDefault();

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			const files = Array.from(input.files);
			const dryRun = form.elements.dry_run?.checked ? '1' : '';
			button.disabled = true;
			input.disabled = true;
			status.hidden = false;
			bar.hidden = false;
			status.classList.remove('is-error');
			show(__('Checking the files…', 'fictopolis'));
			window.addEventListener('beforeunload', warn);
			try {
				await importFiles(await upload(form.dataset.fictopTransfer, files, show), dryRun, show);
				window.removeEventListener('beforeunload', warn);
				// The page shows the result, which the server kept.
				window.location.hash = '';
				window.location.reload();
			} catch (error) {
				window.removeEventListener('beforeunload', warn);
				bar.hidden = true;
				status.classList.add('is-error');
				text.textContent = error.message;
				button.disabled = false;
				input.disabled = false;
			}
		});
	}

	function initDownloads(button) {
		button.hidden = false;
		button.addEventListener('click', async () => {
			button.disabled = true;
			for (const link of button.closest('.fictop-export-parts').querySelectorAll('a')) {
				link.click();
				// Browsers ignore downloads that start at the same time.
				await wait(1);
			}
			button.disabled = false;
		});
	}

	document.querySelectorAll('form[data-fictop-transfer]').forEach(initImport);
	document.querySelectorAll('[data-fictop-download-all]').forEach(initDownloads);
})();
