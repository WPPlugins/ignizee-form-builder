/* FormForge — Form Builder. Depends on jQuery, jQuery UI sortable/draggable, WPFSUI (admin.js). */
(function ($) {
	'use strict';

	var boot = window.WPFSBuilderBoot;
	if (!boot) { return; }
	var UI = window.WPFSUI;
	var esc = UI.escape;

	var state = {
		formId: boot.formId,
		title: boot.title,
		status: boot.status,
		fields: boot.fields || [],
		settings: $.extend({ heading: '', description: '', eyebrow: '', submit_label: 'Submit' }, boot.settings || {}),
		selected: null
	};
	var history = [];
	var future = [];
	var dirty = false;
	var saving = false;
	var lastSnapshot = null;
	var typingTimer = null;

	var CHOICE_TYPES = ['select', 'checkbox', 'radio'];
	var LAYOUT_TYPES = ['step', 'divider', 'html'];
	var LENGTH_TYPES = ['text', 'textarea', 'password'];

	/* ---------------- Model helpers ---------------- */

	function uid() { return 'fld_' + Math.random().toString(36).slice(2, 8); }

	function slug(label) {
		return String(label || '').toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 40);
	}

	function defaults(type) {
		var meta = boot.types[type] || { label: type };
		var f = {
			id: uid(), type: type, label: meta.label, key: '', placeholder: '', help: '',
			required: false, width: 'full', css: '', default: '', min: '', max: '',
			logic: { enabled: false, action: 'show', match: 'all', rules: [] }
		};
		switch (type) {
			case 'text': f.label = 'Full Name'; f.placeholder = 'Jane Doe'; break;
			case 'email': f.label = 'Email Address'; f.placeholder = 'name@company.com'; break;
			case 'phone': f.label = 'Phone'; break;
			case 'number': f.label = 'Number'; break;
			case 'textarea': f.label = 'Message'; break;
			case 'select': f.label = 'Choose an option'; f.options = [{ label: 'Option A', value: 'Option A' }, { label: 'Option B', value: 'Option B' }]; f.layout = 'stack'; break;
			case 'checkbox': f.label = 'Select all that apply'; f.options = [{ label: 'Choice 1', value: 'Choice 1' }, { label: 'Choice 2', value: 'Choice 2' }]; f.layout = 'stack'; break;
			case 'radio': f.label = 'Pick one'; f.options = [{ label: 'Choice 1', value: 'Choice 1' }, { label: 'Choice 2', value: 'Choice 2' }]; f.layout = 'stack'; break;
			case 'file': f.label = 'Upload a file'; f.file_types = 'pdf,doc,docx,jpg,jpeg,png'; f.max_mb = 10; break;
			case 'date': f.label = 'Date'; break;
			case 'address': f.label = 'Address'; break;
			case 'url': f.label = 'Website'; f.placeholder = 'https://'; break;
			case 'rating': f.label = 'Rating'; f.max = 5; break;
			case 'password': f.label = 'Password'; break;
			case 'hidden': f.label = 'Hidden value'; break;
			case 'consent': f.label = boot.consent; f.required = true; break;
			case 'step': f.label = 'Next step'; break;
			case 'divider': f.label = ''; break;
			case 'html': f.label = 'HTML block'; f.html = '<p>Custom content or [shortcode]</p>'; break;
			case 'payment': f.label = 'Payment Amount'; f.amount_mode = 'fixed'; f.amount = 49; break;
		}
		return f;
	}

	function find(id) {
		for (var i = 0; i < state.fields.length; i++) { if (state.fields[i].id === id) { return i; } }
		return -1;
	}

	function current() {
		var i = find(state.selected);
		return i > -1 ? state.fields[i] : null;
	}

	function inputFields(exceptId) {
		return state.fields.filter(function (f) { return LAYOUT_TYPES.indexOf(f.type) === -1 && f.id !== exceptId; });
	}

	/* ---------------- History ---------------- */

	function snapshot() {
		return JSON.stringify({ title: state.title, fields: state.fields, settings: state.settings });
	}

	function commit() {
		var snap = snapshot();
		if (snap === lastSnapshot) { return; }
		if (lastSnapshot !== null) { history.push(lastSnapshot); }
		if (history.length > 80) { history.shift(); }
		future = [];
		lastSnapshot = snap;
		markDirty();
	}

	/** For keystrokes: coalesce into one history step after a pause. */
	function commitSoon() {
		clearTimeout(typingTimer);
		markDirty();
		typingTimer = setTimeout(commit, 500);
	}

	function restore(snap) {
		var s = JSON.parse(snap);
		state.title = s.title;
		state.fields = s.fields;
		state.settings = s.settings;
		lastSnapshot = snap;
		if (find(state.selected) === -1) { state.selected = null; }
		renderAll();
		markDirty();
	}

	function undo() {
		clearTimeout(typingTimer);
		commit();
		if (!history.length) { return; }
		future.push(lastSnapshot);
		restore(history.pop());
	}

	function redo() {
		if (!future.length) { return; }
		history.push(lastSnapshot);
		restore(future.pop());
	}

	function markDirty() {
		dirty = true;
		$('#wpfs-save-state').text('Unsaved changes');
		$('#wpfs-undo').prop('disabled', !history.length && lastSnapshot === snapshot());
		$('#wpfs-redo').prop('disabled', !future.length);
	}

	/* ---------------- Rendering: canvas ---------------- */

	function mockFor(f) {
		var ph = esc(f.placeholder || '');
		switch (f.type) {
			case 'textarea': return '<div class="wpfs-block__mock wpfs-block__mock--area">' + (ph || '&nbsp;') + '</div>';
			case 'select': return '<div class="wpfs-block__mock">' + esc(f.placeholder || (f.options && f.options[0] ? f.options[0].label : '— Select —')) + '<span class="material-symbols-outlined wpfs-icon">expand_more</span></div>';
			case 'checkbox':
			case 'radio':
				return '<div class="wpfs-block__choices">' + (f.options || []).map(function (o) {
					return '<span><span class="material-symbols-outlined wpfs-icon">' + (f.type === 'radio' ? 'radio_button_unchecked' : 'check_box_outline_blank') + '</span>' + esc(o.label) + '</span>';
				}).join('') + '</div>';
			case 'file': return '<div class="wpfs-block__mock" style="justify-content:center;border:2px dashed #c4c7ca;background:#fff"><span class="material-symbols-outlined wpfs-icon">upload_file</span> ' + esc((f.file_types || '').toUpperCase()) + ' · max ' + esc(f.max_mb) + ' MB</div>';
			case 'rating': return '<div class="wpfs-block__mock" style="justify-content:flex-start;color:#f5a524;font-size:20px">' + new Array((parseInt(f.max, 10) || 5) + 1).join('★') + '</div>';
			case 'address': return '<div class="wpfs-block__mock">Street, City, State, ZIP, Country</div>';
			case 'consent': return '<div class="wpfs-block__choices"><span><span class="material-symbols-outlined wpfs-icon">check_box_outline_blank</span>' + esc(f.label) + '</span></div>';
			case 'hidden': return '<div class="wpfs-block__mock"><span class="wpfs-mono">value = ' + esc(f.default || '(empty)') + '</span><span class="material-symbols-outlined wpfs-icon">visibility_off</span></div>';
			case 'payment': return '<div class="wpfs-block__mock"><strong style="color:#161c20">' + (f.amount_mode === 'user' ? 'Customer enters amount' : esc(Number(f.amount || 0).toFixed(2)) + ' ' + esc(boot.currency)) + '</strong><span class="material-symbols-outlined wpfs-icon">credit_card</span></div>';
			case 'date': return '<div class="wpfs-block__mock">yyyy-mm-dd<span class="material-symbols-outlined wpfs-icon">calendar_month</span></div>';
			case 'email': return '<div class="wpfs-block__mock">' + (ph || '&nbsp;') + '<span class="material-symbols-outlined wpfs-icon">mail</span></div>';
			default: return '<div class="wpfs-block__mock">' + (ph || '&nbsp;') + '</div>';
		}
	}

	function tagsFor(f) {
		var tags = [];
		if (f.logic && f.logic.enabled && f.logic.rules.length) {
			var r = f.logic.rules[0];
			var target = state.fields[find(r.field)];
			tags.push('<span class="wpfs-chip wpfs-chip--blue"><span class="material-symbols-outlined wpfs-icon" style="font-size:14px">alt_route</span>' + (f.logic.action === 'show' ? 'Show' : 'Hide') + ' if ' + esc(target ? target.label : '?') + ' ' + esc((boot.operators[r.operator] || r.operator).toLowerCase()) + (['empty', 'not_empty'].indexOf(r.operator) > -1 ? '' : ' "' + esc(r.value) + '"') + (f.logic.rules.length > 1 ? ' +' + (f.logic.rules.length - 1) : '') + '</span>');
		}
		if (f.key && f.key !== f.id) { tags.push('<span class="wpfs-chip">' + esc(f.key) + '</span>'); }
		if (f.required) { tags.push('<span class="wpfs-badge wpfs-badge--danger">Required</span>'); }
		else if (LAYOUT_TYPES.indexOf(f.type) === -1 && f.type !== 'hidden') { tags.push('<span class="wpfs-faint">Optional</span>'); }
		return tags.join('');
	}

	function blockHtml(f) {
		var meta = boot.types[f.type] || { label: f.type, icon: 'widgets' };
		var toolbar = '<div class="wpfs-block__toolbar" role="toolbar"><span class="wpfs-block__type"><span class="material-symbols-outlined wpfs-icon" style="font-size:15px">' + esc(meta.icon) + '</span>' + esc(meta.label) + '</span>' +
			'<button type="button" data-act="up" title="Move up"><span class="material-symbols-outlined wpfs-icon">arrow_upward</span></button>' +
			'<button type="button" data-act="down" title="Move down"><span class="material-symbols-outlined wpfs-icon">arrow_downward</span></button>' +
			'<button type="button" data-act="width" title="Toggle half / full width"><span class="material-symbols-outlined wpfs-icon">' + (f.width === 'half' ? 'width_full' : 'width_normal') + '</span></button>' +
			'<button type="button" data-act="dup" title="Duplicate"><span class="material-symbols-outlined wpfs-icon">content_copy</span></button>' +
			'<button type="button" data-act="del" title="Delete"><span class="material-symbols-outlined wpfs-icon">delete</span></button></div>';
		var cls = 'wpfs-block' + (f.width === 'half' && f.type !== 'step' ? ' wpfs-block--half' : '') + (f.id === state.selected ? ' is-selected' : '');
		var inner;
		if (f.type === 'step') {
			inner = '<div class="wpfs-block__step">Step · ' + esc(f.label || 'Untitled step') + '</div>';
		} else if (f.type === 'divider') {
			inner = (f.label ? '<div class="wpfs-block__label" style="font-family:var(--f-display);font-size:16px">' + esc(f.label) + '</div>' : '') + '<hr style="border:0;border-top:1px solid #dde3e8;margin:8px 0 0">';
		} else if (f.type === 'html') {
			inner = '<div class="wpfs-block__head"><span class="wpfs-block__label">' + esc(f.label || 'HTML') + '</span></div><div class="wpfs-block__mock wpfs-mono" style="white-space:pre-wrap">' + esc((f.html || '').slice(0, 160)) + '</div>';
		} else {
			inner = '<div class="wpfs-block__head"><span class="wpfs-block__label">' + (f.type === 'consent' ? 'Consent' : esc(f.label || '(no label)')) + (f.required ? ' <span class="req">*</span>' : '') + '</span><span class="wpfs-block__tags">' + tagsFor(f) + '</span></div>' + mockFor(f) + (f.help ? '<div class="wpfs-block__help">' + esc(f.help) + '</div>' : '');
		}
		return '<div class="' + cls + '" data-id="' + esc(f.id) + '" tabindex="0" role="button" aria-label="' + esc(meta.label + ': ' + (f.label || '')) + '">' + toolbar + '<span class="wpfs-block__handle material-symbols-outlined wpfs-icon">drag_indicator</span>' + inner + '</div>';
	}

	function renderCanvas() {
		var $b = $('#wpfs-blocks');
		if (!state.fields.length) {
			$b.html('<div class="wpfs-empty" style="flex:1 1 100%;padding:28px"><span class="material-symbols-outlined wpfs-icon">touch_app</span><h3>Start building</h3><p>Click a block in the library or drag it here.</p></div>');
			return;
		}
		$b.html(state.fields.map(blockHtml).join(''));
	}

	function renderHead() {
		$('#wpfs-title').val(state.title);
		$('#wpfs-eyebrow').val(state.settings.eyebrow || '');
		$('#wpfs-heading').val(state.settings.heading || '');
		$('#wpfs-description').val(state.settings.description || '');
		$('#wpfs-submit-label').val(state.settings.submit_label || 'Submit');
	}

	function renderBar() {
		var live = state.status === 'published';
		$('#wpfs-status-badge').html('<span class="wpfs-badge wpfs-badge--' + (live ? 'success' : 'warning') + '"><i class="wpfs-dot"></i>' + (live ? 'Live' : 'Draft') + '</span>');
		$('#wpfs-publish span:not(.wpfs-icon)').text(live ? 'Update Live Form' : 'Save & Publish');
		if (state.formId) {
			var sc = '[wpfs_form id="' + state.formId + '"]';
			$('#wpfs-shortcode').prop('hidden', false).attr('data-copy', sc).find('span:not(.wpfs-icon)').text(sc);
			$('#wpfs-preview').prop('hidden', false).attr('href', boot.previewUrl.replace('__ID__', state.formId));
			$('#wpfs-form-id-display').text('#' + state.formId);
			$('#wpfs-embed').html('<button type="button" class="wpfs-copy" data-copy="' + esc(sc) + '"><code>' + esc(sc) + '</code><span class="material-symbols-outlined wpfs-icon">content_copy</span></button>');
			$('#wpfs-form-links').html(
				link('settings', 'account_tree', 'Notifications, logic & payments') +
				link('styler', 'palette', 'Theme & styling') +
				link('entries', 'monitoring', 'Entries & analytics')
			);
		} else {
			$('#wpfs-form-links').html('<p class="wpfs-faint">Save the form to unlock settings, styling and entries.</p>');
		}
		$('#wpfs-workspace-tabs [data-workspace]').not('[data-workspace=build]').prop('disabled', !state.formId)
			.attr('title', state.formId ? '' : 'Save the form first');
		$('#wpfs-undo').prop('disabled', !history.length);
		$('#wpfs-redo').prop('disabled', !future.length);
	}

	function link(workspace, icon, label) {
		return '<button type="button" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" style="justify-content:flex-start" data-workspace-go="' + workspace + '"><span class="material-symbols-outlined wpfs-icon">' + icon + '</span>' + esc(label) + '</button>';
	}

	/* ---------------- Workspace (Settings / Theme / Entries loaded in place) ---------------- */

	var workspace = { current: 'build', loaded: {}, saves: 0 };

	function openWorkspace(name) {
		if (name !== 'build' && !state.formId) { UI.toast('Save the form first', 'error'); return; }
		if (name !== 'build' && dirty) {
			if (window.confirm('You have unsaved builder changes. Save them now so ' + name + ' uses the latest fields?\n\nOK = save first · Cancel = open the last saved version')) {
				save(state.status === 'published' ? '' : 'draft', function () { openWorkspace(name); });
				return;
			}
		}
		workspace.current = name;
		$('#wpfs-workspace-tabs [data-workspace]').each(function () {
			var on = $(this).attr('data-workspace') === name;
			$(this).toggleClass('is-active', on).attr('aria-selected', on ? 'true' : 'false');
		});
		var build = name === 'build';
		$('#wpfs-build-pane').prop('hidden', !build);
		$('#wpfs-workspace').prop('hidden', build);
		$('#wpfs-bar .wpfs-builder__group').toggle(build);
		if (build) { return; }

		var src = boot.workspace[name] + '&form_id=' + state.formId;
		var frame = document.getElementById('wpfs-workspace-frame');
		var stale = workspace.loaded[name] !== workspace.saves || $(frame).data('ws') !== name;
		if (stale) {
			$('#wpfs-workspace-loading').prop('hidden', false);
			$(frame).data('ws', name);
			workspace.loaded[name] = workspace.saves;
			frame.src = src;
		}
		watchFrame();
	}

	/** Wire the frame as soon as its DOM is ready instead of waiting for fonts/images (load event). */
	function watchFrame() {
		var frame = document.getElementById('wpfs-workspace-frame');
		var tries = 0;
		clearInterval(workspace.timer);
		workspace.timer = setInterval(function () {
			tries++;
			var doc;
			try { doc = frame.contentDocument; } catch (e) { clearInterval(workspace.timer); return; }
			if (doc && doc.readyState !== 'loading' && doc.body && doc.location.href !== 'about:blank' && !doc.__wpfsWired) {
				clearInterval(workspace.timer);
				wireFrame();
				// Show the loader again when the embedded screen navigates (save, tab, filter).
				frame.contentWindow.addEventListener('beforeunload', function () {
					$('#wpfs-workspace-loading').prop('hidden', false);
					setTimeout(watchFrame, 50);
				});
			}
			// Same document after ~1.5s (e.g. a file download): nothing navigated, drop the loader.
			if (doc && doc.__wpfsWired && tries > 15) {
				clearInterval(workspace.timer);
				$('#wpfs-workspace-loading').prop('hidden', true);
			}
			if (tries > 400) { clearInterval(workspace.timer); }
		}, 100);
	}

	function fitFrame() {
		var frame = document.getElementById('wpfs-workspace-frame');
		try {
			var doc = frame.contentDocument;
			if (!doc || !doc.body) { return; }
			// Measure our app root: html/body/#wpwrap are 100% tall, so they never shrink.
			var app = doc.querySelector('.wpfs-app');
			var h = app ? Math.ceil(app.getBoundingClientRect().bottom + (frame.contentWindow.scrollY || 0)) + 24 : doc.documentElement.scrollHeight;
			frame.style.height = Math.max(420, h) + 'px';
		} catch (e) {}
	}

	function wireFrame() {
		var frame = document.getElementById('wpfs-workspace-frame');
		var doc;
		try { doc = frame.contentDocument; } catch (e) { return; }
		if (!doc || !doc.body || doc.location.href === 'about:blank') { return; }
		$('#wpfs-workspace-loading').prop('hidden', true);
		fitFrame();
		if (doc.__wpfsWired) { return; }
		doc.__wpfsWired = true;
		if (window.ResizeObserver) { new ResizeObserver(fitFrame).observe(doc.querySelector('.wpfs-app') || doc.body); }

		// Links to other screens: route builder tabs in place, send everything else to the top window.
		doc.addEventListener('click', function (e) {
			var a = e.target.closest && e.target.closest('a[href]');
			if (!a || a.target === '_blank' || e.defaultPrevented) { return; }
			var url;
			try { url = new URL(a.href, frame.contentWindow.location.href); } catch (err) { return; }
			if (url.origin !== window.location.origin) { return; }
			var page = url.searchParams.get('page');
			var map = { 'wpfs-form-settings': 'settings', 'wpfs-styler': 'styler', 'wpfs-entries': 'entries', 'wpfs-builder': 'build' };
			var target = map[page];
			if (target && target === workspace.current && url.searchParams.get('form_id') !== String(state.formId) && page !== 'wpfs-builder' && url.searchParams.get('form_id')) {
				e.preventDefault();
				window.top.location.href = boot.builderUrl + '&form_id=' + url.searchParams.get('form_id');
				return;
			}
			if (target === 'build') { e.preventDefault(); openWorkspace('build'); return; }
			if (target && target === workspace.current) {
				if (!url.searchParams.get('wpfs_embed')) {
					e.preventDefault();
					url.searchParams.set('wpfs_embed', '1');
					frame.contentWindow.location.href = url.toString();
				}
				return;
			}
			if (target) { e.preventDefault(); openWorkspace(target); return; }
			if (url.pathname.indexOf('/wp-admin/') !== -1 && !/admin-post\.php|admin-ajax\.php/.test(url.pathname)) {
				e.preventDefault();
				window.top.location.href = url.toString();
			}
		}, true);
	}

	/* ---------------- Rendering: inspector ---------------- */

	function input(name, value, attrs) {
		return '<input class="wpfs-input wpfs-input--sm" data-prop="' + name + '" value="' + esc(value == null ? '' : value) + '" ' + (attrs || '') + '>';
	}

	function group(label, control, help) {
		return '<div class="wpfs-fieldset"><label class="wpfs-fieldset__label">' + label + '</label>' + control + (help ? '<p class="wpfs-fieldset__help">' + help + '</p>' : '') + '</div>';
	}

	function toggleRow(name, checked, title, desc) {
		return '<div class="wpfs-row wpfs-mt-sm" style="padding:10px 12px"><div class="wpfs-row__text"><strong style="font-size:13px">' + title + '</strong>' + (desc ? '<span>' + desc + '</span>' : '') + '</div><label class="wpfs-switch wpfs-switch--blue"><input type="checkbox" data-prop="' + name + '"' + (checked ? ' checked' : '') + '><span></span></label></div>';
	}

	function renderInspector() {
		var f = current();
		var $p = $('#wpfs-inspector-field');
		if (!f) {
			$p.html('<div class="wpfs-empty" style="padding:32px 8px"><span class="material-symbols-outlined wpfs-icon">ads_click</span><h3>No block selected</h3><p>Select a block on the canvas to edit its label, validation, field key and conditional logic.</p></div>');
			return;
		}
		var meta = boot.types[f.type] || { label: f.type };
		var h = '<div class="wpfs-inspector__type"><div><small>Inspecting element</small><strong>' + esc(f.label || meta.label) + ' [' + esc(meta.label) + ']</strong></div><span class="wpfs-badge wpfs-badge--info">ID: ' + esc(f.id) + '</span></div>';
		var isInput = LAYOUT_TYPES.indexOf(f.type) === -1;

		if (f.type === 'consent') {
			h += group('Consent text', '<textarea class="wpfs-input wpfs-input--sm" data-prop="label" rows="3">' + esc(f.label) + '</textarea>');
		} else {
			h += group(f.type === 'step' ? 'Step title' : (f.type === 'divider' ? 'Section title (optional)' : 'Field label'), input('label', f.label));
		}
		if (isInput) {
			h += group('Meta key (REST / smart tags)', input('key', f.key, 'placeholder="' + esc(slug(f.label) || f.id) + '"'), 'Used in <code>{field:key}</code> smart tags and exports.');
		}
		if (['text', 'email', 'phone', 'number', 'textarea', 'url', 'password', 'select'].indexOf(f.type) > -1) {
			h += group(f.type === 'select' ? 'Placeholder option' : 'Placeholder text', input('placeholder', f.placeholder));
		}
		if (isInput && f.type !== 'hidden') {
			h += group('Help text / description', '<textarea class="wpfs-input wpfs-input--sm" data-prop="help" rows="2">' + esc(f.help) + '</textarea>');
			h += toggleRow('required', f.required, 'Mandatory field', 'Validated in the browser and on the server');
		}
		if (f.type !== 'step' && f.type !== 'hidden') {
			h += group('Width', '<div class="wpfs-segment wpfs-segment--block"><label><input type="radio" name="wpfs-w" data-prop="width" value="full"' + (f.width !== 'half' ? ' checked' : '') + '><span>Full</span></label><label><input type="radio" name="wpfs-w" data-prop="width" value="half"' + (f.width === 'half' ? ' checked' : '') + '><span>Half</span></label></div>');
		}
		if (LENGTH_TYPES.indexOf(f.type) > -1) {
			h += '<div class="wpfs-grid wpfs-grid--2" style="gap:8px">' + group('Min chars', input('min', f.min, 'type="number" min="0"')) + group('Max chars', input('max', f.max, 'type="number" min="0"')) + '</div>';
		}
		if (f.type === 'number') {
			h += '<div class="wpfs-grid wpfs-grid--2" style="gap:8px">' + group('Min value', input('min', f.min, 'type="number" step="any"')) + group('Max value', input('max', f.max, 'type="number" step="any"')) + '</div>';
		}
		if (f.type === 'rating') {
			h += group('Number of stars', input('max', f.max || 5, 'type="number" min="3" max="10"'));
		}
		if (CHOICE_TYPES.indexOf(f.type) > -1) {
			h += '<div class="wpfs-fieldset"><label class="wpfs-fieldset__label">Options</label><div id="wpfs-options">' + (f.options || []).map(function (o, i) {
				return '<div class="wpfs-opt-row" data-index="' + i + '"><input class="wpfs-input" data-opt="label" value="' + esc(o.label) + '" placeholder="Label"><input class="wpfs-input" data-opt="value" value="' + esc(o.value) + '" placeholder="Value" style="max-width:38%"><button type="button" class="wpfs-btn wpfs-btn--icon wpfs-btn--xs" data-opt-act="up" title="Move up"><span class="material-symbols-outlined wpfs-icon">arrow_upward</span></button><button type="button" class="wpfs-btn wpfs-btn--icon wpfs-btn--xs" data-opt-act="del" title="Remove"><span class="material-symbols-outlined wpfs-icon">close</span></button></div>';
			}).join('') + '</div><div class="wpfs-flex"><button type="button" class="wpfs-link-btn" id="wpfs-opt-add"><span class="material-symbols-outlined wpfs-icon">add</span>Add option</button><button type="button" class="wpfs-link-btn" id="wpfs-opt-bulk"><span class="material-symbols-outlined wpfs-icon">playlist_add</span>Bulk edit</button></div></div>';
			if (f.type !== 'select') {
				h += group('Layout', '<div class="wpfs-segment wpfs-segment--block">' + ['stack', 'inline', 'cards'].map(function (l) {
					return '<label><input type="radio" name="wpfs-layout" data-prop="layout" value="' + l + '"' + ((f.layout || 'stack') === l ? ' checked' : '') + '><span>' + l.charAt(0).toUpperCase() + l.slice(1) + '</span></label>';
				}).join('') + '</div>');
			}
		}
		if (f.type === 'file') {
			h += group('Allowed extensions', input('file_types', f.file_types, 'placeholder="pdf,jpg,png"'), 'Comma separated. Executables are always blocked by WordPress.');
			h += group('Max size (MB)', input('max_mb', f.max_mb, 'type="number" min="1" max="100"'));
		}
		if (f.type === 'html') {
			h += group('HTML / shortcode', '<textarea class="wpfs-input wpfs-input--sm wpfs-input--mono" data-prop="html" rows="6">' + esc(f.html) + '</textarea>', 'Sanitized with wp_kses_post. Shortcodes are rendered.');
		}
		if (f.type === 'payment') {
			h += group('Amount', '<div class="wpfs-segment wpfs-segment--block"><label><input type="radio" name="wpfs-am" data-prop="amount_mode" value="fixed"' + (f.amount_mode !== 'user' ? ' checked' : '') + '><span>Fixed</span></label><label><input type="radio" name="wpfs-am" data-prop="amount_mode" value="user"' + (f.amount_mode === 'user' ? ' checked' : '') + '><span>Customer enters</span></label></div>');
			h += group(f.amount_mode === 'user' ? 'Suggested amount (' + esc(boot.currency) + ')' : 'Amount (' + esc(boot.currency) + ')', input('amount', f.amount, 'type="number" min="0" step="0.01"'), 'Enable payments for this form under Settings & Logic → Payments.');
		}
		if (isInput && ['file', 'consent', 'payment', 'rating', 'address'].indexOf(f.type) === -1) {
			h += group(f.type === 'hidden' ? 'Value' : 'Default value', input('default', f.default), 'Smart tags: <code>{user_email}</code> <code>{user_display_name}</code> <code>{page_url}</code> <code>{query_var:utm_source}</code>');
		}
		if (f.type !== 'step') {
			h += group('Custom CSS classes', input('css', f.css, 'placeholder="my-class another"'));
		}
		if (f.type !== 'step') { h += logicEditor(f); }
		h += '<div class="wpfs-flex wpfs-flex--between wpfs-mt"><button type="button" class="wpfs-link-btn wpfs-link-btn--danger" data-block-del><span class="material-symbols-outlined wpfs-icon">delete</span>Delete block</button><button type="button" class="wpfs-link-btn" data-block-dup><span class="material-symbols-outlined wpfs-icon">content_copy</span>Duplicate</button></div>';
		$p.html(h);
	}

	function logicEditor(f) {
		var logic = f.logic || { enabled: false, action: 'show', match: 'all', rules: [] };
		var sources = inputFields(f.id);
		var h = '<details class="wpfs-acc wpfs-mt"' + (logic.enabled ? ' open' : '') + '><summary><span class="material-symbols-outlined wpfs-icon" style="color:#0062a1">alt_route</span>Conditional Logic' + (logic.enabled ? ' <span class="wpfs-badge wpfs-badge--info">On</span>' : '') + '</summary><div class="wpfs-acc__body">';
		h += toggleRow('logic.enabled', logic.enabled, 'Enable logic rules', 'Show or hide this block based on other answers');
		if (!sources.length) {
			return h + '<p class="wpfs-faint wpfs-mt-sm">Add another input field first.</p></div></details>';
		}
		if (logic.enabled) {
			h += '<div class="wpfs-flex wpfs-mt-sm wpfs-flex--wrap" style="font-size:13px"><select class="wpfs-input wpfs-input--sm" data-prop="logic.action" style="width:auto"><option value="show"' + (logic.action === 'show' ? ' selected' : '') + '>Show</option><option value="hide"' + (logic.action === 'hide' ? ' selected' : '') + '>Hide</option></select> this block if <select class="wpfs-input wpfs-input--sm" data-prop="logic.match" style="width:auto"><option value="all"' + (logic.match !== 'any' ? ' selected' : '') + '>all</option><option value="any"' + (logic.match === 'any' ? ' selected' : '') + '>any</option></select> rules match:</div><div class="wpfs-mt-sm" id="wpfs-rules">';
			(logic.rules.length ? logic.rules : []).forEach(function (r, i) {
				var target = state.fields[find(r.field)];
				var noValue = ['empty', 'not_empty'].indexOf(r.operator) > -1;
				var valueCtl;
				if (target && target.options && target.options.length) {
					valueCtl = '<select class="wpfs-input" data-rule="value">' + target.options.map(function (o) { return '<option value="' + esc(o.value) + '"' + (o.value === r.value ? ' selected' : '') + '>' + esc(o.label) + '</option>'; }).join('') + '</select>';
				} else {
					valueCtl = '<input class="wpfs-input" data-rule="value" value="' + esc(r.value) + '" placeholder="Value">';
				}
				h += '<div class="wpfs-logic-rule" data-index="' + i + '"><button type="button" class="wpfs-btn wpfs-btn--icon wpfs-btn--xs wpfs-logic-rule__del" data-rule-del title="Remove rule"><span class="material-symbols-outlined wpfs-icon">close</span></button>' +
					'<select class="wpfs-input" data-rule="field" style="width:calc(100% - 32px)">' + sources.map(function (s) { return '<option value="' + esc(s.id) + '"' + (s.id === r.field ? ' selected' : '') + '>' + esc(s.label || s.id) + '</option>'; }).join('') + '</select>' +
					'<select class="wpfs-input" data-rule="operator">' + Object.keys(boot.operators).map(function (k) { return '<option value="' + k + '"' + (k === r.operator ? ' selected' : '') + '>' + esc(boot.operators[k]) + '</option>'; }).join('') + '</select>' +
					(noValue ? '' : valueCtl) + '</div>';
			});
			h += '</div><button type="button" class="wpfs-link-btn" id="wpfs-rule-add"><span class="material-symbols-outlined wpfs-icon">add</span>Add rule</button>';
		}
		return h + '</div></details>';
	}

	function renderAll() {
		renderHead();
		renderCanvas();
		renderInspector();
		renderBar();
		initSortable();
	}

	/* ---------------- Mutations ---------------- */

	function addField(type, index) {
		var f = defaults(type);
		if (index === undefined || index < 0) {
			var sel = find(state.selected);
			index = sel > -1 ? sel + 1 : state.fields.length;
		}
		state.fields.splice(index, 0, f);
		state.selected = f.id;
		commit();
		renderAll();
		var $el = $('.wpfs-block[data-id="' + f.id + '"]');
		if ($el.length) { $el[0].scrollIntoView({ behavior: 'smooth', block: 'center' }); }
		$('[data-inspector-tab=field]').trigger('click');
	}

	function setProp(path, value) {
		var f = current();
		if (!f) { return; }
		if (path.indexOf('logic.') === 0) {
			f.logic = f.logic || { enabled: false, action: 'show', match: 'all', rules: [] };
			var key = path.slice(6);
			f.logic[key] = value;
			if (key === 'enabled' && value && !f.logic.rules.length) {
				var src = inputFields(f.id)[0];
				if (src) { f.logic.rules.push({ field: src.id, operator: 'is', value: src.options && src.options[0] ? src.options[0].value : '' }); }
			}
			return;
		}
		if (['min', 'max', 'max_mb', 'amount'].indexOf(path) > -1) { value = value === '' ? '' : Number(value); }
		f[path] = value;
	}

	function refreshBlock(id) {
		var i = find(id);
		if (i === -1) { return; }
		$('.wpfs-block[data-id="' + id + '"]').replaceWith(blockHtml(state.fields[i]));
	}

	function move(id, delta) {
		var i = find(id);
		var j = i + delta;
		if (i < 0 || j < 0 || j >= state.fields.length) { return; }
		var tmp = state.fields[i];
		state.fields[i] = state.fields[j];
		state.fields[j] = tmp;
		commit();
		renderCanvas();
		initSortable();
	}

	function duplicate(id) {
		var i = find(id);
		if (i < 0) { return; }
		var copy = JSON.parse(JSON.stringify(state.fields[i]));
		copy.id = uid();
		copy.key = copy.key ? copy.key + '_copy' : '';
		copy.label = copy.label ? copy.label + ' (copy)' : copy.label;
		state.fields.splice(i + 1, 0, copy);
		state.selected = copy.id;
		commit();
		renderAll();
	}

	function remove(id) {
		var i = find(id);
		if (i < 0) { return; }
		var used = state.fields.filter(function (f) { return f.logic && f.logic.rules && f.logic.rules.some(function (r) { return r.field === id; }); });
		if (used.length && !window.confirm('Other blocks use this field in their conditional logic (' + used.map(function (u) { return u.label; }).join(', ') + '). Delete anyway? Their rules referencing it will be removed.')) { return; }
		state.fields.splice(i, 1);
		state.fields.forEach(function (f) {
			if (f.logic && f.logic.rules) {
				f.logic.rules = f.logic.rules.filter(function (r) { return r.field !== id; });
				if (!f.logic.rules.length) { f.logic.enabled = false; }
			}
		});
		state.selected = state.fields[i] ? state.fields[i].id : (state.fields[i - 1] ? state.fields[i - 1].id : null);
		commit();
		renderAll();
	}

	/* ---------------- Drag & drop ---------------- */

	function initSortable() {
		var $b = $('#wpfs-blocks');
		if ($b.data('ui-sortable')) { $b.sortable('destroy'); }
		$b.sortable({
			items: '> .wpfs-block',
			handle: '.wpfs-block__handle, .wpfs-block__head, .wpfs-block__step',
			placeholder: 'wpfs-block-placeholder',
			tolerance: 'pointer',
			cancel: 'button, input, textarea, select',
			receive: function (e, ui) {
				var type = ui.item.attr('data-type');
				var index = $b.children().index($b.children('.wpfs-lib-item'));
				$b.children('.wpfs-lib-item').remove();
				addField(type, index < 0 ? state.fields.length : index);
			},
			update: function (e, ui) {
				if (ui.item.hasClass('wpfs-lib-item')) { return; }
				var order = $b.children('.wpfs-block').map(function () { return $(this).attr('data-id'); }).get();
				if (order.length !== state.fields.length) { return; }
				state.fields.sort(function (a, b) { return order.indexOf(a.id) - order.indexOf(b.id); });
				commit();
			}
		});
		$('.wpfs-lib-item').each(function () {
			var $i = $(this);
			if ($i.data('ui-draggable')) { $i.draggable('destroy'); }
			$i.draggable({ connectToSortable: '#wpfs-blocks', helper: 'clone', revert: 'invalid', appendTo: 'body', zIndex: 10000 });
		});
	}

	/* ---------------- Save ---------------- */

	function save(status, onSaved) {
		if (saving) { return; }
		clearTimeout(typingTimer);
		commit();
		var problems = validate();
		if (problems.length && status === 'published') {
			if (!window.confirm('Some issues were found:\n\n• ' + problems.join('\n• ') + '\n\nPublish anyway?')) { return; }
		}
		saving = true;
		var $btn = status === 'published' ? $('#wpfs-publish') : $('#wpfs-save-draft');
		$btn.addClass('is-busy');
		$('#wpfs-save-state').text('Saving…');
		UI.post('save_form', {
			form_id: state.formId,
			title: state.title,
			status: status || '',
			fields: JSON.stringify(state.fields),
			settings: JSON.stringify(state.settings)
		}).done(function (data) {
			var isNew = !state.formId;
			state.formId = data.form_id;
			state.status = data.status;
			// Server may normalise ids/keys; keep selection stable by index.
			var selIndex = find(state.selected);
			state.fields = data.fields;
			state.selected = selIndex > -1 && state.fields[selIndex] ? state.fields[selIndex].id : null;
			lastSnapshot = snapshot();
			dirty = false;
			$('#wpfs-save-state').text('Saved at ' + data.saved_at + ' · rev ' + data.revision);
			UI.toast(status === 'published' ? 'Form published' : 'Draft saved');
			if (isNew && window.history.replaceState) {
				window.history.replaceState(null, '', boot.builderUrl + '&form_id=' + data.form_id);
			}
			workspace.saves++;
			renderAll();
			if (onSaved) { onSaved(); }
		}).fail(function (msg) {
			$('#wpfs-save-state').text('Save failed');
			UI.toast(msg, 'error');
		}).always(function () {
			saving = false;
			$btn.removeClass('is-busy');
		});
	}

	function validate() {
		var problems = [];
		var keys = {};
		var inputs = inputFields();
		if (!inputs.length) { problems.push('The form has no input fields.'); }
		inputs.forEach(function (f) {
			var k = f.key || f.id;
			if (keys[k]) { problems.push('Duplicate meta key "' + k + '".'); }
			keys[k] = true;
			if (!f.label && f.type !== 'hidden') { problems.push('A ' + f.type + ' field has no label.'); }
			if (CHOICE_TYPES.indexOf(f.type) > -1 && (!f.options || !f.options.length)) { problems.push('"' + f.label + '" has no options.'); }
		});
		if (state.fields.length && state.fields[state.fields.length - 1].type === 'step') { problems.push('The form ends with an empty step.'); }
		return problems;
	}

	/* ---------------- Events ---------------- */

	$(function () {
		lastSnapshot = snapshot();
		renderAll();
		$('#wpfs-save-state').text(boot.updated ? 'Last saved ' + boot.updated + (boot.revision ? ' · rev ' + boot.revision : '') : 'New form — not saved yet');

		$('#wpfs-title').on('input', function () { state.title = this.value; commitSoon(); });
		$('#wpfs-eyebrow').on('input', function () { state.settings.eyebrow = this.value; commitSoon(); });
		$('#wpfs-heading').on('input', function () { state.settings.heading = this.value; commitSoon(); });
		$('#wpfs-description').on('input', function () { state.settings.description = this.value; commitSoon(); });
		$('#wpfs-submit-label').on('input', function () { state.settings.submit_label = this.value; commitSoon(); });

		$(document).on('click', '.wpfs-lib-item', function (e) {
			if ($(this).hasClass('ui-draggable-dragging')) { return; }
			e.preventDefault();
			addField($(this).attr('data-type'));
		});
		$('#wpfs-add-zone').on('click', function () {
			$('.wpfs-search input').trigger('focus');
			UI.toast('Pick a block from the library on the left');
		});

		$('#wpfs-blocks').on('click', '.wpfs-block', function (e) {
			var id = $(this).attr('data-id');
			var act = $(e.target).closest('[data-act]').attr('data-act');
			if (act === 'up') { return move(id, -1); }
			if (act === 'down') { return move(id, 1); }
			if (act === 'dup') { return duplicate(id); }
			if (act === 'del') { return remove(id); }
			if (act === 'width') {
				var f = state.fields[find(id)];
				f.width = f.width === 'half' ? 'full' : 'half';
				commit();
				refreshBlock(id);
				renderInspector();
				return;
			}
			if (state.selected !== id) {
				state.selected = id;
				$('.wpfs-block').removeClass('is-selected');
				$(this).addClass('is-selected');
				renderInspector();
				$('[data-inspector-tab=field]').trigger('click');
			}
		}).on('keydown', '.wpfs-block', function (e) {
			if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); $(this).trigger('click'); }
		});

		// Inspector prop edits.
		var $insp = $('#wpfs-inspector-field');
		$insp.on('input change', '[data-prop]', function (e) {
			var $el = $(this);
			var prop = $el.attr('data-prop');
			var value = $el.is(':checkbox') ? $el.is(':checked') : $el.val();
			if ($el.is(':radio') && !$el.is(':checked')) { return; }
			setProp(prop, value);
			var structural = $el.is(':checkbox, :radio, select') || prop === 'amount_mode';
			var f = current();
			refreshBlock(f.id);
			if (structural) {
				commit();
				if (e.type === 'change') { renderInspector(); }
			} else {
				commitSoon();
				if (prop === 'label') { $('.wpfs-inspector__type strong').text((f.label || '') + ' [' + (boot.types[f.type] || {}).label + ']'); }
			}
		});

		// Options editor.
		$insp.on('input', '[data-opt]', function () {
			var f = current();
			var i = parseInt($(this).closest('.wpfs-opt-row').attr('data-index'), 10);
			var which = $(this).attr('data-opt');
			var oldLabel = f.options[i].label;
			f.options[i][which] = this.value;
			if (which === 'label' && (f.options[i].value === oldLabel || f.options[i].value === '')) {
				f.options[i].value = this.value;
				$(this).siblings('[data-opt=value]').val(this.value);
			}
			refreshBlock(f.id);
			commitSoon();
		});
		$insp.on('click', '[data-opt-act]', function () {
			var f = current();
			var i = parseInt($(this).closest('.wpfs-opt-row').attr('data-index'), 10);
			if ($(this).attr('data-opt-act') === 'del') { f.options.splice(i, 1); }
			if ($(this).attr('data-opt-act') === 'up' && i > 0) { f.options.splice(i - 1, 0, f.options.splice(i, 1)[0]); }
			commit();
			refreshBlock(f.id);
			renderInspector();
		});
		$insp.on('click', '#wpfs-opt-add', function () {
			var f = current();
			var n = (f.options || []).length + 1;
			f.options = f.options || [];
			f.options.push({ label: 'Option ' + n, value: 'Option ' + n });
			commit();
			refreshBlock(f.id);
			renderInspector();
			$('#wpfs-options .wpfs-opt-row:last [data-opt=label]').trigger('focus').trigger('select');
		});
		$insp.on('click', '#wpfs-opt-bulk', function () {
			var f = current();
			var text = window.prompt('One option per line. Use "Label|value" to set a different stored value.', (f.options || []).map(function (o) { return o.label === o.value ? o.label : o.label + '|' + o.value; }).join('\n'));
			if (text === null) { return; }
			f.options = text.split('\n').map(function (l) { return l.trim(); }).filter(Boolean).map(function (l) {
				var parts = l.split('|');
				return { label: parts[0].trim(), value: (parts[1] || parts[0]).trim() };
			});
			commit();
			refreshBlock(f.id);
			renderInspector();
		});

		// Logic rules.
		$insp.on('change input', '[data-rule]', function (e) {
			var f = current();
			var i = parseInt($(this).closest('.wpfs-logic-rule').attr('data-index'), 10);
			var key = $(this).attr('data-rule');
			f.logic.rules[i][key] = this.value;
			if (key === 'field') {
				var t = state.fields[find(this.value)];
				f.logic.rules[i].value = t && t.options && t.options[0] ? t.options[0].value : '';
			}
			refreshBlock(f.id);
			if (e.type === 'change') { commit(); if (key !== 'value') { renderInspector(); } } else { commitSoon(); }
		});
		$insp.on('click', '#wpfs-rule-add', function () {
			var f = current();
			var src = inputFields(f.id)[0];
			f.logic.rules.push({ field: src.id, operator: 'is', value: src.options && src.options[0] ? src.options[0].value : '' });
			commit();
			refreshBlock(f.id);
			renderInspector();
		});
		$insp.on('click', '[data-rule-del]', function () {
			var f = current();
			f.logic.rules.splice(parseInt($(this).closest('.wpfs-logic-rule').attr('data-index'), 10), 1);
			if (!f.logic.rules.length) { f.logic.enabled = false; }
			commit();
			refreshBlock(f.id);
			renderInspector();
		});
		$insp.on('click', '[data-block-del]', function () { remove(state.selected); });
		$insp.on('click', '[data-block-dup]', function () { duplicate(state.selected); });

		// Inspector tabs.
		$('[data-inspector-tab]').on('click', function () {
			var tab = $(this).attr('data-inspector-tab');
			$(this).addClass('is-active').siblings().removeClass('is-active');
			$('#wpfs-inspector-field').prop('hidden', tab !== 'field');
			$('#wpfs-inspector-form').prop('hidden', tab !== 'form');
		});

		// Device widths.
		$('[data-canvas-device]').on('click', function () {
			$('#wpfs-canvas').attr('data-device', $(this).attr('data-canvas-device'));
			$(this).addClass('is-active').siblings().removeClass('is-active');
		});

		$('#wpfs-workspace-tabs').on('click', '[data-workspace]', function () { openWorkspace($(this).attr('data-workspace')); });
		$(document).on('click', '[data-workspace-go]', function () { openWorkspace($(this).attr('data-workspace-go')); });
		$('#wpfs-workspace-frame').on('load', wireFrame);
		var initialTab = (window.location.hash || '').replace('#', '');
		if (boot.workspace[initialTab] && state.formId) { openWorkspace(initialTab); }

		$('#wpfs-undo').on('click', undo);
		$('#wpfs-redo').on('click', redo);
		$('#wpfs-save-draft').on('click', function () { save(state.status === 'published' ? '' : 'draft'); });
		$('#wpfs-publish').on('click', function () { save('published'); });

		$(document).on('keydown', function (e) {
			var mod = e.metaKey || e.ctrlKey;
			if (!mod) { return; }
			var inField = $(e.target).is('input, textarea, select');
			if (e.key.toLowerCase() === 's') { e.preventDefault(); save(state.status === 'published' ? '' : 'draft'); }
			if (e.key.toLowerCase() === 'z' && !inField) { e.preventDefault(); if (e.shiftKey) { redo(); } else { undo(); } }
			if (e.key.toLowerCase() === 'y' && !inField) { e.preventDefault(); redo(); }
		});

		// Autosave drafts only — never silently change a live form.
		setInterval(function () {
			if (dirty && !saving && state.formId && state.status === 'draft') { save('draft'); }
		}, 60000);

		window.addEventListener('beforeunload', function (e) {
			if (dirty) { e.preventDefault(); e.returnValue = ''; }
		});
	});
})(jQuery);
