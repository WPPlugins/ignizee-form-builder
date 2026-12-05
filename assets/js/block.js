/* FormForge — Gutenberg block "wpfs/form" (no build step: plain wp.* globals). */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ToggleControl = wp.components.ToggleControl;
	var Placeholder = wp.components.Placeholder;
	var ServerSideRender = wp.serverSideRender;
	var data = window.WPFSBlock || { forms: [], newUrl: '' };

	var options = [{ value: 0, label: __('— Select a form —', 'ignizee-form-builder') }].concat(
		data.forms.map(function (f) {
			return { value: f.id, label: f.title + ' (#' + f.id + ')' + (f.status !== 'published' ? ' — ' + __('draft', 'ignizee-form-builder') : '') };
		})
	);

	var icon = el('svg', { viewBox: '0 0 24 24', width: 24, height: 24 },
		el('path', { d: 'M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.3 6.6 3.7L12 11.7 5.4 8 12 4.3ZM5 9.7l6 3.4v6.6l-6-3.4V9.7Zm8 10v-6.6l6-3.4v6.6l-6 3.4Z' }));

	wp.blocks.registerBlockType('wpfs/form', {
		apiVersion: 2,
		title: __('FormForge', 'ignizee-form-builder'),
		description: __('Embed a form built with FormForge.', 'ignizee-form-builder'),
		category: 'widgets',
		icon: icon,
		keywords: ['form', 'contact', 'survey', 'wpfs'],
		supports: { html: false, align: ['wide', 'full'] },
		attributes: {
			formId: { type: 'number', default: 0 },
			showTitle: { type: 'boolean', default: true }
		},
		edit: function (props) {
			var a = props.attributes;
			var blockProps = useBlockProps();
			var picker = el(SelectControl, {
				label: __('Form', 'ignizee-form-builder'),
				value: a.formId,
				options: options,
				onChange: function (v) { props.setAttributes({ formId: parseInt(v, 10) || 0 }); }
			});
			var inspector = el(InspectorControls, {},
				el(PanelBody, { title: __('Form settings', 'ignizee-form-builder'), initialOpen: true },
					picker,
					el(ToggleControl, {
						label: __('Show heading & description', 'ignizee-form-builder'),
						checked: a.showTitle,
						onChange: function (v) { props.setAttributes({ showTitle: v }); }
					})
				)
			);
			if (!a.formId) {
				return el('div', blockProps, inspector,
					el(Placeholder, { icon: icon, label: __('FormForge', 'ignizee-form-builder'), instructions: data.forms.length ? __('Choose the form to display.', 'ignizee-form-builder') : __('You have no forms yet.', 'ignizee-form-builder') },
						data.forms.length ? picker : el('a', { href: data.newUrl, target: '_blank', className: 'components-button is-primary' }, __('Create a form', 'ignizee-form-builder'))
					)
				);
			}
			return el('div', blockProps, inspector,
				el('div', { style: { pointerEvents: 'none' } },
					el(ServerSideRender, { block: 'wpfs/form', attributes: a })
				)
			);
		},
		save: function () { return null; }
	});
})(window.wp);
