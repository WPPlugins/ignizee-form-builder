/* FormForge — Settings, Logs, Help & License screen behaviours. Requires admin.js (window.WPFSUI). */
(function ($) {
	'use strict';

	var UI = window.WPFSUI;
	var cfg = window.WPFSAdminC || { i18n: {} };
	var t = function (k, d) { return (cfg.i18n && cfg.i18n[k]) || d; };

	$(function () {
		var $doc = $(document);

		/* ---------- Email: transport, presets, ports ---------- */
		var $form = $('#wpfs-settings-form');
		function syncTransport() {
			var smtp = $form.find('input[data-transport]:checked').val() === 'smtp';
			$('[data-smtp-panel]').toggleClass('is-muted', !smtp);
		}
		function syncPortQuick() {
			var v = String($('[data-smtp-port]').val());
			$('[data-port-quick]').each(function () { $(this).toggleClass('is-active', $(this).attr('data-port-quick') === v); });
		}
		$doc.on('change', 'input[data-transport]', syncTransport);
		$doc.on('click', '[data-smtp-preset]', function () {
			var $b = $(this);
			$('[data-smtp-host]').val($b.attr('data-smtp-preset'));
			$('[data-smtp-port]').val($b.attr('data-port'));
			$form.find('input[name="email[smtp_encryption]"][value="tls"]').prop('checked', true);
			$form.find('input[name="email[smtp_auth]"][type=checkbox]').prop('checked', true);
			$form.find('input[data-transport][value="smtp"]').prop('checked', true);
			$('[data-smtp-preset]').removeClass('is-active');
			$b.addClass('is-active');
			syncTransport();
			syncPortQuick();
		});
		$doc.on('input', '[data-smtp-host]', function () {
			var v = $(this).val();
			$('[data-smtp-preset]').each(function () { $(this).toggleClass('is-active', $(this).attr('data-smtp-preset') === v); });
		});
		$doc.on('click', '[data-port-quick]', function () {
			var p = $(this).attr('data-port-quick');
			$('[data-smtp-port]').val(p);
			var enc = p === '465' ? 'ssl' : (p === '587' ? 'tls' : null);
			if (enc) { $form.find('input[name="email[smtp_encryption]"][value="' + enc + '"]').prop('checked', true); }
			syncPortQuick();
		});
		$doc.on('input', '[data-smtp-port]', syncPortQuick);
		syncPortQuick();

		/* ---------- Test email ---------- */
		$doc.on('click', '[data-test-email]', function () {
			var $b = $(this);
			var $out = $('[data-test-email-out]');
			var $con = $('[data-test-email-console]');
			var html = $b.html();
			$b.addClass('is-busy').text(t('sending', 'Sending…'));
			UI.post('test_email', { to: $('[data-test-email-to]').val() })
				.done(function (data) {
					$con.html($.map(data.lines || [], function (line) {
						var cls = /^ERROR|SMTP ERROR|failed|CLIENT: [45]\d\d/i.test(line) ? 'err' : (/CLIENT: [23]\d\d|^Sent via/i.test(line) ? 'ok' : '');
						return '<span class="' + cls + '">&gt; ' + UI.escape(line) + '</span>';
					}).join('\n'));
					$('[data-test-email-status]').text(data.ok ? 'OK' : 'FAILED').attr('class', data.ok ? 'wpfs-success-text' : 'wpfs-danger-text');
					$out.prop('hidden', false);
					UI.toast(data.ok ? t('sent', 'Sent') : t('failed', 'Failed'), data.ok ? '' : 'error');
				})
				.fail(function (m) { UI.toast(m, 'error'); })
				.always(function () { $b.removeClass('is-busy').html(html); });
		});

		/* ---------- DNS check ---------- */
		var dnsIcons = { pass: 'check', warn: 'priority_high', missing: 'close' };
		$doc.on('click', '[data-dns-check]', function () {
			var $b = $(this);
			var html = $b.html();
			$b.addClass('is-busy').text(t('checking', 'Checking…'));
			UI.post('dns_check', {})
				.done(function (data) {
					$.each(data.result || {}, function (key, r) {
						var $row = $('[data-dns="' + key + '"]');
						var tone = r.status === 'pass' ? 'success' : (r.status === 'warn' ? 'warning' : 'danger');
						var label = r.status === 'pass' ? t('pass', 'Pass') : (r.status === 'warn' ? t('weak', 'p=none') : t('missing', 'Missing'));
						$row.find('.wpfsc-dns__icon').attr('class', 'wpfsc-dns__icon is-' + r.status).html('<span class="material-symbols-outlined wpfs-icon" aria-hidden="true">' + dnsIcons[r.status] + '</span>');
						$row.find('[data-dns-badge]').html('<span class="wpfs-badge wpfs-badge--' + tone + '">' + UI.escape(label) + '</span>');
						$row.find('[data-dns-record]').text(r.record || '—');
						$row.find('[data-dns-meta]').text(r.policy ? 'p=' + r.policy : '');
					});
					$('[data-dns-checked]').text(data.domain + ' — ' + new Date().toLocaleTimeString());
				})
				.fail(function (m) { UI.toast(m, 'error'); })
				.always(function () { $b.removeClass('is-busy').html(html); });
		});

		/* ---------- Spam provider panels ---------- */
		$doc.on('change', 'input[data-provider]', function () {
			var v = $(this).val();
			$('[data-provider-panel]').each(function () { $(this).prop('hidden', $(this).attr('data-provider-panel') !== v); });
		});

		/* ---------- Help search ---------- */
		var $search = $('[data-help-search]');
		function filterHelp() {
			var q = String($search.val() || '').toLowerCase().trim();
			var any = false;
			$('[data-help-item]').each(function () {
				var $i = $(this);
				var hay = (($i.attr('data-search') || '') + ' ' + $i.text()).toLowerCase();
				var hit = !q || hay.indexOf(q) !== -1;
				$i.prop('hidden', !hit);
				if (hit) { any = true; }
				if (q && hit && this.tagName === 'DETAILS') { this.open = true; }
			});
			$('.wpfsc-help-section').each(function () {
				$(this).prop('hidden', !!q && !$(this).find('[data-help-item]:not([hidden])').length);
			});
			$('[data-help-empty]').prop('hidden', any);
		}
		$search.on('input', filterHelp);
		$doc.on('click', '[data-help-query]', function () {
			$search.val($(this).attr('data-help-query')).trigger('focus');
			filterHelp();
		});
		$doc.on('click', '[data-open-hook]', function () {
			var el = document.getElementById($(this).attr('data-open-hook'));
			if (el) { el.open = true; }
		});

		/* ---------- Logs auto-refresh (off by default, remembered per browser) ---------- */
		var $auto = $('[data-autorefresh]');
		if ($auto.length) {
			var key = 'wpfs_logs_autorefresh';
			var timer = null;
			var secs = parseInt($auto.attr('data-autorefresh'), 10) || 10;
			var start = function () {
				timer = setInterval(function () {
					// Don't yank the page away while a detail row is open or a field is focused.
					if ($('.wpfsc-detail:not([hidden])').length || $(document.activeElement).is('input[type=search], select')) { return; }
					window.location.reload();
				}, secs * 1000);
			};
			var on = false;
			try { on = window.localStorage.getItem(key) === '1'; } catch (e) {}
			$auto.prop('checked', on);
			if (on) { start(); }
			$auto.on('change', function () {
				try { window.localStorage.setItem(key, this.checked ? '1' : '0'); } catch (e) {}
				clearInterval(timer);
				if (this.checked) { start(); }
			});
		}
	});
})(jQuery);
