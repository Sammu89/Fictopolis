/**
 * Exports and imports in many short requests, because small servers stop long ones,
 * and sends the files of an import in small pieces, because they refuse large ones.
 *
 * Without this script, the forms do everything in one request.
 */
(function() {
	'use strict';

	const { __, sprintf } = wp.i18n;
	const config = window.fictopTransfer;
	const MAX_ATTEMPTS = 6;
	const MIN_CHUNK = 64 * 1024;
	const PIECES_TO_GROW = 10;

	const wait = (seconds) => new Promise((resolve) => setTimeout(resolve, seconds * 1000));

	/**
	 * Send one request, and repeat it when the connection or the web server fails.
	 *
	 * @param {Object}   fields   Fields of the request.
	 * @param {Function} onRetry  Called before each repetition.
	 * @param {number}   attempts How many times to try.
	 * @return {Promise<Object>} Data of the answer.
	 */
	async function request(fields, onRetry, attempts = MAX_ATTEMPTS) {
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
			if (attempt === attempts) {
				throw Object.assign(new Error('import' === fields.step
					? __('The connection to the server failed. Try again. Stories that already arrived are not repeated.', 'fictopolis')
					: __('The connection to the server failed. Try again.', 'fictopolis')), { isConnection: true });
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
		let largest = plan.chunk;
		let chunk = largest;
		let pieces = 0;
		let sent = 0;
		while (sent < plan.bytes) {
			/* translators: %d: percentage */
			show(sprintf(__('Sending: %d%%. Keep this page open.', 'fictopolis'), Math.floor((100 * sent) / plan.bytes)), sent / plan.bytes);
			try {
				const answer = await request({ step: 'chunk', token: plan.token, offset: sent, chunk: whole.slice(sent, sent + chunk) }, retrying, chunk > MIN_CHUNK ? 2 : MAX_ATTEMPTS);
				sent = answer.received;
				if (++pieces >= PIECES_TO_GROW) {
					pieces = 0;
					chunk = Math.min(largest, chunk * 2);
				}
			} catch (error) {
				// The web server may have a lower limit than the one PHP knows, or close slow connections.
				if ((!error.isTooLarge && !error.isConnection) || chunk <= MIN_CHUNK) {
					throw error;
				}
				pieces = 0;
				chunk = Math.max(MIN_CHUNK, Math.floor(chunk / 2));
				if (error.isTooLarge) {
					largest = chunk;
				}
			}
		}

		return plan.token;
	}

	/**
	 * Repeat a request until the server finished the work.
	 *
	 * @param {Object}   fields   Fields of the request.
	 * @param {Function} progress Shows how much is done, as a fraction.
	 */
	async function finish(fields, progress) {
		for (;;) {
			const answer = await request(fields, () => {});
			if (answer.finished) {
				return;
			}
			if (answer.busy) {
				await wait(3);
				continue;
			}
			progress(answer.done / answer.total);
		}
	}

	async function importFiles(form, show) {
		const files = Array.from(form.querySelector('input[type="file"]').files);
		const dryRun = form.elements.dry_run?.checked ? '1' : '';
		show(__('Checking the files…', 'fictopolis'));
		const token = await upload(form.dataset.fictopImport, files, show);

		show(__('Importing. This can take a few minutes. Keep this page open.', 'fictopolis'));
		await finish({ step: 'import', token, dry_run: dryRun }, (done) => {
			/* translators: %d: percentage */
			show(sprintf(__('Importing: %d%%. Keep this page open.', 'fictopolis'), Math.floor(100 * done)), done);
		});
	}

	async function exportFiles(form, show) {
		const kind = form.dataset.fictopExport;
		const fields = { step: 'start_export', kind };
		['which', 'story_ids', 'part_size'].forEach((name) => {
			fields[name] = form.elements[name]?.value ?? '';
		});
		fields.with_readers = form.elements.with_readers?.checked ? '1' : '';

		show(__('Exporting. This can take a few minutes. Keep this page open.', 'fictopolis'));
		const { token } = await request(fields, () => {});
		await finish({ step: 'export', kind, token }, (done) => {
			/* translators: %d: percentage */
			show(sprintf(__('Exporting: %d%%. Keep this page open.', 'fictopolis'), Math.floor(100 * done)), done);
		});
	}

	/**
	 * Do the work of a form without leaving the page, and show the progress.
	 *
	 * @param {HTMLFormElement} form Form.
	 * @param {Function}        work Gets the form, and a function that shows a text and the done fraction.
	 */
	function initForm(form, work) {
		const button = form.querySelector('[type="submit"]');
		const input = form.querySelector('input[type="file"]');
		const status = document.createElement('div');
		const text = document.createElement('p');
		const bar = document.createElement('progress');
		status.className = 'fictop-transfer-status';
		text.setAttribute('role', 'status');
		status.append(text, bar);
		status.hidden = true;
		form.append(status);

		const show = (message, fraction) => {
			text.textContent = message;
			if (undefined === fraction) {
				bar.removeAttribute('value');
			} else {
				bar.value = fraction;
			}
		};
		const warn = (event) => event.preventDefault();
		const setBusy = (isBusy) => {
			button.disabled = isBusy;
			if (input) {
				input.disabled = isBusy;
			}
			window[isBusy ? 'addEventListener' : 'removeEventListener']('beforeunload', warn);
		};

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			setBusy(true);
			status.hidden = false;
			bar.hidden = false;
			status.classList.remove('is-error');
			try {
				await work(form, show);
				window.removeEventListener('beforeunload', warn);
				// The page shows the result, which the server kept.
				window.location.hash = form.dataset.fictopExport ? form.parentElement.id : '';
				window.location.reload();
			} catch (error) {
				setBusy(false);
				bar.hidden = true;
				status.classList.add('is-error');
				text.textContent = error.message;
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

	document.querySelectorAll('form[data-fictop-import]').forEach((form) => {
		form.querySelector('input[type="file"]').multiple = 'settings' !== form.dataset.fictopImport;
		initForm(form, importFiles);
	});
	document.querySelectorAll('form[data-fictop-export]').forEach((form) => initForm(form, exportFiles));
	document.querySelectorAll('[data-fictop-download-all]').forEach(initDownloads);
})();
