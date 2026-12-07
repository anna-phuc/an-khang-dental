/* Time trap with a page cache (QC-LK-005): the forms print an empty `akd_ts` field, because a value printed in
   the HTML would be frozen in the cached copy. After the page has loaded, fetch a stamp signed now from
   admin-ajax (never cached). A form sent before the stamp arrived waits for it (max 3 s); the server then
   silently drops anything sent less than 3 s after the stamp (bots get the normal thank-you). Without
   JavaScript the field stays empty: the form is still accepted (honeypot, no-link rule and rate limit apply)
   and the inquiry is flagged `akd_no_js`. */
(function () {
	'use strict';
	// form.action would return the hidden <input name="action">, so the URL is read with getAttribute().
	var fields = document.querySelectorAll('form input[name="akd_ts"]');
	if (!fields.length || !window.fetch || !window.Promise) {
		return;
	}
	var url = String(fields[0].form.getAttribute('action') || '').replace(/admin-post\.php.*$/, 'admin-ajax.php?action=akd_core_stamp');
	var job = null;

	function refresh() {
		if (!job) {
			job = fetch(url, { credentials: 'same-origin', cache: 'no-store' })
				.then(function (r) {
					return r.ok ? r.json() : null;
				})
				.then(function (d) {
					if (d && d.ts) {
						fields.forEach(function (f) {
							f.value = d.ts;
						});
					}
				})
				.catch(function () {});
		}
		return job;
	}

	if (document.readyState === 'complete') {
		refresh();
	} else {
		window.addEventListener('load', refresh);
	}

	// Capture phase: runs before the form's own handlers (e.g. the booking "Sending…" state).
	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form.querySelector || !form.querySelector('input[name="akd_ts"]') || form.getAttribute('data-akd-stamped')) {
			return;
		}
		e.preventDefault();
		e.stopPropagation();
		var submitter = e.submitter;
		Promise.race([refresh(), new Promise(function (r) { setTimeout(r, 3000); })]).then(function () {
			// New task: a form cannot be submitted again while its first submit event is still being dispatched.
			setTimeout(function () {
				form.setAttribute('data-akd-stamped', '1');
				if (form.requestSubmit) {
					form.requestSubmit(submitter || undefined);
				} else {
					form.submit();
				}
			}, 0);
		});
	}, true);
}());
