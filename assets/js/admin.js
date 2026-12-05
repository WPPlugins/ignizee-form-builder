/* FormForge — shared admin behaviours. Exposes window.WPFSUI. */
(function ($) {
	'use strict';

	var cfg = window.WPFSAdmin || {};
	var UI = {};

	UI.toast = function (message, type) {
		var $t = $('<div class="wpfs-toast" role="status"></div>');
		if (type === 'error') { $t.addClass('wpfs-toast--error'); }
		$t.text(message).appendTo(document.body);
		requestAnimationFrame(function () { $t.addClass('is-visible'); });
		setTimeout(function () { $t.removeClass('is-visible'); setTimeout(function () { $t.remove(); }, 250); }, 2600);
	};

	/**
	 * POST to admin-ajax with the shared nonce. Resolves with response.data, rejects with message.
	 */
	UI.post = function (action, data) {
		var payload = $.extend({ action: 'wpfs_' + action, nonce: cfg.nonce }, data || {});
		return $.Deferred(function (d) {
			$.post(cfg.ajaxUrl, payload).done(function (res) {
				if (res && res.success) { d.resolve(res.data); }
				else { d.reject((res && res.data && res.data.message) || cfg.i18n.error); }
			}).fail(function (xhr) {
				var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
				d.reject(msg || cfg.i18n.error);
			});
		}).promise();
	};

	UI.copy = function (text) {
		if (navigator.clipboard && window.isSecureContext) {
			return navigator.clipboard.writeText(text);
		}
		var $ta = $('<textarea style="position:fixed;opacity:0"></textarea>').val(text).appendTo(document.body);
		$ta[0].select();
		try { document.execCommand('copy'); } catch (e) {}
		$ta.remove();
		return $.Deferred().resolve().promise();
	};

	UI.openModal = function (sel) {
		var $m = $(sel);
		$m.prop('hidden', false);
		$m.find('input, select, textarea, button').filter(':visible').first().trigger('focus');
	};
	UI.closeModal = function ($m) { $m.prop('hidden', true); };

	UI.escape = function (s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
		});
	};

	window.WPFSUI = UI;

	$(function () {
		var $doc = $(document);

		// Embedded in the builder workspace: keep GET filter/search forms embedded.
		if (document.body.classList.contains('wpfs-embed')) {
			$doc.on('submit', 'form', function () {
				var method = (this.getAttribute('method') || 'get').toLowerCase();
				if (method === 'get' && !this.querySelector('[name=wpfs_embed]')) {
					$('<input type="hidden" name="wpfs_embed" value="1">').appendTo(this);
				}
			});
		}

		// Copy-to-clipboard: <button data-copy="text">
		$doc.on('click', '[data-copy]', function (e) {
			e.preventDefault();
			UI.copy($(this).attr('data-copy')).then(function () { UI.toast(cfg.i18n.copied); });
		});

		// Confirm dangerous links/buttons.
		$doc.on('click', '[data-confirm]', function (e) {
			if (!window.confirm($(this).attr('data-confirm') || cfg.i18n.confirm)) {
				e.preventDefault();
				e.stopImmediatePropagation();
			}
		});

		// Modals.
		$doc.on('click', '[data-modal-open]', function (e) {
			e.preventDefault();
			UI.openModal($(this).attr('data-modal-open'));
		});
		$doc.on('click', '[data-modal-close]', function (e) {
			e.preventDefault();
			UI.closeModal($(this).closest('.wpfs-modal'));
		});
		$doc.on('click', '.wpfs-modal', function (e) {
			if (e.target === this) { UI.closeModal($(this)); }
		});
		$doc.on('keydown', function (e) {
			if (e.key === 'Escape') { $('.wpfs-modal:not([hidden])').each(function () { UI.closeModal($(this)); }); }
		});

		// Auto-submit a form when a control changes.
		$doc.on('change', '[data-autosubmit]', function () { $(this).closest('form').trigger('submit'); });

		// Select-all checkbox: <input data-check-all=".row-check">
		$doc.on('change', '[data-check-all]', function () {
			$($(this).attr('data-check-all')).prop('checked', this.checked).trigger('change');
		});

		// Reveal secret inputs: <button data-reveal="#input">
		$doc.on('click', '[data-reveal]', function (e) {
			e.preventDefault();
			var $i = $($(this).attr('data-reveal'));
			$i.attr('type', $i.attr('type') === 'password' ? 'text' : 'password');
		});

		// Form live/draft toggle: <input type=checkbox data-status-toggle="ID">
		$doc.on('change', '[data-status-toggle]', function () {
			var $c = $(this);
			var status = this.checked ? 'published' : 'draft';
			$c.prop('disabled', true);
			UI.post('form_status', { form_id: $c.attr('data-status-toggle'), status: status })
				.done(function () {
					$c.closest('.wpfs-live').find('[data-status-label]').text(status === 'published' ? cfg.i18n.live : cfg.i18n.draft);
					UI.toast(status === 'published' ? cfg.i18n.nowLive : cfg.i18n.nowDraft);
				})
				.fail(function (m) { $c.prop('checked', !$c.prop('checked')); UI.toast(m, 'error'); })
				.always(function () { $c.prop('disabled', false); });
		});

		// Device toggles for preview stages: <button data-device="mobile" data-target="#stage">
		$doc.on('click', '[data-device]', function (e) {
			e.preventDefault();
			var $b = $(this);
			$($b.attr('data-target')).attr('data-device', $b.attr('data-device'));
			$b.addClass('is-active').siblings('[data-device]').removeClass('is-active');
		});

		// Client-side filter for card grids: <input data-filter=".selector"> matches data-search attr.
		$doc.on('input', '[data-filter]', function () {
			var q = $(this).val().toLowerCase();
			$($(this).attr('data-filter')).each(function () {
				var hay = ($(this).attr('data-search') || $(this).text()).toLowerCase();
				$(this).prop('hidden', q && hay.indexOf(q) === -1);
			});
		});

		// Color input <-> hex text sync inside .wpfs-color
		$doc.on('input', '.wpfs-color input[type=color]', function () {
			$(this).siblings('input[type=text]').val(this.value.toUpperCase()).trigger('change');
		});
		$doc.on('change keyup', '.wpfs-color input[type=text]', function () {
			if (/^#[0-9a-f]{6}$/i.test(this.value)) { $(this).siblings('input[type=color]').val(this.value); }
		});

		// Range value readouts: <input type=range data-readout="#el" data-unit="px">
		$doc.on('input', 'input[type=range][data-readout]', function () {
			$($(this).attr('data-readout')).text(this.value + ($(this).attr('data-unit') || ''));
		});

		// Collapsible table rows: <button data-expand="#row">
		$doc.on('click', '[data-expand]', function (e) {
			e.preventDefault();
			var $r = $($(this).attr('data-expand'));
			$r.prop('hidden', !$r.prop('hidden'));
			$(this).find('.wpfs-icon').text($r.prop('hidden') ? 'expand_circle_down' : 'expand_circle_up');
		});

		// Form picker: reload the screen for the chosen form.
		$doc.on('change', '.wpfs-switcher select', function () {
			this.form.submit();
		});
	});
})(jQuery);
