/* FormForge — Forms Manager / Template Hub / Entries behaviours. Requires window.WPFSUI (admin.js). */
(function ($) {
	'use strict';

	var cfg = window.WPFSAdminA || { i18n: {} };
	var UI = window.WPFSUI;

	$(function () {
		var $doc = $(document);

		/* ---------- Bulk forms: require a selection (and an action) ---------- */
		$doc.on('click', '.wpfsa-bulk-form [data-bulk-apply]', function (e) {
			var $form = $(this).closest('form');
			if (!$form.find('input[name="ids[]"]:checked').length) {
				e.preventDefault();
				UI.toast(cfg.i18n.selectRows, 'error');
				return;
			}
			var $select = $form.find('select[name="bulk_action"]');
			if ($select.length && !$select.val()) {
				e.preventDefault();
				UI.toast(cfg.i18n.selectAction, 'error');
				return;
			}
			var destructive = $(this).is('[data-bulk-confirm]') || $select.val() === 'delete';
			if (destructive && !window.confirm(cfg.i18n.confirmBulk)) {
				e.preventDefault();
			}
		});

		/* ---------- Entries: clickable rows ---------- */
		$doc.on('click', '.wpfsa-entries-table tbody tr[data-href]', function (e) {
			if ($(e.target).closest('a, button, input, label').length) {
				return;
			}
			var href = $(this).attr('data-href');
			if (document.body.classList.contains('wpfs-embed') && href.indexOf('wpfs_embed=') === -1) {
				href += (href.indexOf('?') === -1 ? '?' : '&') + 'wpfs_embed=1';
			}
			window.location.href = href;
		});

		/* ---------- Entries: star toggle ---------- */
		$doc.on('click', '[data-star]', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $b = $(this);
			$b.prop('disabled', true);
			UI.post('entry_star', { entry: $b.attr('data-star') })
				.done(function (data) {
					var on = !!parseInt(data.starred, 10);
					$b.toggleClass('is-on', on).attr('aria-pressed', on ? 'true' : 'false');
					UI.toast(on ? cfg.i18n.starred : cfg.i18n.unstarred);
				})
				.fail(function (m) { UI.toast(m, 'error'); })
				.always(function () { $b.prop('disabled', false); });
		});

		/* ---------- Template Hub: search + capability filter ---------- */
		var $q = $('#wpfsa-tpl-q');
		if ($q.length) {
			var activeCaps = [];
			var applyFilter = function () {
				var q = ($q.val() || '').toLowerCase().trim();
				var visible = 0;
				$('.wpfsa-tpl-item').each(function () {
					var $c = $(this);
					var hay = ($c.attr('data-search') || '').toLowerCase();
					var caps = ($c.attr('data-caps') || '').split(' ');
					var ok = (!q || hay.indexOf(q) !== -1) && activeCaps.every(function (cap) { return caps.indexOf(cap) !== -1; });
					$c.prop('hidden', !ok);
					if (ok) { visible++; }
				});
				$('[data-tpl-visible]').text(visible);
				$('.wpfsa-tpl-none').prop('hidden', visible > 0);
			};
			// Runs after admin.js's generic [data-filter] handler, so combined filters win.
			$doc.on('input', '#wpfsa-tpl-q', applyFilter);
			$doc.on('click', '[data-quick-filter]', function (e) {
				e.preventDefault();
				var val = $(this).attr('data-quick-filter');
				$q.val($q.val() === val ? '' : val);
				applyFilter();
			});
			$doc.on('click', '[data-cap-filter]', function (e) {
				e.preventDefault();
				var cap = $(this).attr('data-cap-filter');
				var i = activeCaps.indexOf(cap);
				if (i === -1) { activeCaps.push(cap); } else { activeCaps.splice(i, 1); }
				$(this).toggleClass('is-active', i === -1).attr('aria-pressed', i === -1 ? 'true' : 'false');
				applyFilter();
			});
		}
	});
})(jQuery);
