/**
 * Penalis Event WP Admin helpers:
 * - Auto-slug generation on new Series / Edition forms
 * - Confirmation prompts for administrative actions
 * - WordPress Media Library picker for QRIS image in Settings
 */
(function () {
	'use strict';

	function slugify(value) {
		return String(value || '')
			.toLowerCase()
			.trim()
			.replace(/[^a-z0-9]+/g, '-')
			.replace(/^-+|-+$/g, '')
			.slice(0, 120);
	}

	// Auto-slug on unlocked inputs
	document.querySelectorAll('[data-pe-slug-source]').forEach(function (sourceInput) {
		var targetSelector = sourceInput.getAttribute('data-pe-slug-source');
		var slugInput = targetSelector ? document.querySelector(targetSelector) : null;
		if (!slugInput) {
			return;
		}

		slugInput.addEventListener('input', function () {
			slugInput.setAttribute('data-pe-slug-locked', '1');
		});

		sourceInput.addEventListener('input', function () {
			if (slugInput.getAttribute('data-pe-slug-locked') === '1') {
				return;
			}
			slugInput.value = slugify(sourceInput.value);
		});
	});

	// Confirmation prompts for forms that request them.
	document.querySelectorAll('form[data-pe-confirm]').forEach(function (form) {
		form.addEventListener('submit', function (event) {
			var msg = form.getAttribute('data-pe-confirm') || 'Lanjutkan tindakan ini?';
			if (!window.confirm(msg)) {
				event.preventDefault();
			}
		});
	});

	// Mobile tab switcher on Pengaturan screen
	document.querySelectorAll('[data-pe-mobile-nav]').forEach(function (selectEl) {
		selectEl.addEventListener('change', function () {
			if (selectEl.value) {
				window.location.href = selectEl.value;
			}
		});
	});

	// Declarative Media Library pickers on Pengaturan screen (QRIS, Brand Logo, Brand Icon, OG Image)
	document.querySelectorAll('[data-pe-media-picker]').forEach(function (root) {
		var pickBtn = root.querySelector('[data-pe-media-pick]');
		var resetBtn = root.querySelector('[data-pe-media-reset]');
		var clearBtn = root.querySelector('[data-pe-media-clear]');
		var hiddenId = root.querySelector('[data-pe-media-input]');
		var previewWrap = root.querySelector('[data-pe-media-preview-wrap]');
		var previewImg = root.querySelector('[data-pe-media-img]');
		var title = root.getAttribute('data-picker-title') || 'Pilih Gambar';
		var buttonText = root.getAttribute('data-picker-button') || 'Gunakan Gambar Ini';
		var mode = root.getAttribute('data-picker-mode') || 'fallback';

		if (pickBtn && hiddenId && previewImg && window.wp && window.wp.media) {
			var frame = null;
			pickBtn.addEventListener('click', function () {
				if (!frame) {
					frame = window.wp.media({
						title: title,
						button: { text: buttonText },
						library: { type: 'image' },
						multiple: false
					});

					frame.on('select', function () {
						var attachment = frame.state().get('selection').first().toJSON();
						if (attachment && attachment.id) {
							hiddenId.value = String(attachment.id);
							previewImg.src = attachment.url || previewImg.src;
							if (previewWrap) {
								previewWrap.hidden = false;
							}
							if (mode === 'clearable') {
								pickBtn.textContent = 'Ganti Gambar';
								if (clearBtn) {
									clearBtn.hidden = false;
								}
							}
						}
					});
				}
				frame.open();
			});
		}

		if (resetBtn && hiddenId && previewImg) {
			resetBtn.addEventListener('click', function () {
				hiddenId.value = '0';
				var def = previewImg.getAttribute('data-default-src');
				if (def) {
					previewImg.src = def;
				}
			});
		}

		if (clearBtn && hiddenId && previewImg) {
			clearBtn.addEventListener('click', function () {
				hiddenId.value = '0';
				previewImg.src = '';
				if (previewWrap) {
					previewWrap.hidden = true;
				}
				clearBtn.hidden = true;
				if (pickBtn) {
					pickBtn.textContent = 'Pilih dari Media Library';
				}
			});
		}
	});

	// Reusable thumbnail Media Library picker helper (Segmen & Fragmen forms)
	function bindImagePicker(opts) {
		var pickBtn = document.getElementById(opts.pickId);
		var clearBtn = document.getElementById(opts.clearId);
		var idInput = document.getElementById(opts.inputId);
		var wrapEl = document.getElementById(opts.wrapId);
		var imgEl = document.getElementById(opts.imgId);

		if (pickBtn && idInput && wrapEl && imgEl && window.wp && window.wp.media) {
			var mediaFrame = null;
			pickBtn.addEventListener('click', function () {
				if (!mediaFrame) {
					mediaFrame = window.wp.media({
						title: opts.title,
						button: { text: 'Gunakan Thumbnail Ini' },
						library: { type: 'image' },
						multiple: false
					});

					mediaFrame.on('select', function () {
						var att = mediaFrame.state().get('selection').first().toJSON();
						if (att && att.id && att.url) {
							idInput.value = String(att.id);
							imgEl.src = att.url;
							wrapEl.hidden = false;
							pickBtn.textContent = 'Ganti Thumbnail';
							if (clearBtn) {
								clearBtn.hidden = false;
							}
						}
					});
				}
				mediaFrame.open();
			});
		}

		if (clearBtn && idInput && wrapEl && imgEl && pickBtn) {
			clearBtn.addEventListener('click', function () {
				idInput.value = '0';
				imgEl.src = '';
				wrapEl.hidden = true;
				clearBtn.hidden = true;
				pickBtn.textContent = 'Pilih Thumbnail';
			});
		}
	}

	bindImagePicker({
		pickId: 'pe-pick-series-thumb-btn',
		clearId: 'pe-clear-series-thumb-btn',
		inputId: 'pe-series-thumb-id',
		wrapId: 'pe-series-thumb-preview',
		imgId: 'pe-series-thumb-img',
		title: 'Pilih Thumbnail Segmen Event'
	});

	bindImagePicker({
		pickId: 'pe-pick-ed-thumb-btn',
		clearId: 'pe-clear-ed-thumb-btn',
		inputId: 'pe-ed-thumb-id',
		wrapId: 'pe-ed-thumb-preview',
		imgId: 'pe-ed-thumb-img',
		title: 'Pilih Thumbnail Fragmen Event'
	});

	// Custom Canva Story (9:16) Invitation Template Editor on Edition Form
	var tplRoot = document.getElementById('pe-tpl-editor');
	if (tplRoot) {
		var tplIdInput = document.getElementById('pe-tpl-attachment-id');
		var tplPickBtn = document.getElementById('pe-pick-tpl-btn');
		var tplRequiredError = document.getElementById('pe-tpl-required-error');
		var editionStatus = document.getElementById('pe-ed-status');
		var tplClearBtn = document.getElementById('pe-clear-tpl-btn');
		var tplFields = document.getElementById('pe-tpl-fields');
		var tplEmpty = document.getElementById('pe-tpl-preview-empty');
		var tplCanvas = document.getElementById('pe-tpl-preview-canvas');
		var sampleInput = document.getElementById('pe-tpl-sample-name');
		var yInput = document.getElementById('pe-tpl-y');
		var xInput = document.getElementById('pe-tpl-x');
		var sizeInput = document.getElementById('pe-tpl-size');
		var widthInput = document.getElementById('pe-tpl-width');
		var alignInput = document.getElementById('pe-tpl-align');
		var fontInput = document.getElementById('pe-tpl-font');
		var colorInput = document.getElementById('pe-tpl-color');
		var showIgInput = document.getElementById('pe-tpl-show-ig');
		var igColorInput = document.getElementById('pe-tpl-ig-color');
		var centerXBtn = document.getElementById('pe-tpl-center-x');

		var yVal = document.getElementById('pe-tpl-y-val');
		var xVal = document.getElementById('pe-tpl-x-val');
		var sizeVal = document.getElementById('pe-tpl-size-val');
		var widthVal = document.getElementById('pe-tpl-width-val');

		var tplUrl = tplRoot.getAttribute('data-initial-url') || '';
		var loadedImg = null;
		var tplFrame = null;
		var isDragging = false;

		function wrapPreviewText(ctx, text, maxWidth, maxLines) {
			var words = String(text || '').trim().split(/\s+/).filter(Boolean);
			if (!words.length) {
				return [];
			}
			var lines = [];
			var current = '';
			for (var i = 0; i < words.length; i += 1) {
				var candidate = current ? current + ' ' + words[i] : words[i];
				if (ctx.measureText(candidate).width <= maxWidth) {
					current = candidate;
				} else if (current) {
					lines.push(current);
					if (lines.length >= maxLines) {
						var idx = lines.length - 1;
						var trimmed = lines[idx];
						while (trimmed.length > 1 && ctx.measureText(trimmed + '…').width > maxWidth) {
							trimmed = trimmed.slice(0, -1).trim();
						}
						lines[idx] = trimmed + '…';
						return lines;
					}
					current = words[i];
				} else {
					lines.push(words[i]);
					if (lines.length >= maxLines) {
						return lines;
					}
				}
			}
			if (current && lines.length < maxLines) {
				lines.push(current);
			}
			return lines;
		}

		function syncReadouts() {
			if (yVal && yInput) { yVal.textContent = yInput.value + '%'; }
			if (xVal && xInput) { xVal.textContent = xInput.value + '%'; }
			if (sizeVal && sizeInput) { sizeVal.textContent = sizeInput.value + 'px'; }
			if (widthVal && widthInput) { widthVal.textContent = widthInput.value + '%'; }
			if (igColorInput && showIgInput) {
				igColorInput.style.opacity = showIgInput.checked ? '1' : '0.45';
			}
		}

		function drawPreview() {
			syncReadouts();
			if (!tplCanvas || !loadedImg) {
				return;
			}
			var ctx = tplCanvas.getContext('2d');
			if (!ctx) {
				return;
			}

			// Preview canvas is 540x960 (exact 0.5x scale of 1080x1920 export).
			var W = tplCanvas.width;
			var H = tplCanvas.height;
			var scale = W / 1080;

			ctx.clearRect(0, 0, W, H);
			ctx.fillStyle = '#ffffff';
			ctx.fillRect(0, 0, W, H);

			// Cover crop preserving aspect ratio
			var imgRatio = loadedImg.naturalWidth / loadedImg.naturalHeight;
			var targetRatio = W / H;
			var sx = 0;
			var sy = 0;
			var sw = loadedImg.naturalWidth;
			var sh = loadedImg.naturalHeight;
			if (imgRatio > targetRatio) {
				sw = loadedImg.naturalHeight * targetRatio;
				sx = (loadedImg.naturalWidth - sw) / 2;
			} else if (imgRatio < targetRatio) {
				sh = loadedImg.naturalWidth / targetRatio;
				sy = (loadedImg.naturalHeight - sh) / 2;
			}
			ctx.drawImage(loadedImg, sx, sy, sw, sh, 0, 0, W, H);

			var xPct = parseInt(xInput ? xInput.value : '50', 10) || 50;
			var yPct = parseInt(yInput ? yInput.value : '22', 10) || 22;
			var maxWPct = parseInt(widthInput ? widthInput.value : '82', 10) || 82;
			var baseSize = parseInt(sizeInput ? sizeInput.value : '58', 10) || 58;
			var align = alignInput ? alignInput.value : 'center';
			var fontKey = fontInput ? fontInput.value : 'sans';
			var textColor = colorInput ? colorInput.value : '#18181B';
			var showIg = Boolean(showIgInput && showIgInput.checked);
			var igColor = igColorInput ? igColorInput.value : '#5E6670';
			var sampleName = (sampleInput && sampleInput.value.trim()) ? sampleInput.value.trim() : 'Erland Ramdhani';

			var fontStack = fontKey === 'serif'
				? 'Georgia, "Times New Roman", Times, serif'
				: '"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';

			var anchorX = Math.round((xPct / 100) * W);
			var anchorY = Math.round((yPct / 100) * H);
			var maxW = Math.round((maxWPct / 100) * W);

			var fontSize = Math.round(baseSize * scale);
			var minSize = Math.max(12, Math.round(fontSize * 0.76));
			ctx.font = '700 ' + fontSize + 'px ' + fontStack;
			while (fontSize > minSize && ctx.measureText(sampleName).width > maxW) {
				fontSize -= 1;
				ctx.font = '700 ' + fontSize + 'px ' + fontStack;
			}

			var lines = wrapPreviewText(ctx, sampleName, maxW, 2);
			var lineHeight = Math.round(fontSize * 1.18);
			var totalH = lines.length * lineHeight;

			// Subtle guide box while dragging so admin sees text boundaries clearly
			if (isDragging) {
				ctx.save();
				ctx.strokeStyle = 'rgba(124, 58, 237, 0.55)';
				ctx.setLineDash([4, 4]);
				ctx.lineWidth = 1.5;
				var boxX = align === 'left' ? anchorX : (align === 'right' ? anchorX - maxW : anchorX - maxW / 2);
				ctx.strokeRect(boxX, anchorY - totalH / 2 - 4, maxW, totalH + 8);
				ctx.restore();
			}

			ctx.save();
			ctx.textAlign = align;
			ctx.textBaseline = 'middle';
			ctx.fillStyle = textColor;
			ctx.font = '700 ' + fontSize + 'px ' + fontStack;

			var startY = anchorY - totalH / 2 + lineHeight / 2;
			var lastY = startY;
			for (var i = 0; i < lines.length; i += 1) {
				lastY = startY + i * lineHeight;
				ctx.fillText(lines[i], anchorX, lastY);
			}

			if (showIg) {
				var igSize = Math.max(9, Math.round(fontSize * 0.46));
				ctx.fillStyle = igColor;
				ctx.font = '500 ' + igSize + 'px ' + fontStack;
				ctx.fillText('@' + slugify(sampleName).replace(/-/g, ''), anchorX, lastY + Math.round(lineHeight * 0.68));
			}
			ctx.restore();
		}

		function setTemplateImage(url, attachmentId) {
			tplUrl = url || '';
			if (tplIdInput && typeof attachmentId !== 'undefined') {
				tplIdInput.value = String(attachmentId || 0);
			}

			var active = tplUrl !== '';
			if (active && tplRequiredError) { tplRequiredError.hidden = true; }
			if (tplFields) { tplFields.hidden = !active; }
			if (tplClearBtn) { tplClearBtn.hidden = !active; }
			if (tplEmpty) { tplEmpty.hidden = active; }
			if (tplCanvas) { tplCanvas.hidden = !active; }
			if (tplPickBtn) {
				tplPickBtn.textContent = active ? 'Ganti Gambar Template' : 'Pilih Gambar dari Media Library';
			}

			if (!active) {
				loadedImg = null;
				return;
			}

			var img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function () {
				loadedImg = img;
				drawPreview();
			};
			img.src = tplUrl;
		}

		if (tplPickBtn && window.wp && window.wp.media) {
			tplPickBtn.addEventListener('click', function () {
				if (!tplFrame) {
					tplFrame = window.wp.media({
						title: 'Pilih Template Undangan Canva (Story 9:16)',
						button: { text: 'Gunakan Template Ini' },
						library: { type: 'image' },
						multiple: false
					});

					tplFrame.on('select', function () {
						var att = tplFrame.state().get('selection').first().toJSON();
						if (att && att.id && att.url) {
							setTemplateImage(att.url, att.id);
						}
					});
				}
				tplFrame.open();
			});
		}

		if (tplClearBtn) {
			tplClearBtn.addEventListener('click', function () {
				setTemplateImage('', 0);
			});
		}

		if (editionStatus && editionStatus.form && tplIdInput && tplPickBtn && tplRequiredError) {
			editionStatus.addEventListener('change', function () {
				tplRequiredError.hidden = true;
			});
			editionStatus.form.addEventListener('submit', function (event) {
				if (editionStatus.value === 'open' && (!tplUrl || Number(tplIdInput.value) <= 0)) {
					event.preventDefault();
					tplRequiredError.hidden = false;
					tplPickBtn.focus();
				}
			});
		}

		if (centerXBtn && xInput) {
			centerXBtn.addEventListener('click', function () {
				xInput.value = '50';
				drawPreview();
			});
		}

		[sampleInput, yInput, xInput, sizeInput, widthInput, alignInput, fontInput, colorInput, showIgInput, igColorInput].forEach(function (el) {
			if (el) {
				el.addEventListener('input', drawPreview);
				el.addEventListener('change', drawPreview);
			}
		});

		tplRoot.querySelectorAll('[data-pe-color-target]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var targetSel = btn.getAttribute('data-pe-color-target');
				var hex = btn.getAttribute('data-pe-color');
				var targetEl = targetSel ? document.querySelector(targetSel) : null;
				if (targetEl && hex) {
					targetEl.value = hex;
					drawPreview();
				}
			});
		});

		if (tplCanvas) {
			var updateFromPointer = function (ev) {
				var rect = tplCanvas.getBoundingClientRect();
				if (!rect.width || !rect.height) {
					return;
				}
				var relX = Math.round(((ev.clientX - rect.left) / rect.width) * 100);
				var relY = Math.round(((ev.clientY - rect.top) / rect.height) * 100);
				relX = Math.max(5, Math.min(95, relX));
				relY = Math.max(5, Math.min(95, relY));
				if (yInput) { yInput.value = String(relY); }
				// Keep X centered when aligned center unless user drags clearly off-center (>8% away)
				if (xInput) {
					if (alignInput && alignInput.value === 'center' && Math.abs(relX - 50) <= 6) {
						xInput.value = '50';
					} else {
						xInput.value = String(relX);
					}
				}
				drawPreview();
			};

			tplCanvas.addEventListener('pointerdown', function (ev) {
				if (!loadedImg) {
					return;
				}
				isDragging = true;
				if (typeof tplCanvas.setPointerCapture === 'function') {
					tplCanvas.setPointerCapture(ev.pointerId);
				}
				updateFromPointer(ev);
			});

			tplCanvas.addEventListener('pointermove', function (ev) {
				if (!isDragging) {
					return;
				}
				updateFromPointer(ev);
			});

			var endDrag = function () {
				if (!isDragging) {
					return;
				}
				isDragging = false;
				drawPreview();
			};

			tplCanvas.addEventListener('pointerup', endDrag);
			tplCanvas.addEventListener('pointercancel', endDrag);
		}

		if (tplUrl) {
			setTemplateImage(tplUrl, tplIdInput ? tplIdInput.value : 0);
		} else {
			syncReadouts();
		}
	}
})();
