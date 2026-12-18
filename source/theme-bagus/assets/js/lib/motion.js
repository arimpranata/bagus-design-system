/**
 * Bagus Motion — tiny dependency-free animation layer.
 *
 *  data-reveal="up|left|right|scale|blur|mask|fade"   reveal once when in view
 *  data-reveal-stagger                                 children reveal in sequence
 *  data-split | data-split="chars"                     split heading into words/chars
 *  data-magnetic                                       subtle pointer attraction (fine pointers)
 *
 * CSS owns the visual states (main.css §20); this file only toggles classes,
 * so everything degrades to static content without JS or with reduced motion.
 */

export const reducedMotion = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Split text nodes into masked word (or char) spans; keeps an accessible copy. */
// Google Translate (GTranslate) translates text node by node: split headings would
// come out garbled, so never split on a translated page and undo splits once it is.
const gtCookie = () => { const m = document.cookie.match(/(?:^|;\s*)googtrans=\/([^/;]+)\/([^;]+)/); return !!m && m[1] !== m[2]; };
const isTranslated = () => /\btranslated-(ltr|rtl)\b/.test(document.documentElement.className) || gtCookie();
function unsplitAll() {
	document.querySelectorAll('[data-split-done]').forEach((el) => {
		el.textContent = el.dataset.splitText || el.textContent;
		delete el.dataset.splitDone;
		el.classList.add('is-in');
	});
}
let guard = false;
function watchTranslation() {
	if (guard) return;
	guard = true;
	new MutationObserver(() => { if (isTranslated()) unsplitAll(); }).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
}

export function split(el) {
	watchTranslation();
	if (isTranslated()) return;
	if (el.dataset.splitDone || el.children.length) return; // only plain-text headings
	const text = el.textContent.trim();
	if (!text) return;
	el.dataset.splitText = text;
	const chars = el.dataset.split === 'chars';
	const visual = document.createElement('span');
	visual.setAttribute('aria-hidden', 'true');
	let i = 0;
	text.split(/\s+/).forEach((word, wIndex, all) => {
		const parts = chars ? [...word] : [word];
		const w = document.createElement('span');
		w.className = 'w';
		parts.forEach((part) => {
			const inner = document.createElement('span');
			inner.className = 'wi';
			inner.style.setProperty('--wi', i++);
			inner.textContent = part;
			w.append(inner);
		});
		visual.append(w);
		if (wIndex < all.length - 1) visual.append(' ');
	});
	const sr = document.createElement('span');
	sr.className = 'sr-only';
	sr.textContent = text;
	el.replaceChildren(sr, visual);
	el.dataset.splitDone = '1';
}

/** Reveal-on-scroll with IntersectionObserver (one-shot). */
export function initReveal(root = document) {
	root.querySelectorAll('[data-reveal-stagger]').forEach((group) => {
		const base = parseFloat(getComputedStyle(group).getPropertyValue('--d')) || 0;
		group.querySelectorAll(':scope > [data-reveal], :scope > * > [data-reveal]').forEach((child, i) => {
			child.style.setProperty('--d', `${(base + i * 0.08).toFixed(2)}s`);
		});
	});

	const targets = root.querySelectorAll('[data-reveal], [data-split]');
	root.querySelectorAll('[data-split]').forEach(split);

	if (reducedMotion() || !('IntersectionObserver' in window)) {
		targets.forEach((el) => el.classList.add('is-in'));
		return;
	}
	// Homepage sections replay when they come back into view. Page content
	// (.entry-content) reveals once and then stays: lists and cards never fade
	// out again while someone is reading.
	const io = new IntersectionObserver(
		(entries) => {
			for (const entry of entries) {
				const el = entry.target;
				const h = entry.boundingClientRect.height;
				// Small blocks: 12 % in view. Tall blocks (long lists, stacked cards): a fifth of the screen.
				if (entry.isIntersecting && (entry.intersectionRatio >= 0.12 || entry.intersectionRect.height >= Math.min(window.innerHeight * 0.2, h * 0.5))) {
					el.classList.add('is-in');
					if (el.closest('.entry-content')) io.unobserve(el);
				} else if (!entry.isIntersecting && !el.closest('.entry-content')) {
					el.classList.remove('is-in');
				}
			}
		},
		{ threshold: [0, 0.02, 0.05, 0.08, 0.12, 0.2, 0.35, 0.5], rootMargin: '0px 0px -6% 0px' }
	);
	// Safety net: anything already on screen after load (restored scroll, anchors, tabs) is shown.
	const sweep = () => targets.forEach((el) => {
		if (el.classList.contains('is-in') || !el.offsetParent) return;
		const r = el.getBoundingClientRect();
		if (r.top < window.innerHeight * 0.94 && r.bottom > 0) el.classList.add('is-in');
	});
	window.addEventListener('load', () => setTimeout(sweep, 600), { once: true });
	document.addEventListener('click', (e) => { if (e.target.closest('[role="tab"], .tab-nav button, a[href^="#"]')) setTimeout(sweep, 450); });
	targets.forEach((el) => io.observe(el));
}

/** Magnetic hover for buttons on precise pointers. Uses `translate` so it never fights `transform`. */
export function initMagnetic(root = document) {
	if (reducedMotion() || !matchMedia('(hover: hover) and (pointer: fine)').matches) return;
	root.querySelectorAll('[data-magnetic]:not([data-bound])').forEach((el) => {
		el.dataset.bound = '1';
		let frame = 0;
		el.addEventListener('pointermove', (e) => {
			cancelAnimationFrame(frame);
			frame = requestAnimationFrame(() => {
				const r = el.getBoundingClientRect();
				const x = (e.clientX - r.left - r.width / 2) * 0.18;
				const y = (e.clientY - r.top - r.height / 2) * 0.28;
				el.style.translate = `${x.toFixed(1)}px ${y.toFixed(1)}px`;
			});
		});
		el.addEventListener('pointerleave', () => {
			cancelAnimationFrame(frame);
			el.style.translate = '';
		});
	});
}
