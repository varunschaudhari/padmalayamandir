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
 * Home page mantra: starts by itself when the page opens and fades in. If
 * the browser blocks sound until the visitor interacts, it starts on their
 * first tap, click or key press anywhere. The ॐ button stops and restarts
 * it; turning it off is remembered on this device. iPhones ignore volume
 * changes, so there it simply starts and stops.
 */
(function () {
	'use strict';

	var root = document.querySelector('.pdm-mantra');
	if (!root) return;

	var button = root.querySelector('.pdm-mantra__btn');
	var audio = root.querySelector('audio');
	var VOLUME = 0.45;
	var KEY = 'pdm-mantra';
	var timer = null;
	// Events browsers accept as permission to play sound (a tap, a click, a key).
	var GESTURES = ['click', 'touchend', 'keydown'];

	function remember(value) {
		try {
			if (value) localStorage.setItem(KEY, value);
			else localStorage.removeItem(KEY);
		} catch (e) { /* private mode: nothing to remember */ }
	}

	function turnedOff() {
		try { return localStorage.getItem(KEY) === 'off'; } catch (e) { return false; }
	}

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
		root.classList.remove('is-waiting');
		button.setAttribute('aria-pressed', on ? 'true' : 'false');
		button.setAttribute('aria-label', label);
		button.title = label;
	}

	function disarm() {
		GESTURES.forEach(function (type) { document.removeEventListener(type, onGesture, true); });
	}

	function arm() {
		root.classList.add('is-waiting');
		GESTURES.forEach(function (type) { document.addEventListener(type, onGesture, true); });
	}

	// First interaction anywhere starts the mantra (the button handles its own clicks).
	function onGesture(event) {
		if (button.contains(event.target)) return;
		disarm();
		play(true);
	}

	// waitIfBlocked: if the browser refuses sound, try again on the next interaction.
	function play(waitIfBlocked) {
		show(true);
		if (audio.paused) {
			audio.volume = 0;
			var playing = audio.play();
			if (playing && playing.catch) {
				playing.catch(function () {
					show(false);
					if (waitIfBlocked && !audio.error) arm();
				});
			}
		}
		fade(VOLUME, 2000);
	}

	function stop() {
		show(false);
		fade(0, 700, function () { audio.pause(); });
	}

	button.addEventListener('click', function () {
		disarm();
		if (button.getAttribute('aria-pressed') === 'true') {
			stop();
			remember('off');
		} else {
			remember(null);
			play(false);
		}
	});

	audio.addEventListener('error', function () {
		disarm();
		show(false);
		root.classList.remove('is-waiting');
	});

	if (!turnedOff()) play(true);
})();
