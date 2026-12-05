/* FormForge — frontend runtime: conditional logic, steps, validation, AJAX submit. No dependencies. */
(function () {
	'use strict';

	var cfg = window.WPFS || { ajaxUrl: '', i18n: {} };
	var t = function (key, n) {
		var s = (cfg.i18n && cfg.i18n[key]) || key;
		return n !== undefined ? s.replace('%d', n) : s;
	};

	function fieldValue(form, id) {
		var hidden = form.querySelector('input[type=hidden][data-field-id="' + id + '"]');
		if (hidden) { return hidden.value; }
		var wrap = form.querySelector('.wpfs-field[data-field-id="' + id + '"]');
		if (!wrap) { return ''; }
		var type = wrap.getAttribute('data-type');
		if (type === 'checkbox') {
			return Array.prototype.map.call(wrap.querySelectorAll('input:checked'), function (i) { return i.value; });
		}
		if (type === 'radio' || type === 'rating') {
			var c = wrap.querySelector('input:checked');
			return c ? c.value : '';
		}
		if (type === 'consent') {
			var cb = wrap.querySelector('input[type=checkbox]');
			return cb && cb.checked ? '1' : '';
		}
		if (type === 'address') {
			return Array.prototype.map.call(wrap.querySelectorAll('input'), function (i) { return i.value; }).join(' ').trim();
		}
		var el = wrap.querySelector('input, select, textarea');
		return el ? el.value : '';
	}

	function compare(actual, op, expected) {
		var values = Array.isArray(actual) ? actual.map(String) : [String(actual == null ? '' : actual)];
		var lower = values.map(function (v) { return v.toLowerCase(); });
		var joined = lower.join(', ');
		var exp = String(expected == null ? '' : expected).toLowerCase();
		switch (op) {
			case 'is': return lower.indexOf(exp) !== -1;
			case 'is_not': return lower.indexOf(exp) === -1;
			case 'contains': return exp !== '' && joined.indexOf(exp) !== -1;
			case 'not_contains': return exp === '' || joined.indexOf(exp) === -1;
			case 'gt': return values[0] !== '' && !isNaN(values[0]) && parseFloat(values[0]) > parseFloat(expected);
			case 'lt': return values[0] !== '' && !isNaN(values[0]) && parseFloat(values[0]) < parseFloat(expected);
			case 'empty': return joined.trim() === '';
			case 'not_empty': return joined.trim() !== '';
		}
		return false;
	}

	function applyLogic(form) {
		form.querySelectorAll('.wpfs-field[data-logic]').forEach(function (wrap) {
			var logic;
			try { logic = JSON.parse(wrap.getAttribute('data-logic')); } catch (e) { return; }
			if (!logic || !logic.enabled || !logic.rules || !logic.rules.length) { return; }
			var results = logic.rules.map(function (r) { return compare(fieldValue(form, r.field), r.operator, r.value); });
			var matched = logic.match === 'any' ? results.indexOf(true) !== -1 : results.indexOf(false) === -1;
			var visible = logic.action === 'show' ? matched : !matched;
			wrap.classList.toggle('is-logic-hidden', !visible);
			wrap.querySelectorAll('input, select, textarea').forEach(function (el) { el.disabled = !visible; });
		});
	}

	function setError(wrap, message) {
		var err = wrap.querySelector('.wpfs-error');
		wrap.classList.toggle('has-error', !!message);
		if (err) {
			err.textContent = message || '';
			err.hidden = !message;
		}
		wrap.querySelectorAll('input, select, textarea').forEach(function (el) {
			if (message) { el.setAttribute('aria-invalid', 'true'); } else { el.removeAttribute('aria-invalid'); }
		});
	}

	function validateField(form, wrap) {
		if (wrap.classList.contains('is-logic-hidden')) { setError(wrap, ''); return true; }
		var type = wrap.getAttribute('data-type');
		var required = wrap.hasAttribute('data-required');
		var value = fieldValue(form, wrap.getAttribute('data-field-id'));
		var empty = Array.isArray(value) ? value.length === 0 : String(value).trim() === '';
		var msg = '';

		if (type === 'file') {
			var input = wrap.querySelector('input[type=file]');
			var file = input && input.files && input.files[0];
			if (required && !file) { msg = t('required'); }
			if (file) {
				var max = parseFloat(input.getAttribute('data-max-mb') || '0');
				if (max && file.size > max * 1048576) { msg = 'Max ' + max + ' MB'; }
			}
		} else if (required && empty) {
			msg = t('required');
		} else if (!empty) {
			var min = wrap.getAttribute('data-min');
			var maxLen = wrap.getAttribute('data-max');
			if (type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) { msg = t('email'); }
			else if (type === 'url' && !/^(https?:\/\/)?[^\s.]+\.[^\s]{2,}/i.test(value)) { msg = t('url'); }
			else if ((type === 'number' || type === 'payment') && isNaN(value)) { msg = t('number'); }
			else if ((type === 'text' || type === 'textarea' || type === 'password')) {
				if (min !== null && value.length < parseInt(min, 10)) { msg = t('min', parseInt(min, 10)); }
				if (maxLen !== null && value.length > parseInt(maxLen, 10)) { msg = t('max', parseInt(maxLen, 10)); }
			}
		}
		setError(wrap, msg);
		return !msg;
	}

	function validateScope(form, scope) {
		var ok = true;
		var first = null;
		scope.querySelectorAll('.wpfs-field[data-field-id]').forEach(function (wrap) {
			if (!validateField(form, wrap)) {
				ok = false;
				first = first || wrap;
			}
		});
		if (first) {
			var focusable = first.querySelector('input:not([type=hidden]), select, textarea');
			if (focusable) { focusable.focus({ preventScroll: true }); }
			first.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}
		return ok;
	}

	function showPage(form, index) {
		var pages = form.querySelectorAll('.wpfs-step');
		var total = pages.length;
		index = Math.max(0, Math.min(total - 1, index));
		pages.forEach(function (p, i) { p.hidden = i !== index; });
		form.querySelectorAll('.wpfs-progress__step').forEach(function (s, i) {
			s.classList.toggle('is-active', i === index);
			s.classList.toggle('is-done', i < index);
		});
		var prev = form.querySelector('.wpfs-prev');
		var next = form.querySelector('.wpfs-next');
		var submit = form.querySelector('.wpfs-submit');
		if (prev) { prev.hidden = index === 0; }
		if (next) { next.hidden = index === total - 1; }
		if (submit) { submit.hidden = total > 1 && index !== total - 1; }
		form.setAttribute('data-current', index);
	}

	function currentPage(form) { return parseInt(form.getAttribute('data-current') || '0', 10); }

	function message(form, html, type) {
		var box = form.querySelector('.wpfs-response');
		box.innerHTML = '<div class="wpfs-message wpfs-message--' + type + '">' + html + '</div>';
	}

	function escapeHtml(s) {
		return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	}

	function recaptchaToken(form) {
		return new Promise(function (resolve) {
			var input = form.querySelector('input[name=wpfs_recaptcha]');
			if (!input || cfg.captcha !== 'recaptcha' || !window.grecaptcha || !cfg.siteKey) { return resolve(); }
			window.grecaptcha.ready(function () {
				window.grecaptcha.execute(cfg.siteKey, { action: 'submit' }).then(function (token) {
					input.value = token;
					resolve();
				}, function () { resolve(); });
			});
		});
	}

	function submit(form, e) {
		e.preventDefault();
		if (form.getAttribute('data-preview') === '1') {
			message(form, 'Preview mode — submissions are disabled here.', 'info');
			return;
		}
		applyLogic(form);
		var steps = form.querySelectorAll('.wpfs-step');
		for (var i = 0; i < steps.length; i++) {
			if (!validateScope(form, steps[i])) { showPage(form, i); return; }
		}
		var button = form.querySelector('.wpfs-submit');
		button.disabled = true;
		button.classList.add('is-busy');
		var original = button.textContent;
		button.textContent = t('sending');
		form.querySelector('.wpfs-response').innerHTML = '';

		recaptchaToken(form).then(function () {
			var data = new FormData(form);
			// Fetch a fresh nonce first so cached pages never submit an expired one.
			return fetch(cfg.ajaxUrl + (cfg.ajaxUrl.indexOf('?') === -1 ? '?' : '&') + 'action=wpfs_nonce', { credentials: 'same-origin', cache: 'no-store' })
				.then(function (r) { return r.json(); })
				.then(function (n) { if (n && n.success && n.data && n.data.nonce) { data.set('_wpfs_nonce', n.data.nonce); } })
				.catch(function () {})
				.then(function () { return fetch(cfg.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' }); });
		}).then(function (r) { return r.json(); }).then(function (res) {
			if (res && res.success) {
				var d = res.data || {};
				if (d.redirect) {
					message(form, escapeHtml(d.message || ''), 'success');
					window.location.href = d.redirect;
					return;
				}
				message(form, d.message || '', 'success');
				if (d.hide) {
					form.querySelectorAll('.wpfs-step, .wpfs-actions, .wpfs-progress, .wpfs-captcha, .wpfs-field--captcha').forEach(function (el) { el.hidden = true; });
				} else {
					form.reset();
					applyLogic(form);
					showPage(form, 0);
				}
				form.closest('.wpfs-wrap').scrollIntoView({ behavior: 'smooth', block: 'start' });
				form.dispatchEvent(new CustomEvent('wpfs:submitted', { bubbles: true, detail: d }));
			} else {
				var err = (res && res.data) || {};
				var firstPage = null;
				Object.keys(err.errors || {}).forEach(function (id) {
					var wrap = form.querySelector('.wpfs-field[data-field-id="' + id + '"]');
					if (wrap) {
						setError(wrap, err.errors[id]);
						var page = wrap.closest('.wpfs-step');
						var idx = page ? parseInt(page.getAttribute('data-page'), 10) : 0;
						firstPage = firstPage === null ? idx : Math.min(firstPage, idx);
					}
				});
				if (firstPage !== null) { showPage(form, firstPage); }
				message(form, escapeHtml(err.message || t('error')), 'error');
				resetCaptcha();
			}
		}).catch(function () {
			message(form, escapeHtml(t('error')), 'error');
		}).then(function () {
			button.disabled = false;
			button.classList.remove('is-busy');
			button.textContent = original;
		});
	}

	function resetCaptcha() {
		if (window.turnstile && cfg.captcha === 'turnstile') { try { window.turnstile.reset(); } catch (e) {} }
		if (window.hcaptcha && cfg.captcha === 'hcaptcha') { try { window.hcaptcha.reset(); } catch (e) {} }
	}

	function init(root) {
		(root || document).querySelectorAll('form.wpfs-form:not([data-wpfs-ready])').forEach(function (form) {
			form.setAttribute('data-wpfs-ready', '1');
			applyLogic(form);
			showPage(form, 0);

			form.addEventListener('input', function (e) {
				applyLogic(form);
				var wrap = e.target.closest('.wpfs-field');
				if (wrap && wrap.classList.contains('has-error')) { validateField(form, wrap); }
			});
			form.addEventListener('change', function (e) {
				applyLogic(form);
				var wrap = e.target.closest('.wpfs-field');
				if (wrap && wrap.classList.contains('has-error')) { validateField(form, wrap); }
				if (e.target.type === 'file') {
					var label = e.target.closest('.wpfs-dropzone');
					var text = label && label.querySelector('.wpfs-dropzone__text');
					if (text && e.target.files[0]) { text.textContent = e.target.files[0].name; }
				}
			});
			form.addEventListener('focusout', function (e) {
				var wrap = e.target.closest('.wpfs-field[data-field-id]');
				if (wrap && e.target.value) { validateField(form, wrap); }
			});

			var next = form.querySelector('.wpfs-next');
			var prev = form.querySelector('.wpfs-prev');
			if (next) {
				next.addEventListener('click', function () {
					var page = form.querySelectorAll('.wpfs-step')[currentPage(form)];
					if (validateScope(form, page)) {
						showPage(form, currentPage(form) + 1);
						form.closest('.wpfs-wrap').scrollIntoView({ behavior: 'smooth', block: 'start' });
					}
				});
			}
			if (prev) {
				prev.addEventListener('click', function () { showPage(form, currentPage(form) - 1); });
			}

			form.querySelectorAll('.wpfs-dropzone').forEach(function (zone) {
				['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.add('is-dragover'); }); });
				['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function () { zone.classList.remove('is-dragover'); }); });
			});

			form.addEventListener('submit', function (e) { submit(form, e); });
		});
	}

	window.WPFSForms = { init: init, compare: compare };

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { init(); });
	} else {
		init();
	}
})();
