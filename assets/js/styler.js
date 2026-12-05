/* FormForge — Theme Studio live preview + WCAG contrast checks. */
(function ($) {
	'use strict';

	var FONTS = {
		'Plus Jakarta Sans': '"Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
		'Space Grotesk': '"Space Grotesk", -apple-system, BlinkMacSystemFont, sans-serif',
		'Inter': '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
		'System': '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
		'Georgia': 'Georgia, "Times New Roman", serif'
	};
	var SHADOWS = { none: 'none', subtle: '0 1px 2px rgba(29,35,39,.08)', inset: 'inset 0 1px 2px rgba(29,35,39,.10)' };

	function luminance(hex) {
		var m = /^#?([0-9a-f]{6})$/i.exec(hex || '');
		if (!m) { return null; }
		var n = parseInt(m[1], 16);
		var rgb = [(n >> 16) & 255, (n >> 8) & 255, n & 255].map(function (c) {
			c /= 255;
			return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
		});
		return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
	}

	function ratio(a, b) {
		var la = luminance(a);
		var lb = luminance(b);
		if (la === null || lb === null) { return null; }
		return (Math.max(la, lb) + 0.05) / (Math.min(la, lb) + 0.05);
	}

	$(function () {
		var $form = $('#wpfs-styler');
		if (!$form.length) { return; }
		var presets = JSON.parse($form.attr('data-presets') || '{}');
		var applyingPreset = false;
		var dirty = false;

		function tokens() {
			var t = {};
			$form.find('[name^="styles["]').each(function () {
				var key = this.name.replace(/^styles\[|\]$/g, '');
				if ((this.type === 'radio') && !this.checked) { return; }
				if (this.type === 'hidden' && $(this).siblings('input[type=checkbox]').length) { return; }
				if (this.type === 'checkbox') { t[key] = this.checked; return; }
				t[key] = this.value;
			});
			return t;
		}

		function apply() {
			var t = tokens();
			var $wrap = $('#wpfs-preview .wpfs-wrap');
			var vars = {
				'--wpfs-accent': t.accent,
				'--wpfs-bg': t.bg,
				'--wpfs-field-bg': t.field_bg,
				'--wpfs-border': t.border,
				'--wpfs-text': t.text,
				'--wpfs-error': t.error,
				'--wpfs-success': t.success,
				'--wpfs-glow': t.focus_glow,
				'--wpfs-radius': (t.radius || 0) + 'px',
				'--wpfs-field-h': (t.field_height || 44) + 'px',
				'--wpfs-label-sz': (t.label_size || 14) + 'px',
				'--wpfs-input-sz': (t.input_size || 15) + 'px',
				'--wpfs-font': FONTS[t.font] || FONTS['Plus Jakarta Sans'],
				'--wpfs-heading-font': FONTS[t.heading_font] || FONTS['Space Grotesk'],
				'--wpfs-shadow': SHADOWS[t.shadow] || 'none'
			};
			var css = '';
			Object.keys(vars).forEach(function (k) {
				if (vars[k]) { $wrap.each(function () { this.style.setProperty(k, vars[k]); }); }
				css += '  ' + k + ': ' + vars[k] + ';\n';
			});
			$wrap.removeClass(function (i, c) { return (c.match(/(^|\s)wpfs-(appearance|button)-\S+/g) || []).join(' '); })
				.addClass('wpfs-appearance-' + (t.appearance || 'light'))
				.addClass('wpfs-button-' + (t.button_style || 'solid'))
				.addClass('wpfs-button-align-' + (t.button_align || 'left'))
				.toggleClass('wpfs-upper', !!t.uppercase_labels);
			$('#wpfs-vars-out').text('.wpfs-wrap {\n' + css + '}');
			contrast(t);
		}

		function rate(el, noteEl, r, aa, label) {
			if (r === null) { $(el).text('—'); return; }
			var pass = r >= aa;
			$(el).text(r.toFixed(1) + ':1').css('color', pass ? '#008a20' : '#ba1a1a');
			if (noteEl) { $(noteEl).text(pass ? label + ' — passes WCAG AA' : label + ' — below WCAG AA (' + aa + ':1)'); }
		}

		function contrast(t) {
			var buttonText = t.button_style === 'solid' || t.button_style === 'gradient' ? '#ffffff' : t.accent;
			var buttonBg = t.button_style === 'solid' || t.button_style === 'gradient' ? t.accent : t.bg;
			rate('#wpfs-contrast-text', '#wpfs-contrast-text-note', ratio(t.text, t.field_bg), 4.5, 'Text on fields');
			rate('#wpfs-contrast-btn', '#wpfs-contrast-btn-note', ratio(buttonText, buttonBg), 4.5, 'Button label');
			rate('#wpfs-contrast-border', null, ratio(t.border, t.bg), 3, '');
		}

		function setDirty() {
			if (applyingPreset) { return; }
			dirty = true;
			$('#wpfs-style-dirty').text('Unsaved changes');
		}

		$form.on('input change', '[name^="styles["]', function () {
			if (!applyingPreset && this.name !== 'styles[preset]') {
				$form.find('[data-token=preset]').val('custom');
				$form.find('[data-preset]').prop('checked', false);
			}
			setDirty();
			apply();
		});
		$form.on('input', '.wpfs-color input[type=color]', function () { setDirty(); apply(); });

		$form.on('change', '[data-preset]', function () {
			var p = presets[this.value];
			if (!p) { return; }
			applyingPreset = true;
			Object.keys(p).forEach(function (key) {
				var $inputs = $form.find('[name="styles[' + key + ']"]');
				$inputs.each(function () {
					if (this.type === 'radio') { this.checked = String(this.value) === String(p[key]); }
					else if (this.type === 'checkbox') { this.checked = !!p[key]; }
					else if (this.type !== 'hidden' || !$(this).siblings('input[type=checkbox]').length) {
						$(this).val(String(p[key]).toUpperCase().indexOf('#') === 0 ? String(p[key]).toUpperCase() : p[key]);
						if (this.type === 'range') { $(this).trigger('input'); }
					}
				});
				$form.find('[name="styles[' + key + ']"]').siblings('input[type=color]').val(p[key]);
			});
			$form.find('[data-token=preset]').val(this.value);
			applyingPreset = false;
			dirty = true;
			$('#wpfs-style-dirty').text('Unsaved changes');
			apply();
		});

		$('#wpfs-inherit').on('change', function () {
			$('#wpfs-style-controls').css({ opacity: this.checked ? 0.45 : 1, pointerEvents: this.checked ? 'none' : '' });
			setDirty();
		}).trigger('change');
		dirty = false;
		$('#wpfs-style-dirty').text('No unsaved changes');

		$('#wpfs-test-validation').on('click', function () {
			var $wrap = $('#wpfs-preview .wpfs-wrap');
			var on = !$wrap.data('wpfs-errors');
			$wrap.data('wpfs-errors', on);
			$wrap.find('.wpfs-field[data-field-id]').slice(0, 2).each(function () {
				$(this).toggleClass('has-error', on).find('.wpfs-error').text(on ? 'This field is required.' : '').prop('hidden', !on);
			});
			$(this).toggleClass('wpfs-btn--blue', on);
		});

		$('#wpfs-copy-vars').on('click', function () {
			window.WPFSUI.copy($('#wpfs-vars-out').text()).then(function () { window.WPFSUI.toast('Copied!'); });
		});

		$form.on('submit', function () { dirty = false; });
		window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });

		apply();
	});
})(jQuery);
