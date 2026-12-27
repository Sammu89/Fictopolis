/**
 * Fictopolis - The cover of a story, chapter or series: a picture or a drawing
 *
 * The server draws the backgrounds. This script puts the figures, the colours and the title
 * on them, and sends the choices as JSON: see Fictop_Cover_Maker.
 *
 * @package Fictopolis
 * @since 1.0.93
 */

(function($) {
	'use strict';

	const { __, sprintf } = wp.i18n;
	const config = window.fictopCoverMaker;
	const backgrounds = {};
	const PAGE = { width: 200, height: 300 };
	const MAX_UNDO = 40;

	function escapeHtml(text) {
		const element = document.createElement('div');
		element.textContent = text;
		return element.innerHTML;
	}

	function limit(value, min, max) {
		return Math.max(min, Math.min(max, Math.round(value)));
	}

	function color(index) {
		return 'var(' + config.properties[index] + ')';
	}

	function setColors(element, colors) {
		config.properties.forEach(function(property, index) {
			element.style.setProperty(property, colors[index]);
		});
	}

	/** Get the backgrounds of a version. Each version comes from the server once. */
	function loadBackgrounds(variant) {
		if (!backgrounds[variant]) {
			backgrounds[variant] = fetch(config.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: new URLSearchParams({ action: 'fictop_cover_backgrounds', nonce: config.nonce, variant: variant })
			}).then(function(response) {
				return response.json();
			}).then(function(answer) {
				if (!answer.success) {
					throw new Error(answer.data && answer.data.message);
				}
				return answer.data.data;
			}).catch(function(error) {
				delete backgrounds[variant];
				throw error;
			});
		}
		return backgrounds[variant];
	}

	/** Same result as Fictop_Auto_Cover::render(), without the colours. */
	function getCover(shapes, title, framed, lonelyTitle) {
		const letter = lonelyTitle && lonelyTitle.match(/[\p{L}\p{N}]\p{M}*/u);

		return '<span class="fictop-auto-cover' + (framed ? ' fictop-auto-cover--framed' : '') + (letter ? ' fictop-auto-cover--plain' : '') + '">' +
			'<svg viewBox="0 0 200 300" preserveAspectRatio="xMidYMax slice" focusable="false">' + shapes + '</svg>' +
			(title ? '<span class="fictop-auto-cover-title">' + escapeHtml(title) + '</span>' : '') +
			(letter ? '<span class="fictop-auto-cover-letter is-alone">' + letter[0] + '</span>' : '') + '</span>';
	}

	function getFigure(figure, attributes, mark) {
		const start = 'translate(' + (figure.x - figure.size / 2) + ' ' + (figure.y - figure.size / 2) + ') scale(' + figure.size / 100 + ')';

		return '<g transform="' + start + '" ' + attributes + '>' +
			(attributes ? '<path d="M-6 -6h112v112H-6z" fill="transparent"/>' : '') +
			'<path d="' + config.figures[figure.figure] + '" fill="' + color(figure.color) + '" fill-rule="evenodd"/>' +
			(mark ? '<path class="fictop-cover-maker-mark" d="M-6 -6h112v112H-6z"/>' : '') + '</g>';
	}

	/* ------------------------------------------------------------------
	   The window where people draw
	   ------------------------------------------------------------------ */

	function createMaker(dialog) {
		const stage = dialog.querySelector('.fictop-cover-maker-stage');
		const get = function(selector) {
			return dialog.querySelector(selector);
		};
		const list = function(name) {
			return get('[data-maker-list="' + name + '"]');
		};
		const text = function(name, value) {
			get('[data-maker-text="' + name + '"]').textContent = value;
		};
		const action = function(name) {
			return get('[data-maker-action="' + name + '"]');
		};

		let design;
		let shapes;
		let title;
		let onUse;
		let selected = -1;
		let tab = 'background';
		let undo = [];
		let isChanging = false;
		let drag = null;

		function remember() {
			undo.push(JSON.stringify(design));
			undo = undo.slice(-MAX_UNDO);
		}

		// A slider, a colour or a drag is one step, however many times it moves.
		function startChange() {
			if (!isChanging) {
				remember();
				isChanging = true;
			}
		}

		function endChange() {
			isChanging = false;
			show();
		}

		function getHtml(isStage) {
			return getCover(
				shapes[design.background] + design.figures.map(function(figure, index) {
					const attributes = isStage ? 'data-figure="' + index + '" tabindex="0" role="button" aria-label="' + escapeHtml(config.figureNames[figure.figure]) + '"' : '';
					return getFigure(figure, attributes, isStage && tab === 'figures' && index === selected);
				}).join(''),
				design.title ? title : '',
				design.background === 'frame',
				// Without a title and without a drawing, the cover keeps the first letter.
				!design.title && !design.figures.length && ['flat', 'frame'].indexOf(design.background) !== -1 ? title : ''
			);
		}

		function showStage() {
			setColors(dialog, design.colors);
			stage.innerHTML = getHtml(true);
		}

		function getContrast(first, second) {
			const light = [first, second].map(function(hex) {
				const parts = [1, 3, 5].map(function(start) {
					const value = parseInt(hex.substr(start, 2), 16) / 255;
					return value <= 0.03928 ? value / 12.92 : Math.pow((value + 0.055) / 1.055, 2.4);
				});
				return 0.2126 * parts[0] + 0.7152 * parts[1] + 0.0722 * parts[2] + 0.05;
			});
			return Math.max(light[0], light[1]) / Math.min(light[0], light[1]);
		}

		function showContrast() {
			text('contrast', design.title && getContrast(design.colors[0], design.colors[1]) < 3 ? __('The title is hard to read on this background. Choose a lighter or a darker color.', 'fictopolis') : '');
		}

		function show() {
			const isFull = design.figures.length >= config.maxFigures;
			const figure = design.figures[selected];

			showStage();
			dialog.querySelectorAll('[data-maker-tab]').forEach(function(button) {
				const isCurrent = button.dataset.makerTab === tab;
				button.setAttribute('aria-selected', isCurrent);
				document.getElementById(button.getAttribute('aria-controls')).hidden = !isCurrent;
			});
			action('undo').disabled = !undo.length;
			action('variant').disabled = design.background === 'flat';
			get('[data-maker-field="title"]').checked = design.title;

			Object.keys(config.backgrounds).forEach(function(key) {
				const button = list('background').querySelector('[data-background="' + key + '"]');
				button.setAttribute('aria-pressed', key === design.background);
				button.querySelector('span').innerHTML = getCover(shapes[key], '', false);
			});

			/* translators: %d: largest number of figures on a cover */
			text('figures', sprintf(isFull ? __('The cover already has %d figures. Take one off to add another.', 'fictopolis') : __('Choose up to %d. Drag them on the cover to place them.', 'fictopolis'), config.maxFigures));
			list('figures').querySelectorAll('button').forEach(function(button) {
				button.disabled = isFull;
			});
			get('.fictop-cover-maker-figure').hidden = !figure;
			if (figure) {
				text('figure', config.figureNames[figure.figure]);
				get('[data-maker-field="size"]').value = figure.size;
				dialog.querySelectorAll('[data-maker-color]').forEach(function(button) {
					button.setAttribute('aria-pressed', Number(button.dataset.makerColor) === figure.color);
				});
			}

			list('palettes').querySelectorAll('button').forEach(function(button) {
				button.setAttribute('aria-pressed', config.palettes[button.dataset.palette].join() === design.colors.join());
			});
			dialog.querySelectorAll('[data-maker-own]').forEach(function(input) {
				input.value = design.colors[input.dataset.makerOwn];
			});
			showContrast();
		}

		/** Change to another version of the backgrounds, and then change the design. */
		function useVariant(variant, change) {
			loadBackgrounds(variant).then(function(loaded) {
				remember();
				shapes = loaded;
				design.variant = variant;
				change();
				show();
			}).catch(showError);
		}

		function showError() {
			window.FictopMessages.show('error', __('The backgrounds could not be loaded. Please try again.', 'fictopolis'));
		}

		function random(count) {
			return Math.floor(Math.random() * count);
		}

		const actions = {
			close: function() {
				dialog.close();
			},
			use: function() {
				onUse(design, getHtml(false));
				dialog.close();
			},
			undo: function() {
				const previous = JSON.parse(undo[undo.length - 1]);
				loadBackgrounds(previous.variant).then(function(loaded) {
					undo.pop();
					shapes = loaded;
					design = previous;
					selected = Math.min(selected, design.figures.length - 1);
					show();
				}).catch(showError);
			},
			variant: function() {
				useVariant((design.variant + 1) % config.variants, function() {});
			},
			random: function() {
				useVariant(random(config.variants), function() {
					const names = Object.keys(config.backgrounds).filter(function(name) {
						return name !== 'flat' && name !== design.background;
					});
					design.background = names[random(names.length)];
					design.colors = config.palettes[random(config.palettes.length)].slice();
					design.figures = [];
					selected = -1;
				});
			},
			front: function() {
				remember();
				design.figures.push(design.figures.splice(selected, 1)[0]);
				selected = design.figures.length - 1;
				show();
			},
			delete: function() {
				remember();
				design.figures.splice(selected, 1);
				selected = design.figures.length - 1;
				show();
			}
		};

		function fillLists() {
			list('background').innerHTML = Object.keys(config.backgrounds).map(function(key) {
				return '<button type="button" data-background="' + key + '"><span></span>' + escapeHtml(config.backgrounds[key]) + '</button>';
			}).join('');
			list('figures').innerHTML = Object.keys(config.figures).map(function(key) {
				return '<button type="button" data-add-figure="' + key + '"><svg viewBox="0 0 100 100" aria-hidden="true"><path d="' + config.figures[key] + '" fill-rule="evenodd"/></svg>' + escapeHtml(config.figureNames[key]) + '</button>';
			}).join('');
			list('palettes').innerHTML = config.palettes.map(function(colors, index) {
				/* translators: %d: number of a set of colors */
				return '<button type="button" data-palette="' + index + '" aria-label="' + escapeHtml(sprintf(__('Colors %d', 'fictopolis'), index + 1)) + '"><span class="fictop-cover-maker-palette">' +
					[0, 2, 3, 1].map(function(position) {
						return '<i style="background:' + colors[position] + '"></i>';
					}).join('') + '</span></button>';
			}).join('');
		}

		dialog.addEventListener('click', function(event) {
			const button = event.target.closest('button');
			if (!button) {
				return;
			}

			const data = button.dataset;
			if (data.makerAction) {
				actions[data.makerAction]();
			} else if (data.makerTab) {
				tab = data.makerTab;
				show();
			} else if (data.background) {
				remember();
				design.background = data.background;
				show();
			} else if (data.addFigure) {
				remember();
				design.figures.push({ figure: data.addFigure, x: 100, y: 190, size: 80, color: 1 });
				selected = design.figures.length - 1;
				show();
			} else if (data.makerColor) {
				remember();
				design.figures[selected].color = Number(data.makerColor);
				show();
			} else if (data.palette) {
				remember();
				design.colors = config.palettes[data.palette].slice();
				show();
			}
		});

		dialog.addEventListener('input', function(event) {
			const data = event.target.dataset;
			if (data.makerField === 'size') {
				startChange();
				design.figures[selected].size = Number(event.target.value);
				showStage();
			} else if (data.makerOwn) {
				startChange();
				design.colors[data.makerOwn] = event.target.value;
				showStage();
				showContrast();
			}
		});

		dialog.addEventListener('change', function(event) {
			if (event.target.dataset.makerField === 'title') {
				remember();
				design.title = event.target.checked;
				show();
			} else {
				endChange();
			}
		});

		stage.addEventListener('pointerdown', function(event) {
			const element = event.target.closest('[data-figure]');
			if (!element) {
				return;
			}
			event.preventDefault();
			selected = Number(element.dataset.figure);
			tab = 'figures';
			drag = {
				x: event.clientX,
				y: event.clientY,
				figureX: design.figures[selected].x,
				figureY: design.figures[selected].y,
				scale: PAGE.width / stage.clientWidth
			};
			show();
			stage.setPointerCapture(event.pointerId);
		});

		stage.addEventListener('pointermove', function(event) {
			if (!drag) {
				return;
			}
			startChange();
			design.figures[selected].x = limit(drag.figureX + (event.clientX - drag.x) * drag.scale, 0, PAGE.width);
			design.figures[selected].y = limit(drag.figureY + (event.clientY - drag.y) * drag.scale, 0, PAGE.height);
			showStage();
		});

		['pointerup', 'pointercancel'].forEach(function(name) {
			stage.addEventListener(name, function() {
				if (drag) {
					drag = null;
					endChange();
				}
			});
		});

		// The drawing is made again at each move, so the finger loses the touch-action of the figure.
		stage.addEventListener('touchstart', function(event) {
			if (event.target.closest('[data-figure]')) {
				event.preventDefault();
			}
		}, { passive: false });

		stage.addEventListener('keydown', function(event) {
			const element = event.target.closest('[data-figure]');
			const move = { ArrowLeft: [-4, 0], ArrowRight: [4, 0], ArrowUp: [0, -4], ArrowDown: [0, 4] }[event.key];
			if (!element || (!move && event.key !== 'Enter' && event.key !== ' ')) {
				return;
			}
			event.preventDefault();
			selected = Number(element.dataset.figure);
			tab = 'figures';
			if (move) {
				const figure = design.figures[selected];
				remember();
				figure.x = limit(figure.x + move[0], 0, PAGE.width);
				figure.y = limit(figure.y + move[1], 0, PAGE.height);
			}
			show();
			stage.querySelector('[data-figure="' + selected + '"]').focus();
		});

		fillLists();

		return {
			open: function(startDesign, startTitle, whenUsed) {
				const next = startDesign || {
					background: 'hills',
					variant: random(config.variants),
					title: true,
					colors: config.palettes[random(config.palettes.length)].slice(),
					figures: []
				};
				loadBackgrounds(next.variant).then(function(loaded) {
					design = next;
					shapes = loaded;
					title = startTitle;
					onUse = whenUsed;
					selected = design.figures.length - 1;
					tab = 'background';
					undo = [];
					dialog.showModal();
					show();
				}).catch(showError);
			}
		};
	}

	/* ------------------------------------------------------------------
	   The field in the form
	   ------------------------------------------------------------------ */

	function initField(field, maker) {
		const preview = field.querySelector('.fictop-cover-field-preview');
		const image = field.querySelector('.fictop-cover-field-image');
		const drawing = field.querySelector('.fictop-cover-field-drawing');
		const plain = field.querySelector('.fictop-cover-field-plain');
		const state = field.querySelector('.fictop-cover-field-state');
		const url = field.querySelector('input[type="url"]');
		const input = field.querySelector('input[type="hidden"]');
		const titleField = document.getElementById(field.dataset.titleField);
		const button = function(name) {
			return field.querySelector('[data-cover-action="' + name + '"]');
		};

		function show() {
			const kind = url.value.trim() ? 'image' : (input.value ? 'drawing' : 'plain');

			image.hidden = kind !== 'image';
			drawing.hidden = kind !== 'drawing';
			plain.hidden = kind !== 'plain';
			if (kind === 'image' && image.getAttribute('src') !== url.value.trim()) {
				image.src = url.value.trim();
			}
			state.textContent = {
				image: __('The cover is your image.', 'fictopolis'),
				drawing: __('The cover is your drawing.', 'fictopolis'),
				plain: plain.querySelector('.fictop-auto-cover') ? __('The cover is automatic until you choose another one.', 'fictopolis') : ''
			}[kind];
			button('draw').textContent = kind === 'drawing' ? __('Change the drawing', 'fictopolis') : __('Draw the cover', 'fictopolis');
			button('remove').hidden = kind === 'plain';
		}

		function setValues(imageUrl, design) {
			url.value = imageUrl;
			input.value = design;
			input.dispatchEvent(new Event('change', { bubbles: true }));
			show();
		}

		function draw() {
			maker.open(input.value ? JSON.parse(input.value) : null, titleField ? titleField.value.trim() : '', function(design, html) {
				drawing.innerHTML = html;
				setColors(drawing, design.colors);
				// The server drew the first one with its own colours.
				setValues('', JSON.stringify(design));
			});
		}

		button('draw').addEventListener('click', draw);
		button('remove').addEventListener('click', function() {
			setValues('', '');
		});
		if (button('upload')) {
			button('upload').addEventListener('click', function() {
				$(preview).triggerHandler('click');
			});
			// A click on a drawing changes the drawing. The buttons are there for the keyboard.
			preview.addEventListener('click', function(event) {
				if (!drawing.hidden) {
					event.stopImmediatePropagation();
					draw();
				}
			}, true);
		}

		// jQuery also hears the change that the uploader makes with jQuery.
		$(url).on('input change', function() {
			if (url.value.trim() && input.value) {
				input.value = '';
			}
			show();
		});

		if (titleField) {
			titleField.addEventListener('input', function() {
				field.querySelectorAll('.fictop-auto-cover-title').forEach(function(element) {
					element.textContent = titleField.value;
				});
			});
		}

		show();
	}

	$(function() {
		const dialog = document.querySelector('.fictop-cover-maker');
		const field = document.querySelector('.fictop-cover-field');

		if (dialog && field) {
			initField(field, createMaker(dialog));
		}
	});
})(jQuery);
