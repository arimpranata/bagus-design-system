/* Bagus Booking Forms — step-by-step form, live summary, inline thank-you. No dependencies. */
(function () {
	'use strict';

	function fmtDate(v) {
		var d = new Date(v + 'T00:00:00');
		return isNaN(d) ? v : d.toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' });
	}

	/* Spam check: a signed one-time token, fetched at the first touch of the form (server: inc/guard.php). */
	function guard(form) {
		var token = null, at = 0;
		function get() {
			token = fetch(form.dataset.ajax, { method: 'POST', body: new URLSearchParams({ action: 'bagus_guard' }), credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (d) { at = Date.now(); return d.t || ''; })
				.catch(function () { token = null; return ''; });
			at = Date.now();
			return token;
		}
		var start = function () { if (!token) get(); };
		form.addEventListener('focusin', start);
		form.addEventListener('pointerdown', start, { passive: true });
		return {
			reset: function () { token = null; },
			/* Resolves once the token is in the form and old enough (2 seconds). */
			ready: function () {
				if (!token || Date.now() - at > 6e6) get();
				return token.then(function (t) {
					var input = form.querySelector('input[name="bagus_gt"]');
					if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = 'bagus_gt'; form.appendChild(input); }
					input.value = t;
					var wait = t ? at + 2200 - Date.now() : 0;
					return new Promise(function (ok) { setTimeout(ok, Math.max(0, wait)); });
				});
			}
		};
	}

	function init(root) {
		var form = root.querySelector('.bf-form');
		if (!form || root.dataset.bfReady) return;
		root.dataset.bfReady = '1';
		root.classList.add('bf--js');
		var steps = [].slice.call(form.querySelectorAll('.bf-step'));
		var progress = form.querySelector('.bf-progress');
		var chips = progress ? [].slice.call(progress.children) : [];
		var multi = steps.length > 2;
		var cur = 0, seen = 0;
		var check = window.fetch && form.dataset.ajax ? guard(form) : null;

		if (multi) {
			progress.hidden = false;
			form.querySelectorAll('.bf-nav').forEach(function (n) { n.hidden = false; });
			form.querySelectorAll('.bf-nav--send [data-bf-prev]').forEach(function (b) { b.hidden = false; });
		}

		/* "Other (please specify)" fields follow the select before them. */
		form.querySelectorAll('[data-bf-other]').forEach(function (box) {
			var prev = box.previousElementSibling;
			while (prev && !prev.querySelector('select')) prev = prev.previousElementSibling;
			var sel = prev && prev.querySelector('select');
			if (!sel) return;
			var input = box.querySelector('input, textarea');
			var sync = function () {
				var on = /^other/i.test(sel.value);
				box.hidden = !on;
				input.disabled = !on;
				input.required = on;
			};
			sel.addEventListener('change', sync);
			sync();
		});

		/* Rooms left: fetched fresh (the page itself may come from a cache). */
		var stockInputs = [].slice.call(form.querySelectorAll('input[data-bf-stock]')).filter(function (i) { return i.dataset.bfStock; });
		if (stockInputs.length && window.fetch && form.dataset.ajax) {
			fetch(form.dataset.ajax + (form.dataset.ajax.indexOf('?') < 0 ? '?' : '&') + 'action=bagus_form_stock&t=' + Date.now(), { credentials: 'same-origin' })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					var stock = res && res.stock ? res.stock : {};
					stockInputs.forEach(function (input) {
						var key = input.dataset.bfStock;
						if (!(key in stock)) return;
						var left = Math.max(0, parseInt(stock[key], 10) || 0);
						var field = input.closest('.bf-field');
						var badge = field.querySelector('[data-bf-left]');
						if (!badge) {
							badge = document.createElement('span');
							badge.className = 'bf-left';
							badge.setAttribute('data-bf-left', '');
							var lab = field.querySelector('label');
							lab.after(badge);
						}
						badge.textContent = left < 1 ? 'Fully booked' : left + ' left';
						badge.classList.toggle('is-out', left < 1);
						input.max = left;
						input.disabled = left < 1;
						if ((parseInt(input.value, 10) || 0) > left) input.value = Math.max(parseInt(input.min, 10) || 0, left);
					});
				})
				.catch(function () {});
		}

		/* Number steppers. */
		form.addEventListener('click', function (e) {
			var b = e.target.closest('[data-bf-inc], [data-bf-dec]');
			if (!b) return;
			var input = b.parentNode.querySelector('input');
			var v = (parseInt(input.value, 10) || 0) + (b.hasAttribute('data-bf-inc') ? 1 : -1);
			input.value = Math.max(parseInt(input.min, 10) || 0, Math.min(parseInt(input.max, 10) || 999, v));
			input.dispatchEvent(new Event('change', { bubbles: true }));
		});

		/* End date can't be before start date. */
		var starts = form.querySelectorAll('[data-bf-date="start"] input');
		var ends = form.querySelectorAll('[data-bf-date="end"] input');
		if (starts.length && ends.length) {
			var s = starts[0], en = ends[0];
			s.addEventListener('change', function () {
				en.min = s.value || en.min;
				if (en.value && s.value && en.value < s.value) en.value = '';
				if (!en.value && s.value && /check-?out|end/i.test(en.closest('.bf-field').textContent)) {
					var d = new Date(s.value + 'T00:00:00'); d.setDate(d.getDate() + 1);
					en.min = d.toISOString().slice(0, 10);
				}
			});
		}

		/* Health / diet consent only when such a field is filled. */
		var health = form.querySelector('[data-bf-health]');
		var sens = [].slice.call(form.querySelectorAll('[data-bf-sensitive] input, [data-bf-sensitive] textarea'));
		var syncHealth = function () {
			if (!health) return;
			var on = sens.some(function (i) { return i.value.trim() !== ''; });
			health.hidden = !on;
			health.querySelector('input').required = on;
		};
		sens.forEach(function (i) { i.addEventListener('input', syncHealth); });
		syncHealth();

		function valid(step) {
			var els = [].slice.call(step.querySelectorAll('input, select, textarea')).filter(function (el) { return !el.disabled && el.type !== 'hidden'; });
			for (var i = 0; i < els.length; i++) {
				if (!els[i].checkValidity()) { els[i].reportValidity(); return false; }
			}
			return true;
		}

		function summary() {
			var dl = form.querySelector('[data-bf-summary]');
			if (!dl) return;
			dl.innerHTML = '';
			var add = function (k, v, head) {
				var dt = document.createElement(head ? 'div' : 'dt');
				dt.className = head ? 'bf-summary__head' : '';
				dt.textContent = k;
				dl.appendChild(dt);
				if (head) return;
				var dd = document.createElement('dd'); dd.textContent = v; dl.appendChild(dd);
			};
			steps.slice(0, -1).forEach(function (st, si) {
				var title = st.querySelector('.bf-step__title');
				var rows = [];
				st.querySelectorAll('.bf-field').forEach(function (f) {
					if (f.hidden) return;
					var lab = f.querySelector('label, legend');
					var label = lab ? (lab.getAttribute('data-full') || lab.textContent) : '';
					label = label.replace(/\*\s*$/, '').trim();
					var v = '';
					var inputs = f.querySelectorAll('input:checked');
					if (inputs.length) v = [].map.call(inputs, function (i) { return i.value; }).join(', ');
					else {
						var el = f.querySelector('select, textarea, input:not([type=radio]):not([type=checkbox])');
						if (el) v = el.type === 'date' && el.value ? fmtDate(el.value) : el.value;
						if (el && el.type === 'number' && v === '0') v = '';
					}
					if (v) rows.push([label, v]);
				});
				if (rows.length) {
					add(title ? title.textContent : 'Step ' + (si + 1), '', true);
					rows.forEach(function (r) { add(r[0], r[1]); });
				}
			});
			if (starts.length && ends.length && starts[0].value && ends[0].value) {
				var n = Math.round((new Date(ends[0].value) - new Date(starts[0].value)) / 864e5);
				if (n > 0) add(document.documentElement.lang.indexOf('id') === 0 ? 'Lama menginap' : 'Length of stay', n + (n === 1 ? ' night' : ' nights'));
			}
			dl.hidden = !dl.children.length;
		}

		function go(i, focus) {
			cur = Math.max(0, Math.min(steps.length - 1, i));
			seen = Math.max(seen, cur);
			if (!multi) return;
			steps.forEach(function (st, k) { st.hidden = k !== cur; });
			chips.forEach(function (c, k) {
				c.classList.toggle('is-current', k === cur);
				c.classList.toggle('is-done', k < cur || k <= seen && k !== cur);
				if (k === cur) c.setAttribute('aria-current', 'step'); else c.removeAttribute('aria-current');
			});
			if (cur === steps.length - 1) summary();
			if (focus) {
				var top = root.getBoundingClientRect().top + window.scrollY - 110;
				if (Math.abs(window.scrollY - top) > 40) window.scrollTo({ top: top, behavior: 'smooth' });
				var first = steps[cur].querySelector('input:not([type=hidden]):not([disabled]), select, textarea');
				if (first) setTimeout(function () { first.focus({ preventScroll: true }); }, 350);
			}
		}

		form.addEventListener('click', function (e) {
			if (e.target.closest('[data-bf-next]')) { if (valid(steps[cur])) go(cur + 1, true); }
			else if (e.target.closest('[data-bf-prev]')) go(cur - 1, true);
		});
		chips.forEach(function (c, k) {
			c.addEventListener('click', function () {
				if (k <= seen) {
					for (var j = 0; j < k; j++) if (!valid(steps[j])) { go(j, true); return; }
					go(k, true);
				}
			});
		});
		go(0, false);
		if (!multi) summary();

		form.addEventListener('submit', function (e) {
			for (var j = 0; j < steps.length; j++) {
				if (!valid(steps[j])) { e.preventDefault(); go(j, true); return; }
			}
			if (!window.fetch || !form.dataset.ajax) return;
			e.preventDefault();
			var msg = form.querySelector('.bf-msg');
			var btn = form.querySelector('.bf-submit');
			msg.textContent = '';
			form.classList.add('is-busy');
			btn.disabled = true;
			var send = function () {
				return check.ready()
					.then(function () { return fetch(form.dataset.ajax, { method: 'POST', body: new FormData(form), credentials: 'same-origin' }); })
					.then(function (r) { return r.json(); });
			};
			send()
				.then(function (res) { /* token too old or already used: once more with a new one */
					if (!res.retry) return res;
					check.reset();
					return send();
				})
				.then(function (res) {
					if (!res.ok) throw new Error(res.message || 'Error');
					var done = root.querySelector('.bf-done');
					if (res.ref) done.querySelector('[data-bf-ref]').textContent = res.ref; else done.querySelector('.bf-done__ref').hidden = true;
					if (res.message) done.querySelector('[data-bf-done-text]').textContent = res.message;
					form.hidden = true;
					done.hidden = false;
					var top = root.getBoundingClientRect().top + window.scrollY - 120;
					window.scrollTo({ top: top, behavior: 'smooth' });
					done.focus({ preventScroll: true });
				})
				.catch(function (err) { msg.textContent = err.message || 'Sorry, something went wrong. Please try again.'; })
				.then(function () { form.classList.remove('is-busy'); btn.disabled = false; });
		});
	}

	/* The heading(s) right above a form: title centred, a long "please fill in…" heading shown as body text. */
	function intro(root) {
		var el = root;
		while (el.parentElement && el.parentElement.children.length === 1 && !el.parentElement.matches('.entry-content, .tab-panel')) el = el.parentElement;
		var prev = el.previousElementSibling, found = [];
		while (prev && found.length < 3 && prev.matches('h1, h2, h3, h4, h5, h6, p') && prev.textContent.trim().length < 300) { found.unshift(prev); prev = prev.previousElementSibling; }
		// The first short line without a full stop is the title ("FORM REQUEST …"); the rest is intro text.
		var titled = false;
		found.forEach(function (h) {
			var t = h.textContent.trim();
			var isTitle = !titled && t.length <= 90 && !/[.!?:]\s*$/.test(t) && (h.tagName !== 'P' || /^form\b|request/i.test(t));
			if (isTitle) titled = true;
			h.classList.add(isTitle ? 'bf-intro-title' : 'bf-intro-text');
		});
	}

	function boot() { document.querySelectorAll('[data-bf]').forEach(function (r) { intro(r); init(r); }); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();

	/* English ⇄ Bahasa Indonesia notice switch when the Bagus theme (which has its own) isn't active. */
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-bf-switch] [data-pdp-switch]');
		if (!b) return;
		var box = b.closest('.pdp-notice'), l = box.getAttribute('data-pdp-lang') === 'en' ? 'id' : 'en';
		box.setAttribute('data-pdp-lang', l);
		box.querySelectorAll('[lang="en"], [lang="id"]').forEach(function (el) { if (el === b || b.contains(el)) return; el.hidden = el.getAttribute('lang') !== l; });
		var f = box.querySelector('[name="pdp_lang"]'); if (f) f.value = l;
	});
})();
