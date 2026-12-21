/**
 * Live darshan: load the YouTube player only when the visitor taps "Watch".
 */
(function () {
	'use strict';

	document.addEventListener('click', function (event) {
		var button = event.target.closest('[data-pdm-video-load]');
		if (!button) return;

		var screen = button.closest('[data-pdm-video]');
		var frame = document.createElement('iframe');
		frame.src = screen.getAttribute('data-src');
		frame.title = screen.getAttribute('data-title') || 'Video';
		frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		frame.allowFullscreen = true;
		frame.referrerPolicy = 'strict-origin-when-cross-origin';
		screen.replaceChildren(frame);
		screen.classList.add('is-playing');
		screen.removeAttribute('style');
		frame.focus();
	});
})();
