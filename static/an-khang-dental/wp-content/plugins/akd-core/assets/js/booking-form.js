/* Booking form: live "Starting from $X", Sending… state, focus on the result. The server decides. */
(function () {
	'use strict';
	var form = document.getElementById('akd-booking-form');
	if (!form) {
		return;
	}
	var sel = form.querySelector('select[name="service"]');
	var out = document.getElementById('akd-book-estimate');
	var btn = form.querySelector('button[type="submit"]');
	var label = btn && btn.querySelector('.akd-btn__label');
	var idle = label ? label.textContent : '';
	var fmt = window.Intl ? new Intl.NumberFormat('en-US') : null;

	function update() {
		if (!sel || !out) {
			return;
		}
		var opt = sel.options[sel.selectedIndex];
		var price = opt ? parseInt(opt.getAttribute('data-price'), 10) : NaN;
		var text = isNaN(price) ? out.getAttribute('data-empty') : out.getAttribute('data-template').replace('%s', '$' + (fmt ? fmt.format(price) : price));
		if (out.textContent !== text) {
			out.textContent = text;
		}
	}

	function reset() {
		if (btn && label) {
			btn.removeAttribute('aria-disabled');
			btn.classList.remove('is-sending');
			label.textContent = idle;
			var sp = btn.querySelector('.akd-spinner');
			if (sp) {
				sp.parentNode.removeChild(sp);
			}
		}
	}

	if (sel) {
		sel.addEventListener('change', update);
	}

	form.addEventListener('submit', function (e) {
		if (!btn || !label) {
			return;
		}
		if (btn.getAttribute('aria-disabled') === 'true') {
			e.preventDefault();
			return;
		}
		btn.setAttribute('aria-disabled', 'true');
		btn.classList.add('is-sending');
		var sp = document.createElement('span');
		sp.className = 'akd-spinner';
		sp.setAttribute('aria-hidden', 'true');
		btn.insertBefore(sp, label);
		label.textContent = btn.getAttribute('data-sending');
	});

	window.addEventListener('pageshow', function (e) {
		if (e.persisted) {
			reset();
		}
	});

	var st = document.getElementById('akd-book-status');
	if (st && st.textContent.replace(/\s/g, '') && /[?&]akd_form=booking/.test(location.search)) {
		st.focus();
	}
}());
