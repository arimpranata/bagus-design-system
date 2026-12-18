/**
 * Swipeable overlays built on native <dialog>:
 *  - Drawer (side sheet, swipe right to close)
 *  - Sheet  (bottom sheet on phones — swipe down to close; centred modal ≥768px)
 *
 * The swipe is real scrolling between two scroll-snap stops (closed / open),
 * so momentum, velocity and interruption are handled natively. An
 * IntersectionObserver on the panel is the single source of truth for the
 * open/closed state, whatever moved it (finger, button, Escape, backdrop tap).
 */

import { reducedMotion } from './motion.js';

const desktop = matchMedia('(min-width: 768px)');

function swipeDialog(dialog, { axis, panelSel, onOpen, onClose, modalOnDesktop = false, modalAlways = false }) {
	const scroller = dialog.firstElementChild;
	const panel = dialog.querySelector(panelSel);
	const horizontal = axis === 'x';
	let isOpen = false;

	const asModal = () => modalAlways || (modalOnDesktop && desktop.matches);
	const scrollToEdge = (open) => {
		const opts = { behavior: reducedMotion() ? 'instant' : 'smooth' };
		opts[horizontal ? 'left' : 'top'] = open ? (horizontal ? scroller.scrollWidth : scroller.scrollHeight) : 0;
		scroller.scrollTo(opts);
	};

	function open(trigger) {
		if (dialog.open) return;
		dialog._trigger = trigger || document.activeElement;
		dialog.classList.remove('is-closing');
		dialog.showModal();
		if (asModal()) {
			isOpen = true;
			onOpen?.();
			return;
		}
		scroller[horizontal ? 'scrollLeft' : 'scrollTop'] = 0; // start at the closed stop
		requestAnimationFrame(() => scrollToEdge(true));
	}

	function finishClose() {
		isOpen = false;
		dialog.classList.remove('is-closing');
		if (dialog.open) dialog.close();
		onClose?.();
	}

	function close() {
		if (!dialog.open) return;
		if (asModal() || !isOpen) {
			if (asModal() && !reducedMotion()) {
				dialog.classList.add('is-closing');
				panel.addEventListener('animationend', finishClose, { once: true });
				setTimeout(finishClose, 400); // safety
			} else {
				finishClose();
			}
			return;
		}
		scrollToEdge(false); // the observer closes the dialog once the panel has left
	}

	// Late-loading content (e.g. a flyer image) can grow the panel after it
	// opened; keep it pinned to the open stop so its bottom margin stays visible.
	new ResizeObserver(() => {
		if (dialog.open && !asModal() && !dialog.classList.contains('is-closing') && scroller[horizontal ? 'scrollLeft' : 'scrollTop'] > 0) {
			scroller[horizontal ? 'scrollLeft' : 'scrollTop'] = horizontal ? scroller.scrollWidth : scroller.scrollHeight;
		}
	}).observe(panel);
	// If an opening scroll comes to rest just short of the open stop, finish it.
	scroller.addEventListener('scrollend', () => {
		if (!dialog.open || asModal() || horizontal || dialog.classList.contains('is-closing')) return;
		const max = scroller.scrollHeight - scroller.clientHeight;
		if (scroller.scrollTop < max && max - scroller.scrollTop < 80) scroller.scrollTop = max;
	});

	const visible = horizontal ? 1 / window.innerWidth : 1 / window.innerHeight;
	new IntersectionObserver(
		(entries) => {
			if (asModal()) return;
			const e = entries.at(-1);
			if (e.intersectionRatio >= 0.98 && dialog.open && !isOpen) {
				isOpen = true;
				onOpen?.();
			} else if (e.intersectionRatio < visible && isOpen) {
				finishClose();
			}
		},
		{ root: dialog, threshold: [visible, 0.98] }
	).observe(panel);

	// Light dismiss: tap outside the panel.
	dialog.addEventListener('click', (e) => {
		if (!panel.contains(e.target)) close();
	});
	// Escape → animate out instead of the instant close.
	dialog.addEventListener('cancel', (e) => {
		if (e.cancelable) {
			e.preventDefault();
			close();
		}
	});
	dialog.querySelectorAll('[data-close]').forEach((b) => b.addEventListener('click', close));

	return { open, close, get isOpen() { return isOpen; } };
}

export function initDrawer() {
	const dialog = document.getElementById('drawer');
	if (!dialog) return null;
	const triggers = document.querySelectorAll('#drawer-open, [data-open-drawer]');
	const api = swipeDialog(dialog, {
		axis: 'x',
		panelSel: '.drawer__sheet',
		onOpen: () => triggers.forEach((t) => t.setAttribute('aria-expanded', 'true')),
		onClose: () => triggers.forEach((t) => t.setAttribute('aria-expanded', 'false')),
	});
	triggers.forEach((t) => t.addEventListener('click', () => api.open(t)));
	document.getElementById('drawer-close')?.addEventListener('click', api.close);
	// Same-page anchor links close the drawer.
	dialog.querySelectorAll('a[href*="#"]').forEach((a) =>
		a.addEventListener('click', () => {
			if (a.pathname === location.pathname) api.close();
		})
	);
	return api;
}

const sheets = new Map();

export function initSheets() {
	document.querySelectorAll('dialog.sheet').forEach((dialog) => {
		sheets.set(dialog.id, swipeDialog(dialog, { axis: 'y', panelSel: '.sheet__panel', modalOnDesktop: true, modalAlways: dialog.classList.contains('sheet--welcome') /* the promo pops up as a centred card on phones too */ }));
	});
	document.addEventListener('click', (e) => {
		const trigger = e.target.closest('[data-open]');
		if (!trigger) return;
		const api = sheets.get(trigger.dataset.open);
		if (api) {
			e.preventDefault();
			api.open(trigger);
		}
	});
	return sheets;
}

export const openSheet = (id) => sheets.get(id)?.open();
