/**
 * Donate form: keep the preset chips and the "other amount" box in step,
 * and show the chosen amount on the button. The form works without this.
 */
(function () {
	'use strict';

	function inr(n) {
		var s = String(Math.round(n));
		if (s.length > 3) {
			s = s.slice(0, -3).replace(/\B(?=(\d{2})+(?!\d))/g, ',') + ',' + s.slice(-3);
		}
		return '\u20B9' + s;
	}

	document.querySelectorAll('[data-pdm-donate]').forEach(function (form) {
		var other = form.querySelector('input[name="pdm_amount_other"]');
		var chips = form.querySelectorAll('input[name="pdm_amount_choice"]');
		var button = form.querySelector('[data-pdm-donate-button]');
		var baseLabel = button ? button.textContent.trim() : '';

		function amount() {
			var typed = parseInt(other && other.value, 10);
			if (typed > 0) return typed;
			var checked = form.querySelector('input[name="pdm_amount_choice"]:checked');
			return checked ? parseInt(checked.value, 10) : 0;
		}

		function refresh() {
			if (!button) return;
			var a = amount();
			button.textContent = a > 0 ? baseLabel + ' \u00B7 ' + inr(a) : baseLabel;
		}

		chips.forEach(function (chip) {
			chip.addEventListener('change', function () {
				if (other) other.value = '';
				refresh();
			});
		});

		if (other) {
			other.addEventListener('input', function () {
				if (other.value) chips.forEach(function (c) { c.checked = false; });
				refresh();
			});
		}

		refresh();
	});
})();
