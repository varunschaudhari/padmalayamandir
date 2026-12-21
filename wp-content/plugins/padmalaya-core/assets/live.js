/**
 * Keeps the darshan status, next aarti and festival countdowns correct in the
 * visitor's browser, in India Standard Time, even when the HTML came from a
 * page cache. The server renders every state as text; this only picks which
 * one to show (and updates the day count), so translations stay intact.
 */
(function () {
	'use strict';

	var IST_OFFSET_MINUTES = 330;

	// A Date whose local fields (getHours etc.) read as the current IST wall time.
	function istNow() {
		var d = new Date();
		return new Date(d.getTime() + (d.getTimezoneOffset() + IST_OFFSET_MINUTES) * 60000);
	}

	function minutes(hm) {
		var p = String(hm).split(':');
		return parseInt(p[0], 10) * 60 + parseInt(p[1], 10);
	}

	function showOnly(root, attr, value) {
		root.querySelectorAll('[' + attr + ']').forEach(function (el) {
			el.hidden = el.getAttribute(attr) !== value;
		});
	}

	// Replace the first run of digits in el's text, keeping the translated words around it.
	function setNumber(el, n) {
		var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
		var node;
		while ((node = walker.nextNode())) {
			if (/\d+/.test(node.nodeValue)) {
				node.nodeValue = node.nodeValue.replace(/\d+/, String(n));
				return;
			}
		}
	}

	function update() {
		var now = istNow();
		var nowMin = now.getHours() * 60 + now.getMinutes();
		var today = Date.UTC(now.getFullYear(), now.getMonth(), now.getDate());

		document.querySelectorAll('[data-pdm-hours]').forEach(function (el) {
			var open = minutes(el.getAttribute('data-open'));
			var close = minutes(el.getAttribute('data-close'));
			var state = nowMin < open ? 'before' : nowMin < close ? 'open' : 'after';
			el.setAttribute('data-state', state);
			showOnly(el, 'data-pdm-state', state);
		});

		document.querySelectorAll('[data-pdm-aartis]').forEach(function (el) {
			var items = Array.prototype.slice.call(el.querySelectorAll('[data-time]'));
			if (!items.length) return;
			var next = null;
			items.forEach(function (it) {
				if (!next && minutes(it.getAttribute('data-time')) >= nowMin) next = it;
			});
			var tomorrow = !next;
			next = next || items[0];
			items.forEach(function (it) { it.hidden = it !== next; });
			var note = el.querySelector('[data-pdm-aarti-tomorrow]');
			if (note) note.hidden = !tomorrow;
		});

		document.querySelectorAll('[data-pdm-countdown]').forEach(function (el) {
			var p = (el.getAttribute('data-date') || '').split('-');
			if (p.length !== 3) return;
			var days = Math.round((Date.UTC(+p[0], +p[1] - 1, +p[2]) - today) / 86400000);
			if (days < 0) return; // Stale cached page; leave the server's text alone.
			var when = days === 0 ? 'today' : days === 1 ? 'tomorrow' : 'days';
			showOnly(el, 'data-pdm-when', when);
			if (when === 'days') {
				var span = el.querySelector('[data-pdm-when="days"]');
				if (span) setNumber(span, days);
			}
		});
	}

	update();
	setInterval(update, 60000);
})();
