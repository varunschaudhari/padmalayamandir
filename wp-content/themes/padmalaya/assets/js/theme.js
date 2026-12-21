/**
 * Padmalaya theme behaviour.
 *
 * Map facade: Google Maps is only loaded when the visitor asks for it,
 * which saves ~1 MB on mobile data and avoids loading Google on every visit.
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-pdm-map] .pdm-map-facade__btn');
		if (!button) return;

		var box = button.closest('[data-pdm-map]');
		var frame = document.createElement('iframe');
		frame.src = box.getAttribute('data-src');
		frame.title = box.getAttribute('data-title') || 'Map';
		frame.referrerPolicy = 'no-referrer-when-downgrade';
		frame.allowFullscreen = true;
		frame.setAttribute('tabindex', '0');
		box.replaceChildren(frame);
		box.classList.add('is-loaded');
		frame.focus();
	});
})();
