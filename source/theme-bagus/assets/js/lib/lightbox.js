/**
 * Swipe lightbox: any carousel with [data-lightbox] opens its images in a
 * full-screen <dialog> with a scroll-snap track (swipe, arrows, keyboard).
 */

import { reducedMotion } from './motion.js';
import { waitFor } from './loader.js';

export function initLightbox() {
	const dialog = document.getElementById('lightbox');
	if (!dialog) return;
	const track = dialog.querySelector('.lightbox__track');
	const count = dialog.querySelector('.lightbox__count');
	let items = [];

	const index = () => Math.round(track.scrollLeft / track.clientWidth);
	const show = (i, smooth = true) =>
		track.scrollTo({ left: i * track.clientWidth, behavior: smooth && !reducedMotion() ? 'smooth' : 'instant' });
	const updateCount = () => {
		count.textContent = `${index() + 1} / ${items.length}`;
	};

	function open(group, start) {
		items = [...group.querySelectorAll('[data-lightbox-item]')];
		track.replaceChildren(
			...items.map((a, i) => {
				const fig = document.createElement('figure');
				fig.className = 'lightbox__item';
				const img = document.createElement('img');
				img.src = a.href;
				img.alt = a.querySelector('img')?.alt || '';
				img.decoding = 'async';
				if (Math.abs(i - start) > 1) img.loading = 'lazy';
				fig.append(img);
				waitFor(img, fig);
				return fig;
			})
		);
		dialog.showModal();
		show(start, false);
		updateCount();
		track.focus({ preventScroll: true });
	}

	document.addEventListener('click', (e) => {
		const a = e.target.closest('[data-lightbox] [data-lightbox-item]');
		if (!a || e.metaKey || e.ctrlKey) return;
		e.preventDefault();
		const group = a.closest('[data-lightbox]');
		open(group, [...group.querySelectorAll('[data-lightbox-item]')].indexOf(a));
	});

	dialog.querySelectorAll('[data-dir]').forEach((b) =>
		b.addEventListener('click', () => show(Math.max(0, Math.min(items.length - 1, index() + Number(b.dataset.dir)))))
	);
	dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
	dialog.addEventListener('keydown', (e) => {
		if (e.key === 'ArrowRight') show(Math.min(items.length - 1, index() + 1));
		if (e.key === 'ArrowLeft') show(Math.max(0, index() - 1));
	});
	let t = 0;
	track.addEventListener('scroll', () => {
		cancelAnimationFrame(t);
		t = requestAnimationFrame(updateCount);
	}, { passive: true });
	// Tap on the dark area (not the image) closes.
	dialog.addEventListener('click', (e) => {
		if (e.target.classList.contains('lightbox__item')) dialog.close();
	});
	dialog.addEventListener('close', () => track.replaceChildren());
}
