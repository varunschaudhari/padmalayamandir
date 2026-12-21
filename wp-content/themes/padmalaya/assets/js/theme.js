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

/**
 * Home page mantra button: tap to play softly on a loop (fades in), tap
 * again to stop (fades out). iPhones ignore volume changes, so there it
 * simply starts and stops.
 */
(function () {
	'use strict';

	var root = document.querySelector('.pdm-mantra');
	if (!root) return;

	var button = root.querySelector('.pdm-mantra__btn');
	var audio = root.querySelector('audio');
	var VOLUME = 0.45;
	var timer = null;

	function fade(to, ms, done) {
		clearInterval(timer);
		var from = audio.volume;
		var start = Date.now();
		timer = setInterval(function () {
			var k = Math.min(1, (Date.now() - start) / ms);
			audio.volume = from + (to - from) * k;
			if (k === 1) {
				clearInterval(timer);
				if (done) done();
			}
		}, 40);
	}

	function show(on) {
		var label = button.getAttribute(on ? 'data-pause' : 'data-play');
		root.classList.toggle('is-playing', on);
		button.setAttribute('aria-pressed', on ? 'true' : 'false');
		button.setAttribute('aria-label', label);
		button.title = label;
	}

	button.addEventListener('click', function () {
		if (button.getAttribute('aria-pressed') === 'true') {
			show(false);
			fade(0, 700, function () { audio.pause(); });
			return;
		}
		show(true);
		if (audio.paused) {
			audio.volume = 0;
			root.classList.add('is-loading');
			var playing = audio.play();
			if (playing && playing.catch) {
				playing.catch(function () { show(false); });
			}
		}
		fade(VOLUME, 1800);
	});

	audio.addEventListener('playing', function () { root.classList.remove('is-loading'); });
	audio.addEventListener('error', function () {
		root.classList.remove('is-loading');
		show(false);
	});
})();
