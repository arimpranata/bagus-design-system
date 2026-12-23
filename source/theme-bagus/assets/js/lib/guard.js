/**
 * Spam check for forms (server side: inc/guard.php). The first touch of a form
 * fetches a signed one-time token; it is sent along with the form. The server
 * wants a token to be at least two seconds old, so a very quick visitor waits
 * out the rest here instead of seeing an error.
 */
const MIN_AGE = 2200;
const MAX_AGE = 100 * 60 * 1000;
const tokens = new WeakMap(); // form => { at, promise }

function request(form, ajax) {
	const entry = { at: Infinity };
	entry.promise = fetch(ajax, { method: 'POST', body: new URLSearchParams({ action: 'bagus_guard' }), credentials: 'same-origin' })
		.then((r) => r.json())
		.then((d) => {
			entry.at = Date.now();
			return d.t || '';
		})
		.catch(() => {
			tokens.delete(form); // try again on the next touch
			return '';
		});
	tokens.set(form, entry);
	return entry;
}

/** Fetch the token as soon as someone starts using the form. */
export function guard(form, ajax) {
	const start = () => { if (!tokens.has(form)) request(form, ajax); };
	form.addEventListener('focusin', start);
	form.addEventListener('pointerdown', start, { passive: true });
}

/** Put a usable token in the form. */
export async function guardReady(form, ajax) {
	let entry = tokens.get(form);
	if (!entry || Date.now() - entry.at > MAX_AGE) entry = request(form, ajax);
	const token = await entry.promise;
	const wait = entry.at + MIN_AGE - Date.now();
	if (token && wait > 0) await new Promise((r) => setTimeout(r, wait));
	let input = form.querySelector('input[name="bagus_gt"]');
	if (!input) {
		input = document.createElement('input');
		input.type = 'hidden';
		input.name = 'bagus_gt';
		form.append(input);
	}
	input.value = token;
}

/** The token is used up (or refused): the next message needs a new one. */
export const guardReset = (form) => tokens.delete(form);

/** WordPress comment form: a normal page load, held until the token is in. */
export function initCommentGuard() {
	const form = document.querySelector('#commentform');
	const ajax = form?.querySelector('[data-guard-ajax]')?.dataset.guardAjax;
	if (!ajax || !window.fetch) return;
	guard(form, ajax);
	form.addEventListener('submit', async (e) => {
		e.preventDefault();
		await guardReady(form, ajax);
		HTMLFormElement.prototype.submit.call(form); // the button is named "submit" and hides form.submit()
	});
}
