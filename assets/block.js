/* Falco Opening Hours block: location, style and title in the side panel; the engine draws the hours in the editor too. */
(function (wp) {
	'use strict';
	if (!wp || !wp.blocks || !wp.element) { return; }
	var el = wp.element.createElement, SSR = wp.serverSideRender, be = wp.blockEditor || {}, C = wp.components || {};
	var cfg = window.falcoohBlock || { title: 'Opening hours', locations: [], styles: [] };
	wp.blocks.registerBlockType('falco-opening-hours/hours', {
		apiVersion: 2,
		title: cfg.title,
		icon: 'clock',
		category: 'widgets',
		keywords: ['falco', 'hours', 'open', 'orari'],
		attributes: { location: { type: 'string', default: '' }, style: { type: 'string', default: '' }, title: { type: 'string', default: '' } },
		supports: { html: false },
		edit: function (props) {
			var a = props.attributes, bp = be.useBlockProps ? be.useBlockProps() : {};
			var panel = be.InspectorControls && C.PanelBody ? el(be.InspectorControls, null, el(C.PanelBody, { title: cfg.title },
				cfg.locations.length > 1 && C.SelectControl ? el(C.SelectControl, { label: cfg.location, value: a.location, options: cfg.locations, onChange: function (v) { props.setAttributes({ location: v }); } }) : null,
				C.SelectControl ? el(C.SelectControl, { label: cfg.style, value: a.style, options: cfg.styles, onChange: function (v) { props.setAttributes({ style: v }); } }) : null,
				C.TextControl ? el(C.TextControl, { label: cfg.heading, value: a.title, onChange: function (v) { props.setAttributes({ title: v }); } }) : null
			)) : null;
			return el('div', bp, panel, SSR ? el(SSR, { block: 'falco-opening-hours/hours', attributes: a }) : cfg.title);
		},
		save: function () { return null; }
	});
	if (window.MutationObserver) {
		new MutationObserver(function () {
			if (window.FalcoHours && document.querySelector('[data-falco-hours]:not([data-fhr-done])')) { window.FalcoHours.init(); }
		}).observe(document.documentElement, { childList: true, subtree: true });
	}
}(window.wp));
