/**
 * Festival calendar: "All dates / Sankashti / Festivals" filter buttons.
 * Without JavaScript the buttons stay hidden and every date is shown.
 */
(function () {
	'use strict';

	document.querySelectorAll('[data-pdm-cal]').forEach(function (cal) {
		var bar = cal.querySelector('[data-pdm-cal-filter]');
		if (!bar) return;
		bar.hidden = false;

		bar.addEventListener('click', function (event) {
			var button = event.target.closest('button[data-filter]');
			if (!button) return;
			var filter = button.getAttribute('data-filter');

			bar.querySelectorAll('button[data-filter]').forEach(function (b) {
				b.setAttribute('aria-pressed', String(b === button));
			});
			cal.querySelectorAll('.pdm-fest[data-kind]').forEach(function (item) {
				item.hidden = filter !== 'all' && item.getAttribute('data-kind') !== filter;
			});
			cal.querySelectorAll('[data-pdm-cal-month]').forEach(function (month) {
				month.hidden = !month.querySelector('.pdm-fest[data-kind]:not([hidden])');
			});
		});
	});
})();
