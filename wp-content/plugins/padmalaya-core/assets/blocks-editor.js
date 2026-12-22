/**
 * Editor side of the Padmalaya dynamic blocks: a live server-rendered preview,
 * plus count/type controls for the festivals block. No build step needed.
 */
(function (wp) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var ServerSideRender = wp.serverSideRender;

	function preview(name) {
		return function (props) {
			return el('div', useBlockProps(), el(ServerSideRender, { block: name, attributes: props.attributes }));
		};
	}

	['padmalaya/status', 'padmalaya/today', 'padmalaya/timings', 'padmalaya/donate-form', 'padmalaya/pooja-list', 'padmalaya/prasad-form', 'padmalaya/volunteer-form', 'padmalaya/language-switch', 'padmalaya/live-darshan'].forEach(function (name) {
		wp.blocks.registerBlockType(name, { edit: preview(name), save: function () { return null; } });
	});

	wp.blocks.registerBlockType('padmalaya/festivals', {
		edit: function (props) {
			var a = props.attributes;
			return el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Festivals', 'padmalaya-core') },
						el(RangeControl, {
							label: __('How many to show', 'padmalaya-core'),
							min: 1,
							max: 24,
							value: a.count,
							onChange: function (v) { props.setAttributes({ count: v }); }
						}),
						el(SelectControl, {
							label: __('Show', 'padmalaya-core'),
							value: a.kind,
							options: [
								{ label: __('Everything', 'padmalaya-core'), value: '' },
								{ label: __('Sankashti only', 'padmalaya-core'), value: 'sankashti' },
								{ label: __('Festivals only', 'padmalaya-core'), value: 'festival' }
							],
							onChange: function (v) { props.setAttributes({ kind: v }); }
						}),
						el(SelectControl, {
							label: __('Layout', 'padmalaya-core'),
							value: a.layout,
							options: [
								{ label: __('List', 'padmalaya-core'), value: 'list' },
								{ label: __('Calendar by month', 'padmalaya-core'), value: 'calendar' }
							],
							onChange: function (v) { props.setAttributes({ layout: v }); }
						})
					)
				),
				el(ServerSideRender, { block: 'padmalaya/festivals', attributes: a })
			);
		},
		save: function () { return null; }
	});
})(window.wp);
