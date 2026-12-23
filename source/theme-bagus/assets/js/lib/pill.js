/**
 * Slide dots: a dark translucent capsule with the dots and a "3 / 9" counter.
 * The active dot is a pill that stretches toward the next slide, then settles there.
 * Works on any nav whose buttons get aria-current="true" for the active slide.
 */
export function attachPill(nav) {
	if (!nav || nav.dataset.pill) return;
	nav.dataset.pill = '1';
	nav.classList.add('mpill');
	const blob = document.createElement('span');
	blob.className = 'mpill__blob';
	blob.setAttribute('aria-hidden', 'true');
	nav.prepend(blob);
	const count = document.createElement('span');
	count.className = 'mpill__count';
	count.setAttribute('aria-hidden', 'true');
	const text = document.createTextNode(''); // its data changes, not the child list, so the observer below stays quiet
	count.append(text);
	nav.append(count);
	// A mouse/touch press must not focus the dot: focusing would scroll the outer
	// carousel (villa list) to bring the card into view. Keyboard focus still works.
	nav.addEventListener('pointerdown', (e) => { if (e.target.closest('button')) e.preventDefault(); });
	let last = -1;
	let t = 0;
	const dots = () => [...nav.querySelectorAll('button')];
	const box = (b) => ({ x: b.offsetLeft + b.offsetWidth / 2, w: b.offsetWidth });
	const place = (left, width) => { blob.style.transform = `translateX(${left}px)`; blob.style.width = `${width}px`; };
	const size = () => parseFloat(getComputedStyle(nav).getPropertyValue('--mpill-w')) || 22;
	const dot = () => parseFloat(getComputedStyle(nav).getPropertyValue('--mpill-dot')) || 7;
	const MAX = 9; // longer sliders show a window of 9 dots that follows the active one
	const windowed = (list, i) => {
		if (list.length <= MAX) return;
		const start = Math.max(0, Math.min(list.length - MAX, i - Math.floor(MAX / 2)));
		list.forEach((b, k) => {
			const on = k >= start && k < start + MAX;
			b.hidden = !on;
			b.classList.toggle('is-edge', on && ((k === start && start > 0) || (k === start + MAX - 1 && start + MAX < list.length)));
		});
	};
	const update = (instant) => {
		const list = dots();
		const i = list.findIndex((b) => b.getAttribute('aria-current') === 'true');
		if (i < 0) return;
		text.data = `${i + 1} / ${list.length}`;
		const shifted = list.length > MAX && (list[i].hidden || list[i].classList.contains('is-edge'));
		windowed(list, i);
		if (shifted) instant = true; // the window moved: jump, don't stretch across it
		if (!list[i].offsetWidth) return;
		const to = box(list[i]);
		const W = size();
		clearTimeout(t);
		if (last < 0 || instant || last === i || !list[last]) {
			blob.classList.toggle('is-instant', !!instant || last < 0);
			place(to.x - W / 2, W);
		} else {
			// Stretch over both dots, then contract onto the new one.
			const from = box(list[last]);
			const a = Math.min(from.x, to.x) - dot() / 2;
			const b = Math.max(from.x, to.x) + dot() / 2;
			blob.classList.remove('is-instant');
			place(a, b - a);
			t = setTimeout(() => place(to.x - W / 2, W), 190);
		}
		last = i;
	};
	new MutationObserver((m) => { if (m.some((r) => r.attributeName === 'aria-current' || r.type === 'childList')) update(false); }).observe(nav, { subtree: true, attributes: true, attributeFilter: ['aria-current'], childList: true });
	if ('ResizeObserver' in window) new ResizeObserver(() => update(true)).observe(nav);
	requestAnimationFrame(() => update(true));
}
