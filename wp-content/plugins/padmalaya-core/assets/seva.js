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

/**
 * Prasad form: − / + buttons, the running total (with postage), and items
 * made fresh switched off when "Send by post" is chosen. The form works
 * without this; the server checks everything again.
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

	document.querySelectorAll('[data-pdm-prasad]').forEach(function (form) {
		var fee = parseFloat(form.getAttribute('data-fee')) || 0;
		var items = form.querySelectorAll('.pdm-prasad__item');
		var totalEl = form.querySelector('[data-pdm-total]');
		var freshNote = form.querySelector('[data-pdm-fresh-note]');
		var label = form.querySelector('.pdm-submit');
		var baseLabel = label ? label.textContent.trim() : '';

		function fulfil() {
			var checked = form.querySelector('input[name="pdm_fulfil"]:checked');
			return checked ? checked.value : 'pickup';
		}

		function refresh() {
			var byPost = fulfil() === 'post';
			var sum = 0;
			var count = 0;
			var cleared = false;
			items.forEach(function (li) {
				var input = li.querySelector('.pdm-qty__input');
				if (!input) return;
				var fresh = li.getAttribute('data-postable') !== '1';
				var off = input.hasAttribute('data-unavailable') || (byPost && fresh);
				if (off && parseInt(input.value, 10) > 0) {
					input.value = 0;
					cleared = cleared || (byPost && fresh);
				}
				input.disabled = off;
				li.classList.toggle('is-off', off);
				li.querySelectorAll('.pdm-qty__btn').forEach(function (b) { b.disabled = off; });
				var n = Math.max(0, parseInt(input.value, 10) || 0);
				li.classList.toggle('is-chosen', n > 0);
				sum += n * (parseFloat(li.getAttribute('data-price')) || 0);
				count += n;
			});
			form.querySelectorAll('[data-pdm-when]').forEach(function (el) {
				el.hidden = el.getAttribute('data-pdm-when') !== fulfil();
			});
			var date = form.querySelector('input[name="pdm_pickup"]');
			if (date) date.required = !byPost;
			if (freshNote && cleared) freshNote.hidden = false;
			if (freshNote && !byPost) freshNote.hidden = true;
			var total = count > 0 ? sum + (byPost ? fee : 0) : 0;
			if (totalEl) {
				totalEl.hidden = count === 0;
				totalEl.textContent = count > 0 ? (byPost && fee ? inr(sum) + ' + ' + inr(fee) + ' = ' : '') + inr(total) : '';
			}
			if (label) label.textContent = total > 0 ? baseLabel + ' \u00B7 ' + inr(total) : baseLabel;
		}

		items.forEach(function (li) {
			var input = li.querySelector('.pdm-qty__input');
			if (!input) return;
			if (input.disabled) input.setAttribute('data-unavailable', '');
			li.querySelectorAll('.pdm-qty__btn').forEach(function (btn) {
				btn.hidden = false;
				btn.addEventListener('click', function () {
					var max = parseInt(input.max, 10) || 20;
					var n = (parseInt(input.value, 10) || 0) + parseInt(btn.getAttribute('data-step'), 10);
					input.value = Math.min(max, Math.max(0, n));
					refresh();
				});
			});
			input.addEventListener('input', refresh);
		});
		form.querySelectorAll('input[name="pdm_fulfil"]').forEach(function (r) {
			r.addEventListener('change', refresh);
		});
		refresh();
	});
})();
