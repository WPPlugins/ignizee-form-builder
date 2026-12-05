/* FormForge — Settings & Logic, Integrations, Payments behaviours. */
(function ($) {
	'use strict';

	var UI = window.WPFSUI || {};
	var cfg = window.WPFSB || { i18n: {} };
	var t = cfg.i18n || {};
	var seq = Date.now();

	function uid() { seq += 1; return 'n' + seq.toString(36); }

	/* ---------- Conditional visibility: [data-when-name][data-when-value] ---------- */
	function currentValue($form, name) {
		var $els = $form.find('[name="' + name + '"]');
		var $radio = $els.filter(':radio');
		if ($radio.length) { return $radio.filter(':checked').val() || ''; }
		var $box = $els.filter(':checkbox');
		if ($box.length) { return $box.is(':checked') ? '1' : '0'; }
		return $els.last().val() || '';
	}
	function applyWhen($scope) {
		$scope.find('[data-when-name]').each(function () {
			var $el = $(this);
			var $form = $el.closest('form');
			if (!$form.length) { $form = $(document.body); }
			var allowed = String($el.attr('data-when-value')).split(',');
			$el.prop('hidden', allowed.indexOf(currentValue($form, $el.attr('data-when-name'))) === -1);
		});
	}

	/* ---------- Smart tag insertion ---------- */
	var lastField = null;
	function insertAtCursor(el, text) {
		if (!el) { return; }
		var start = el.selectionStart, end = el.selectionEnd;
		if (typeof start === 'number') {
			el.value = el.value.slice(0, start) + text + el.value.slice(end);
			el.selectionStart = el.selectionEnd = start + text.length;
		} else {
			el.value += text;
		}
		$(el).trigger('input').trigger('focus');
	}

	$(function () {
		var $doc = $(document);
		var $settings = $('.wpfsb-settings');

		applyWhen($(document.body));
		$doc.on('change', 'input, select', function () { applyWhen($(document.body)); });

		/* Dirty flag on the settings save bar. */
		$settings.on('input change', ':input', function () { $settings.find('[data-dirty-flag]').prop('hidden', false); $settings.data('dirty', true); });
		$settings.on('submit', function () { $settings.data('dirty', false); });
		$(window).on('beforeunload', function () { if ($settings.data('dirty')) { return true; } });

		function markDirty() { $settings.find('[data-dirty-flag]').prop('hidden', false); $settings.data('dirty', true); }

		/* Track the last focused text input inside the settings form. */
		$settings.on('focus', 'input[type=text], input:not([type]), input[type=url], textarea', function () { lastField = this; });

		/* Generic repeaters. */
		$doc.on('click', '[data-repeater-add]', function (e) {
			e.preventDefault();
			var tpl = document.querySelector($(this).attr('data-repeater-add'));
			if (!tpl) { return; }
			var html = tpl.innerHTML.replace(/__i__/g, uid());
			var $item = $($.parseHTML(html.trim(), document, false));
			$($(this).attr('data-target')).append($item);
			$('[data-repeater-empty]').remove();
			applyWhen($item);
			$item.find('input:not([type=hidden]), select').first().trigger('focus');
			markDirty();
		});
		$doc.on('click', '[data-repeater-remove]', function (e) {
			e.preventDefault();
			if (!window.confirm(t.removeRow || 'Remove?')) { return; }
			$(this).closest('[data-repeater-item]').remove();
			markDirty();
		});

		/* Branching rule actions. */
		$doc.on('click', '[data-action-add]', function (e) {
			e.preventDefault();
			var tpl = document.getElementById('wpfsb-tpl-action');
			var r = $(this).closest('[data-rule-index]').attr('data-rule-index');
			if (!tpl || !r) { return; }
			var html = tpl.innerHTML.replace(/__r__/g, r).replace(/__a__/g, uid());
			$(this).before($.parseHTML(html.trim(), document, false));
			markDirty();
		});
		$doc.on('click', '[data-action-remove]', function (e) {
			e.preventDefault();
			var $list = $(this).closest('[data-actions]');
			if ($list.find('[data-action-item]').length <= 1) {
				$(this).closest('[data-action-item]').find('input').val('');
			} else {
				$(this).closest('[data-action-item]').remove();
			}
			markDirty();
		});
		$doc.on('change', '[data-action-type]', function () {
			var icons = { email: 'alternate_email', tag: 'sell', redirect: 'open_in_new' };
			$(this).closest('[data-action-item]').find('.wpfsb-action__icon .wpfs-icon').text(icons[this.value] || 'bolt');
		});

		/* Smart tag menu next to "Insert smart tag" buttons. */
		var $menu = $('#wpfsb-tagmenu');
		var menuTarget = null;
		if ($menu.length) { $menu.appendTo('.wpfs-app'); }
		$doc.on('click', '[data-smart-tag]', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $btn = $(this);
			menuTarget = $btn.closest('.wpfs-fieldset').find('input:not([type=hidden]), textarea').get(0) || lastField;
			var off = $btn.offset(), app = $('.wpfs-app').offset();
			$menu.css({ top: off.top - app.top + $btn.outerHeight() + 4, left: Math.max(0, off.left - app.left - 280 + $btn.outerWidth()) }).prop('hidden', false);
		});
		$doc.on('click', '[data-menu-tag]', function (e) {
			e.preventDefault();
			insertAtCursor(menuTarget, $(this).attr('data-menu-tag'));
			$menu.prop('hidden', true);
		});
		$doc.on('click', function (e) { if (!$(e.target).closest('#wpfsb-tagmenu').length) { $menu.prop('hidden', true); } });
		$doc.on('keydown', function (e) { if (e.key === 'Escape') { $menu.prop('hidden', true); } });

		/* Quick tag chips & aside list. */
		$doc.on('mousedown', '[data-insert-tag]', function (e) { e.preventDefault(); });
		$doc.on('click', '[data-insert-tag]', function (e) {
			e.preventDefault();
			var target = lastField;
			var $card = $(this).closest('.wpfs-fieldset');
			if ($card.length && $card.find('textarea').length) { target = $card.find('textarea').get(0); }
			if (!target) { target = $settings.find('textarea').get(0); }
			insertAtCursor(target, $(this).attr('data-insert-tag'));
		});
	});
})(jQuery);
