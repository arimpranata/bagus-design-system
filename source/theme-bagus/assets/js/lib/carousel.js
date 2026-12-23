/**
 * Scroll-snap carousel controller.
 *
 * Native scrolling + CSS scroll snap do the swiping (touch, trackpad, keyboard);
 * this script only wires Previous/Next + marker buttons, keeps the active marker
 * in sync, announces the settled slide politely, hides controls when nothing
 * overflows, and runs an optional, interruptible autoplay.
 *
 * Navigation is finite on purpose: most carousels show several cards at once
 * (peek layouts), where wrap-around would jump the whole row.
 */

import { reducedMotion } from './motion.js';
import { attachPill } from './pill.js';

const behavior = () => (reducedMotion() ? 'instant' : 'smooth');

export function initCarousel(root) {
	const track = root.querySelector(':scope > .carousel__track');
	if (!track || root.dataset.ready) return;
	root.dataset.ready = '1';

	const slides = [...track.children];
	const prev = root.querySelector(':scope > .carousel__controls [data-direction="previous"]');
	const next = root.querySelector(':scope > .carousel__controls [data-direction="next"]');
	const markerNav = root.querySelector(':scope > .carousel__markers'); // own nav only: a villa card's photo slider sits inside the villa list
	const status = root.querySelector(':scope > [role="status"]');
	if (slides.length < 2) {
		root.classList.add('is-static');
		return;
	}

	track.style.position = 'relative'; // makes slide.offsetLeft relative to the track

	const markers = slides.map((slide, i) => {
		const b = document.createElement('button');
		b.type = 'button';
		b.setAttribute('aria-label', slide.dataset.markerName || `${i + 1}`);
		b.addEventListener('click', () => {
			stopAutoplay();
			go(i);
		});
		markerNav?.append(b);
		return b;
	});

	if (markerNav) attachPill(markerNav);

	// Browsers only fetch lazy pictures that are in view, so nothing extra loads up front. Once
	// the slider moves (or is about to), the next photo is fetched ahead.
	const warm = (i) => slides[i]?.querySelectorAll('img[loading="lazy"]').forEach((img) => { img.loading = 'eager'; });
	root.addEventListener('pointerenter', () => warm(current + 1), { once: true });

	let pending = null; // target index of a scripted scroll in flight
	let current = -1;
	let settled = 0;
	let userMoved = false;

	const maxScroll = () => track.scrollWidth - track.clientWidth;

	/** scrollLeft that brings slide i to its snap position. */
	function targetFor(i) {
		const s = slides[i];
		const align = getComputedStyle(s).scrollSnapAlign;
		let left;
		if (align.includes('center')) {
			left = s.offsetLeft - (track.clientWidth - s.offsetWidth) / 2;
		} else {
			left = s.offsetLeft - (parseFloat(getComputedStyle(track).scrollPaddingInlineStart) || 0);
		}
		return Math.max(0, Math.min(maxScroll(), left));
	}

	/** Last slide with its own scroll position: with several cards in view, the ones after it share the end. */
	function lastStop() {
		const max = maxScroll() - 2;
		const i = slides.findIndex((_, k) => targetFor(k) >= max);
		return i < 0 ? slides.length - 1 : i;
	}

	/** One dot per scroll stop, so every dot moves the list. */
	function syncStops() {
		if (!markerNav || maxScroll() < 4) return;
		const last = lastStop();
		const count = markerNav.querySelector('.mpill__count');
		markers.forEach((m, k) => {
			if (k > last) m.remove();
			else if (!m.isConnected) markerNav.insertBefore(m, count);
		});
		root.classList.toggle('has-peers', last < slides.length - 1);
		if (current > last) setMarker(last);
	}

	function nearest() {
		const x = track.scrollLeft;
		if (x >= maxScroll() - 2) return lastStop();
		let best = 0;
		let dist = Infinity;
		slides.forEach((_, i) => {
			const d = Math.abs(targetFor(i) - x);
			if (d < dist - 0.5) {
				dist = d;
				best = i;
			}
		});
		return best;
	}

	function setMarker(i) {
		if (i === current) return;
		current = i;
		markers.forEach((m, k) => m.setAttribute('aria-current', k === i ? 'true' : 'false'));
		if (i > 0) warm(i + 1);
	}

	function go(i) {
		i = Math.max(0, Math.min(lastStop(), i));
		pending = i;
		setMarker(i);
		track.scrollTo({ left: targetFor(i), behavior: behavior() });
	}

	function updateButtons() {
		const x = track.scrollLeft;
		const atStart = x <= 2;
		const atEnd = x >= maxScroll() - 2;
		// If a button is about to become disabled while focused, move focus to its twin.
		if (atStart && document.activeElement === prev) next?.focus();
		if (atEnd && document.activeElement === next) prev?.focus();
		if (prev) prev.disabled = atStart;
		if (next) next.disabled = atEnd;
		root.classList.toggle('at-start', atStart);
		root.classList.toggle('at-end', atEnd);
	}

	function onSettle() {
		pending = null;
		const i = nearest();
		setMarker(i);
		updateButtons();
		if (i !== settled && userMoved && status) {
			status.textContent = `${slides[i].getAttribute('aria-label')}`;
		}
		settled = i;
	}

	prev?.addEventListener('click', () => {
		stopAutoplay();
		userMoved = true;
		go((pending ?? nearest()) - 1);
	});
	next?.addEventListener('click', () => {
		stopAutoplay();
		userMoved = true;
		go((pending ?? nearest()) + 1);
	});

	let raf = 0;
	track.addEventListener(
		'scroll',
		() => {
			if (pending !== null) return; // avoid per-frame work during scripted smooth scrolls
			cancelAnimationFrame(raf);
			raf = requestAnimationFrame(() => setMarker(nearest()));
		},
		{ passive: true }
	);

	if ('onscrollend' in window) {
		track.addEventListener('scrollend', onSettle);
	} else {
		let t = 0;
		track.addEventListener('scroll', () => {
			clearTimeout(t);
			t = setTimeout(onSettle, 120);
		}, { passive: true });
	}

	['pointerdown', 'wheel', 'touchstart', 'keydown'].forEach((type) =>
		track.addEventListener(type, () => {
			userMoved = true;
			stopAutoplay();
		}, { passive: true })
	);

	// Hide controls when everything fits (e.g. 5 cards on a wide screen).
	const ro = new ResizeObserver(() => {
		root.classList.toggle('is-static', maxScroll() < 4);
		updateButtons();
		syncStops();
	});
	ro.observe(track);

	setMarker(0);
	updateButtons();

	/* ---------- Autoplay (optional, stops on any interaction) ---------- */
	const delay = parseInt(root.dataset.autoplay || '0', 10);
	let timer = 0;
	let visible = false;
	let hovered = false;
	let stopped = !delay || reducedMotion();

	function tick() {
		if (stopped || !visible || hovered || document.hidden) return;
		const i = nearest();
		go(i >= lastStop() ? 0 : i + 1);
	}
	function startAutoplay() {
		if (stopped || timer) return;
		timer = setInterval(tick, delay);
	}
	function stopAutoplay() {
		stopped = true;
		clearInterval(timer);
		timer = 0;
	}
	if (!stopped) {
		new IntersectionObserver(([e]) => {
			visible = e.isIntersecting;
			visible ? startAutoplay() : (clearInterval(timer), (timer = 0));
		}, { threshold: 0.4 }).observe(root);
		root.addEventListener('pointerenter', () => (hovered = true));
		root.addEventListener('pointerleave', () => (hovered = false));
		root.addEventListener('focusin', stopAutoplay);
	}
}

export function initCarousels(scope = document) {
	scope.querySelectorAll('.carousel').forEach(initCarousel);
}
