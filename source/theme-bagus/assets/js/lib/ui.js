/**
 * Page-level behaviours: header/app-bar scroll states, menus, Ken Burns
 * slideshows, scroll-spy chips, read-more, booking & lead forms, welcome sheet.
 */

import { guard, guardReady, guardReset } from './guard.js';
import { reducedMotion } from './motion.js';
import { attachPill } from './pill.js';
import { hydrate, isReady } from './loader.js';
import { openSheet } from './overlays.js';

/* ---------- Header + app bar: scrolled / hide-on-scroll-down ---------- */
export function initScrollState() {
	const header = document.querySelector('[data-header]');
	const appbar = document.querySelector('[data-appbar]');
	let lastY = scrollY;
	let ticking = false;

	const update = () => {
		const y = scrollY;
		const down = y > lastY + 6;
		const up = y < lastY - 6;
		header?.toggleAttribute('data-scrolled', y > 40);
		if (down && y > 420) {
			header?.setAttribute('data-hidden', '');
			appbar?.setAttribute('data-hidden', '');
		} else if (up || y < 200) {
			header?.removeAttribute('data-hidden');
			appbar?.removeAttribute('data-hidden');
		}
		if (down || up) lastY = y;
		ticking = false;
	};
	addEventListener('scroll', () => {
		if (!ticking) {
			ticking = true;
			requestAnimationFrame(update);
		}
	}, { passive: true });
	// Never keep the header hidden while something inside it has focus.
	header?.addEventListener('focusin', () => header.removeAttribute('data-hidden'));
	update();
}

/* ---------- Menus (desktop dropdowns + drawer accordions) ---------- */
export function initMenus() {
	document.querySelectorAll('.menu__toggle').forEach((btn) => {
		btn.addEventListener('click', (e) => {
			e.stopPropagation();
			const li = btn.closest('.menu__item');
			const open = btn.getAttribute('aria-expanded') !== 'true';
			const menu = btn.closest('.menu');
			if (menu.classList.contains('menu--desktop')) {
				menu.querySelectorAll('.menu__item.is-open').forEach((o) => {
					if (o !== li) {
						o.classList.remove('is-open');
						o.querySelectorAll('.menu__toggle').forEach((t) => t.setAttribute('aria-expanded', 'false'));
					}
				});
			}
			li.classList.toggle('is-open', open);
			li.querySelectorAll('.menu__toggle').forEach((t) => t.setAttribute('aria-expanded', String(open)));
		});
	});
	const closeDesktop = () =>
		document.querySelectorAll('.menu--desktop .is-open').forEach((li) => {
			li.classList.remove('is-open');
			li.querySelectorAll('.menu__toggle').forEach((t) => t.setAttribute('aria-expanded', 'false'));
		});
	document.addEventListener('click', (e) => {
		if (!e.target.closest('.menu--desktop')) closeDesktop();
	});
	document.addEventListener('keydown', (e) => {
		if (e.key === 'Escape') closeDesktop();
	});
}

/* ---------- Ken Burns slideshows ---------- */
export function initSlideshows() {
	document.querySelectorAll('[data-slideshow]:not([data-bound])').forEach((show) => {
		show.dataset.bound = '1';
		const imgs = [...show.querySelectorAll('.kenburns__img')];
		// Keep heads in frame: when a wide band shows only a thin strip of a photo,
		// take that strip from the upper part (people's faces sit there), not the middle.
		const focus = (img) => {
			const w = img.naturalWidth, h = img.naturalHeight, cw = show.clientWidth, ch = show.clientHeight;
			if (!w || !h || !cw || !ch) return;
			const shown = (ch / cw) / (h / w); // share of the photo's height that is visible
			img.style.objectPosition = shown >= 0.9 ? '50% 50%' : shown >= 0.6 ? '50% 32%' : shown >= 0.42 ? '50% 22%' : '50% 14%';
		};
		imgs.forEach((img) => { if (img.complete) focus(img); img.addEventListener('load', () => focus(img)); });
		if ('ResizeObserver' in window) new ResizeObserver(() => imgs.forEach(focus)).observe(show);
		const toggle = show.parentElement.querySelector('[data-slideshow-toggle]');
		if (imgs.length < 2 || reducedMotion()) {
			toggle?.remove();
			return;
		}
		const delay = parseInt(show.dataset.slideshow, 10) || 4000;
		let i = 0;
		let timer = 0;
		let paused = false;
		let visible = false;
		// Morphing-pill dots, centred under the picture; a dot jumps to its photo.
		const nav = document.createElement('nav');
		nav.className = 'slide-dots';
		nav.setAttribute('aria-label', 'Choose a photo');
		const dots = imgs.map((img, k) => {
			const b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('aria-label', `Photo ${k + 1} of ${imgs.length}`);
			b.setAttribute('aria-current', k === 0 ? 'true' : 'false');
			b.addEventListener('click', () => { goTo(k); run(); });
			nav.append(b);
			return b;
		});
		show.append(nav);
		attachPill(nav);
		const goTo = (k) => {
			i = k;
			const img = imgs[k];
			hydrate(img);
			// The photo on screen stays until the next one is in (spinner meanwhile), so no black frame.
			const swap = () => {
				if (i !== k) return;
				show.classList.remove('is-buffering');
				imgs.forEach((el) => el.classList.toggle('is-active', el === img));
				hydrate(imgs[(k + 1) % imgs.length]); // warm the next frame
			};
			if (isReady(img)) swap();
			else {
				show.classList.add('is-buffering');
				img.addEventListener('load', swap, { once: true });
				img.addEventListener('error', swap, { once: true });
			}
			dots.forEach((d, n) => d.setAttribute('aria-current', n === i ? 'true' : 'false'));
		};
		const step = () => { if (!show.classList.contains('is-buffering')) goTo((i + 1) % imgs.length); };
		setTimeout(() => hydrate(imgs[1]), 2500);
		const run = () => {
			clearInterval(timer);
			timer = !paused && visible && !document.hidden ? setInterval(step, delay) : 0;
		};
		new IntersectionObserver(([e]) => {
			visible = e.isIntersecting;
			run();
		}).observe(show);
		document.addEventListener('visibilitychange', run);
		toggle?.addEventListener('click', () => {
			paused = !paused;
			show.classList.toggle('is-paused', paused);
			toggle.setAttribute('aria-pressed', String(paused));
			toggle.setAttribute('aria-label', paused ? toggle.dataset.playLabel || 'Play slideshow' : toggle.dataset.pauseLabel || 'Pause slideshow');
			toggle.innerHTML = paused
				? '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M7 5l12 7-12 7z"/></svg>'
				: '<svg class="icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M9 5v14M15 5v14"/></svg>';
			run();
		});
	});
}

/* ---------- Scroll-spy chip rail (villas) ---------- */
export function initScrollSpy() {
	document.querySelectorAll('[data-scrollspy]:not([data-bound])').forEach((rail) => {
		rail.dataset.bound = '1';
		const links = [...rail.querySelectorAll('a[href^="#"]')];
		const map = new Map(links.map((a) => [document.getElementById(a.hash.slice(1)), a]).filter(([t]) => t));
		const io = new IntersectionObserver((entries) => {
			entries.forEach((e) => {
				if (!e.isIntersecting) return;
				const a = map.get(e.target);
				links.forEach((l) => {
					l.classList.toggle('is-active', l === a);
					l.toggleAttribute('aria-current', l === a);
				});
				// Keep the active chip visible inside the rail only (never scroll the page).
				rail.scrollTo({ left: a.offsetLeft - rail.clientWidth / 2 + a.offsetWidth / 2, behavior: reducedMotion() ? 'instant' : 'smooth' });
			});
		}, { rootMargin: '-45% 0px -50% 0px' });
		map.forEach((_, target) => io.observe(target));
	});
}

/* ---------- Read more (long copy on phones) ---------- */
export function initReadMore() {
	// Same on every screen size: long story text shows a few lines + Read more.
	document.querySelectorAll('[data-readmore]:not([data-bound])').forEach((box, n) => {
		box.dataset.bound = '1';
		if (box.scrollHeight < 420) return;
		box.id ||= `readmore-${n}`;
		box.classList.add('is-collapsible', 'is-collapsed');
		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'btn btn--link readmore__btn';
		btn.setAttribute('aria-expanded', 'false');
		btn.setAttribute('aria-controls', box.id);
		const more = document.documentElement.lang?.startsWith('id') ? 'Baca selengkapnya' : 'Read more';
		const less = document.documentElement.lang?.startsWith('id') ? 'Tutup' : 'Read less';
		btn.innerHTML = `<span>${more}</span>`;
		box.after(btn);
		btn.addEventListener('click', () => {
			const collapsed = box.classList.toggle('is-collapsed');
			btn.setAttribute('aria-expanded', String(!collapsed));
			btn.firstElementChild.textContent = collapsed ? more : less;
			if (collapsed) box.scrollIntoView({ block: 'nearest' });
		});
	});
}

/* ---------- Booking form: keep check-out after check-in ---------- */
export function initBookingForms() {
	const plusDay = (iso) => {
		const d = new Date(`${iso}T12:00:00`);
		d.setDate(d.getDate() + 1);
		return d.toISOString().slice(0, 10);
	};
	document.querySelectorAll('[data-booking-form]:not([data-bound])').forEach((form) => {
		form.dataset.bound = '1';
		const cin = form.querySelector('[name="checkin"]');
		const cout = form.querySelector('[name="checkout"]');
		cin?.addEventListener('change', () => {
			if (!cin.value) return;
			const min = plusDay(cin.value);
			cout.min = min;
			if (!cout.value || cout.value < min) cout.value = min;
		});
	});
}

/* ---------- Lead forms (fetch enhancement) ---------- */
export function initLeadForms() {
	document.querySelectorAll('[data-lead-form]:not([data-bound])').forEach((form) => {
		form.dataset.bound = '1';
		if (form.dataset.ajax && window.fetch) guard(form, form.dataset.ajax);
		form.addEventListener('submit', async (e) => {
			if (!form.dataset.ajax || !window.fetch) return;
			e.preventDefault();
			if (form.classList.contains('is-busy')) return;
			const msg = form.querySelector('.lead-form__msg');
			form.classList.add('is-busy');
			try {
				const send = async () => {
					await guardReady(form, form.dataset.ajax);
					return (await fetch(form.dataset.ajax, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })).json();
				};
				let data = await send();
				if (data.retry) { // token too old or already used: once more with a new one
					guardReset(form);
					data = await send();
				}
				if (data.ok) guardReset(form);
				msg.textContent = data.message || '';
				if (data.ok) {
					form.reset();
					const list = form.querySelector('.lead-form__files');
					if (list) list.hidden = false;
				}
			} catch {
				form.submit(); // network/JSON failure → classic POST
			} finally {
				form.classList.remove('is-busy');
			}
		});
	});
}

/* ---------- Welcome / promo sheet: once per session, after real engagement ---------- */
export function initWelcome() {
	const dialog = document.querySelector('[data-welcome]');
	if (!dialog) return;
	// Promo pictures: a loader until each one is in, and they start loading as soon
	// as the page itself is done, so the popup opens with its pictures ready.
	const promoImgs = [...dialog.querySelectorAll('.promo img')];
	promoImgs.forEach((img) => {
		const done = () => img.closest('.promo')?.classList.remove('is-loading');
		if (img.complete && img.naturalWidth) done();
		else {
			img.addEventListener('load', done, { once: true });
			img.addEventListener('error', done, { once: true });
		}
	});
	const preload = () => promoImgs.forEach((img) => { img.loading = 'eager'; });
	if (document.readyState === 'complete') setTimeout(preload, 800);
	else addEventListener('load', () => setTimeout(preload, 800), { once: true });
	const KEY = 'bagus-welcome-seen';
	try {
		if (sessionStorage.getItem(KEY)) return;
	} catch {
		/* storage blocked: still show at most once per page view */
	}
	let shown = false;
	const show = () => {
		if (shown || document.querySelector('dialog[open]')) return;
		shown = true;
		try {
			sessionStorage.setItem(KEY, '1');
		} catch {}
		openSheet(dialog.id);
		removeEventListener('scroll', onScroll);
	};
	// Triggered after 30% scroll depth or desktop exit-intent — never on load,
	// so it does not count as an intrusive interstitial for Google.
	const onScroll = () => {
		const depth = scrollY / (document.documentElement.scrollHeight - innerHeight);
		if (depth > 0.3) show();
	};
	if (dialog.dataset.trigger === 'delay') {
		setTimeout(show, 2500);
		return;
	}
	addEventListener('scroll', onScroll, { passive: true });
	if (matchMedia('(hover: hover)').matches) {
		document.addEventListener('mouseout', (e) => {
			if (!e.relatedTarget && e.clientY < 8) show();
		});
	}
}

/* ---------- Block-editor galleries: swipe + lightbox ---------- */
export function initContentGalleries() {
	document.querySelectorAll('.entry-content .wp-block-gallery:not([data-lightbox])').forEach((gallery) => {
		gallery.setAttribute('data-lightbox', '');
		gallery.querySelectorAll('img').forEach((img) => {
			if (img.closest('a')) {
				img.closest('a').setAttribute('data-lightbox-item', '');
				return;
			}
			const a = document.createElement('a');
			a.href = img.currentSrc || img.src;
			a.setAttribute('data-lightbox-item', '');
			a.setAttribute('aria-label', img.alt || 'View larger image');
			img.replaceWith(a);
			a.append(img);
		});
	});
}

/* ---------- Swipe galleries (photo + text rows …): morphing-pill dots when the photos overflow ---------- */
export function initSwipeDots() {
	document.querySelectorAll('.entry-content .wp-block-gallery.is-style-swipe:not([data-dots])').forEach((g) => {
		const items = [...g.children].filter((c) => c.querySelector('img'));
		if (items.length < 2) return;
		g.dataset.dots = '1';
		const wrap = document.createElement('div');
		wrap.className = 'swipe-wrap';
		g.before(wrap);
		wrap.append(g);
		const nav = document.createElement('nav');
		nav.className = 'slide-dots';
		nav.setAttribute('aria-label', 'Choose a photo');
		const left = (el) => el.offsetLeft - (parseFloat(getComputedStyle(g).paddingLeft) || 0);
		const dots = items.map((it, k) => {
			const b = document.createElement('button');
			b.type = 'button';
			b.setAttribute('aria-label', `Photo ${k + 1} of ${items.length}`);
			b.setAttribute('aria-current', k === 0 ? 'true' : 'false');
			b.addEventListener('click', () => g.scrollTo({ left: left(it), behavior: reducedMotion() ? 'auto' : 'smooth' }));
			nav.append(b);
			return b;
		});
		wrap.append(nav);
		attachPill(nav);
		const sync = () => {
			const max = g.scrollWidth - g.clientWidth;
			let i = 0;
			if (g.scrollLeft >= max - 2) i = items.length - 1;
			else {
				let best = Infinity;
				items.forEach((it, k) => { const d = Math.abs(left(it) - g.scrollLeft); if (d < best) { best = d; i = k; } });
			}
			dots.forEach((d, k) => d.setAttribute('aria-current', k === i ? 'true' : 'false'));
		};
		let raf = 0;
		g.addEventListener('scroll', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(sync); }, { passive: true });
		// No dots when every photo already fits (wide screens with a 4-up gallery).
		const fit = () => { nav.hidden = g.scrollWidth <= g.clientWidth + 4; };
		if ('ResizeObserver' in window) new ResizeObserver(fit).observe(g);
		fit();
	});
}

/* ---------- Event posters: drop an old button row that repeats the poster's own Read more ---------- */
export function initEventActions() {
	document.querySelectorAll('.entry-content .has-event-actions').forEach((fig) => {
		const own = [...fig.querySelectorAll('.event-actions a')].map((a) => a.href.replace(/#.*$/, ''));
		let next = (fig.closest('.wp-block-gallery') || fig).nextElementSibling;
		if (next && next.matches('.wp-block-buttons') && [...next.querySelectorAll('a')].every((a) => own.includes(a.href.replace(/#.*$/, '')))) next.remove();
	});
}

/* ---------- Long lists (Awards, offers, posts …): show a first batch, load more on scroll ---------- */
export function initLoadMore() {
	const lists = document.querySelectorAll('.site-main :is(.entry-content .bagus-list:not(.is-style-swipe), .bagus-list.is-grid, .card-grid):not([data-more])');
	lists.forEach((list) => {
		const items = [...list.children].filter((el) => !el.matches('script, style'));
		const step = list.matches('.bagus-list--rows') ? 5 : 9;
		if (items.length <= step + 2) return;
		list.dataset.more = '1';
		let shown = step;
		items.forEach((el, i) => { if (i >= shown) el.hidden = true; });
		const bar = document.createElement('div');
		bar.className = 'load-more';
		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'btn btn--outline load-more__btn';
		const label = () => `Load more (${items.length - shown})`;
		btn.innerHTML = `<span>${label()}</span>`;
		const status = document.createElement('p');
		status.className = 'sr-only';
		status.setAttribute('aria-live', 'polite');
		bar.append(btn, status);
		list.after(bar);
		const more = () => {
			const next = items.slice(shown, shown + step);
			next.forEach((el) => { el.hidden = false; el.classList.add('is-loaded'); });
			shown += next.length;
			status.textContent = `${shown} of ${items.length} shown`;
			if (shown >= items.length) { io?.disconnect(); bar.remove(); return; }
			btn.querySelector('span').textContent = label();
			// Still near the end (tall screen)? The observer won't fire again: check once more.
			requestAnimationFrame(() => { if (io && bar.isConnected && bar.getBoundingClientRect().top < innerHeight + 300) more(); });
		};
		btn.addEventListener('click', more);
		// Automatic: the next batch appears as the reader nears the end of the list.
		const io = 'IntersectionObserver' in window ? new IntersectionObserver((e) => { if (e[0].isIntersecting) more(); }, { rootMargin: '0px 0px 300px 0px' }) : null;
		io?.observe(bar);
	});
}

/* ---------- Hero background video (YouTube or MP4), loaded after the page ---------- */
export function initHeroVideo() {
	const box = document.querySelector('[data-hero-video]:not([data-bound])');
	if (!box) return;
	box.dataset.bound = '1';
	const saveData = navigator.connection && navigator.connection.saveData;
	if (reducedMotion() || saveData) return; // the hero image stays
	const [type, ...rest] = box.dataset.heroVideo.split(':');
	const src = rest.join(':');
	const start = () => {
		let el;
		if (type === 'youtube') {
			el = document.createElement('iframe');
			el.src = `https://www.youtube-nocookie.com/embed/${src}?autoplay=1&mute=1&loop=1&playlist=${src}&controls=0&playsinline=1&rel=0&modestbranding=1&iv_load_policy=3&disablekb=1&enablejsapi=1&fs=0&origin=${encodeURIComponent(location.origin)}`;
			el.allow = 'autoplay; encrypted-media; picture-in-picture';
			el.title = 'Background video';
			el.tabIndex = -1;
			// Only reveal the video once YouTube reports it is actually playing;
			// an error (embedding disabled, region block…) removes it and the photo stays.
			const onMessage = (e) => {
				if (e.source !== el.contentWindow || typeof e.data !== 'string') return;
				let msg;
				try { msg = JSON.parse(e.data); } catch { return; }
				if (msg.info && typeof msg.info === 'object') {
					if (typeof msg.info.muted === 'boolean') el.ytMuted = msg.info.muted;
					if (typeof msg.info.currentTime === 'number') el.ytTime = msg.info.currentTime;
				}
				const state = msg.event === 'onStateChange' ? msg.info : msg.info && msg.info.playerState;
				if (typeof state === 'number') {
					el.ytState = state;
					if (state === 1 && el.ytWantSound) box.closest('.hero')?.classList.remove('needs-tap');
				}
				if (state === 1) box.classList.add('is-playing');
				if (msg.event === 'onReady' || state === 1 || state === 2 || state === 5) player(el, 'youtube', state === 1);
				if (msg.event === 'onError') { el.remove(); removeEventListener('message', onMessage); }
			};
			addEventListener('message', onMessage);
			el.addEventListener('load', () => {
				const ping = () => el.contentWindow && el.contentWindow.postMessage(JSON.stringify({ event: 'listening', id: 'bagus-hero', channel: 'widget' }), '*');
				ping();
				let n = 0;
				const t = setInterval(() => { if (box.classList.contains('is-playing') || ++n > 10) clearInterval(t); else ping(); }, 800);
			});
		} else {
			el = document.createElement('video');
			Object.assign(el, { src, muted: true, loop: true, playsInline: true, autoplay: true, preload: 'auto' });
			el.setAttribute('muted', '');
			el.addEventListener('playing', () => { box.classList.add('is-playing'); player(el, 'file', true); });
			el.addEventListener('pause', () => player(el, 'file', false));
		}
		box.append(el);
	};
	const go = () => ('requestIdleCallback' in window ? requestIdleCallback(start, { timeout: 2500 }) : setTimeout(start, 1200));
	document.readyState === 'complete' ? go() : addEventListener('load', go, { once: true });
}

/* ---------- Expanding panels (Experiences) ---------- */
export function initExpandPanels() {
	document.querySelectorAll('.xp-group:not([data-xp])').forEach((group) => {
		group.dataset.xp = '1';
		const items = [...group.querySelectorAll('[data-expand-item]')];
		const activate = (item) => items.forEach((i) => i.classList.toggle('is-active', i === item));
		items.forEach((item) => {
			item.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') activate(item); });
			item.addEventListener('focusin', () => activate(item));
			item.addEventListener('click', (e) => {
				// On wide screens the first tap on a closed panel opens it instead of following the link.
				if (!item.classList.contains('is-active') && matchMedia('(min-width: 1024px)').matches) {
					e.preventDefault();
					activate(item);
				}
			});
		});
	});
}

/**
 * Hero video controls (play/pause, sound) for the YouTube or MP4 background.
 * Shown once the video really plays; YouTube is driven through its iframe postMessage API.
 */
let playerBound = false;
function player(el, type, playing) {
	const bar = document.querySelector('[data-hero-player]');
	if (!bar) return;
	const btn = (n) => bar.querySelector(`[data-player="${n}"]`);
	const yt = (func, args = []) => el.contentWindow && el.contentWindow.postMessage(JSON.stringify({ event: 'command', func, args }), '*');
	bar.hidden = false;
	bar.dataset.playing = playing ? '1' : '0';
	const p = btn('play');
	p.setAttribute('aria-label', playing ? p.dataset.labelPause : p.dataset.labelPlay);
	if (playerBound) return;
	playerBound = true;
	p.addEventListener('click', () => {
		const on = bar.dataset.playing === '1';
		if (type === 'youtube') yt(on ? 'pauseVideo' : 'playVideo'); else on ? el.pause() : el.play();
		bar.dataset.playing = on ? '0' : '1';
		p.setAttribute('aria-label', on ? p.dataset.labelPlay : p.dataset.labelPause);
	});
	const snd = btn('sound');
	snd.addEventListener('click', () => {
		const muted = bar.dataset.sound !== '1';
		if (type === 'youtube') {
			if (muted) {
				el.ytWantSound = true;
				yt('unMute'); yt('setVolume', [80]); yt('playVideo');
				const hero = el.closest('.hero');
				// Some browsers (Safari) ignore unMute from the page or pause the video when it
				// unmutes. Step 1: restart it with sound at the same moment (this click allows it).
				setTimeout(() => {
					if (bar.dataset.sound !== '1') return;
					if (el.ytMuted === false && el.ytState === 1) return;
					const t = Math.floor(el.ytTime || 0);
					el.src = el.src.replace(/([?&])mute=1/, '$1mute=0').replace(/&start=\d+/, '') + (t ? `&start=${t}` : '');
					// Step 2: still not playing with sound → let the visitor tap the video itself
					// (a tap inside the player always allows sound).
					setTimeout(() => {
						if (bar.dataset.sound === '1' && el.ytState !== 1) {
							hero?.classList.add('needs-tap');
							if (!bar.querySelector('.hero__tap')) {
								const tip = document.createElement('span');
								tip.className = 'hero__tap';
								tip.textContent = document.documentElement.lang.indexOf('id') === 0 ? 'Ketuk video untuk suara' : 'Tap the video for sound';
								bar.prepend(tip);
								setTimeout(() => tip.remove(), 6000);
							}
						}
					}, 1800);
				}, 800);
			} else {
				el.ytWantSound = false;
				yt('mute');
			}
		} else {
			el.muted = !muted;
			if (muted) { el.volume = 0.8; el.play().catch(() => {}); }
		}
		bar.dataset.sound = muted ? '1' : '0';
		snd.setAttribute('aria-label', muted ? snd.dataset.labelOff : snd.dataset.labelOn);
		if (muted && bar.dataset.playing !== '1') p.click();
	});
}

/**
 * GTranslate's floating language switcher sits on top of the phone app bar.
 * Move its whole wrapper (GTranslate scopes its own handlers to that wrapper)
 * into the app bar before "Menu" (phones/tablets) or into the header (desktop).
 */
export function initLanguage() {
	const mq = matchMedia('(max-width: 1023px)');
	const appbar = document.querySelector('[data-appbar]');
	const actions = document.querySelector('.site-header__actions');
	let slotBar = null, slotHead = null;
	const place = (wrap) => {
		if (mq.matches && appbar) {
			if (!slotBar) {
				slotBar = document.createElement('div');
				slotBar.className = 'appbar__item appbar__lang';
				const menu = appbar.querySelector('[data-open-drawer]');
				menu ? appbar.insertBefore(slotBar, menu) : appbar.append(slotBar);
				appbar.classList.add('appbar--lang');
			}
			if (wrap.parentElement !== slotBar) slotBar.append(wrap);
		} else if (actions) {
			if (!slotHead) {
				slotHead = document.createElement('div');
				slotHead.className = 'header-lang';
				actions.append(slotHead); // far right, after Reserve Now
			}
			if (wrap.parentElement !== slotHead) slotHead.append(wrap);
		}
		document.documentElement.classList.add('has-lang');
	};
	const find = () => {
		const sw = document.querySelector('.gt_float_switcher');
		if (!sw) return false;
		const wrap = sw.closest('.gtranslate_wrapper') || sw.closest('#gt_float_wrapper') || sw;
		place(wrap);
		mq.addEventListener('change', () => place(wrap));
		return true;
	};
	if (find()) return;
	let n = 0;
	const t = setInterval(() => { if (find() || ++n > 60) clearInterval(t); }, 250);
}

/* ---------- Inner pages: same scroll motion as the homepage ---------- */
// Editor content has no motion attributes, so give its top-level blocks the
// homepage's reveal vocabulary before the reveal observer starts.
export function initContentMotion() {
	document.querySelectorAll('.site-main .entry-content, .site-main .entry-content .tab-panel, .site-main .entry-content .is-style-intro').forEach((root) => {
		[...root.children].forEach((el) => {
			if (el.matches('[data-reveal], [data-split], [data-reveal-stagger], nav, script, style, .chip-rail, .sr-only, .is-style-tabs, .tab-panel, .is-style-intro, .wp-block-details, .bagus-anchor')) return;
			if (el.matches('h2, h3')) {
				el.setAttribute('data-split', '');
			} else if (el.matches('.wp-block-media-text')) {
				el.querySelector(':scope > .wp-block-media-text__media')?.setAttribute('data-reveal', 'mask');
				el.querySelector(':scope > .wp-block-media-text__content')?.setAttribute('data-reveal', 'up');
			} else if (el.matches('figure.wp-block-image, .wp-block-cover, .wp-block-embed, .wp-block-video')) {
				el.setAttribute('data-reveal', 'mask');
			} else if (el.matches('.wp-block-gallery, .wp-block-columns, .bagus-list')) {
				el.setAttribute('data-reveal-stagger', '');
				[...el.children].forEach((c) => c.setAttribute('data-reveal', 'up'));
			} else {
				el.setAttribute('data-reveal', 'up');
			}
		});
	});
}

/* ---------- Content tabs (Group "Tabs") + "Long text with Read more" ---------- */
export function initTabs() {
	document.querySelectorAll('.wp-block-group.is-style-readmore:not([data-readmore])').forEach((el) => {
		el.classList.add('readmore');
		el.dataset.readmore = '';
	});
	document.querySelectorAll('.wp-block-group.is-style-tabs:not([data-bound])').forEach((box, n) => {
		const panels = [...box.children].filter((c) => c.classList.contains('wp-block-group'));
		if (panels.length < 2) return;
		box.dataset.bound = '1';
		const list = document.createElement('div');
		list.className = 'chip-rail tabs__list';
		list.setAttribute('role', 'tablist');
		const tabs = panels.map((p, i) => {
			const h = p.querySelector(':scope > h2, :scope > h3');
			const label = h ? h.textContent.trim() : `${i + 1}`;
			const id = p.id || h?.id || `tab-${n + 1}-${i + 1}`;
			if (h) {
				h.removeAttribute('id');
				h.classList.add('sr-only');
			}
			p.id = id;
			p.classList.add('tab-panel');
			p.setAttribute('role', 'tabpanel');
			p.tabIndex = -1;
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'chip';
			b.id = `${id}-tab`;
			b.setAttribute('role', 'tab');
			b.setAttribute('aria-controls', id);
			b.textContent = label;
			p.setAttribute('aria-labelledby', b.id);
			list.append(b);
			return b;
		});
		box.prepend(list);
		const select = (i, focus = false) => {
			tabs.forEach((b, j) => {
				const on = i === j;
				b.setAttribute('aria-selected', String(on));
				b.tabIndex = on ? 0 : -1;
				b.classList.toggle('is-active', on);
				panels[j].hidden = !on;
			});
			panels[i].classList.remove('is-entering');
			void panels[i].offsetWidth;
			panels[i].classList.add('is-entering');
			list.scrollTo({ left: tabs[i].offsetLeft - (list.clientWidth - tabs[i].offsetWidth) / 2, behavior: 'smooth' });
			if (focus) tabs[i].focus();
			window.dispatchEvent(new Event('resize')); // let sliders inside re-measure
		};
		tabs.forEach((b, i) => {
			b.addEventListener('click', () => {
				select(i);
				history.replaceState(null, '', `#${panels[i].id}`);
				const top = box.getBoundingClientRect().top;
				if (top < 0) box.scrollIntoView({ behavior: 'smooth', block: 'start' });
			});
			b.addEventListener('keydown', (e) => {
				const k = { ArrowRight: 1, ArrowLeft: -1, Home: -i, End: tabs.length - 1 - i }[e.key];
				if (k === undefined) return;
				e.preventDefault();
				select((i + k + tabs.length) % tabs.length, true);
			});
		});
		const fromHash = () => panels.findIndex((p) => `#${p.id}` === decodeURIComponent(location.hash));
		select(Math.max(0, fromHash()));
		window.addEventListener('hashchange', () => {
			const i = fromHash();
			if (i >= 0) select(i);
		});
	});
}

/* ---------- Paragraph alignment: centre only one-sentence lines ---------- */
export function initParagraphAlign() {
	const sentences = (t) => (t.replace(/\b(?:Mr|Mrs|Ms|Dr|St|No|approx|e\.g|i\.e|etc)\./gi, '').match(/[.!?](?=\s+[A-Z0-9"“(]|\s*$)/g) || []).length;
	document.querySelectorAll('.site-main .entry-content p, .page-hero__sub').forEach((p) => {
		const text = p.textContent.trim();
		if (!text) return;
		if (sentences(text) > 1 || text.length > 220) p.classList.add('is-multi-sentence');
	});
	// A one-line text right under a title, or next to a photo / table, is centred together with its title.
	document.querySelectorAll('.site-main .entry-content > p, .site-main .entry-content .tab-panel > p').forEach((p) => {
		const text = p.textContent.trim();
		if (!text || text.length > 170 || sentences(text) > 1 || p.querySelector('img')) return;
		const prev = p.previousElementSibling, next = p.nextElementSibling;
		const near = (el) => el && el.matches('.wp-block-image, .wp-block-gallery, .wp-block-table, .wp-block-embed');
		const title = prev && prev.matches('h2, h3, h4') && !prev.matches('.sr-only') ? prev : null;
		if (!title && !near(prev) && !near(next)) return;
		if (title && next && next.matches('p, ul, ol')) return; // A title with a longer text below stays a normal section.
		p.classList.add('is-one-line');
		p.classList.remove('is-multi-sentence');
		if (title) title.classList.add('is-one-line');
	});
}

/* ---------- Photo + text rows: more than 2 paragraphs → Read more ---------- */
export function initRowReadMore() {
	document.querySelectorAll('.site-main .entry-content :is(.wp-block-media-text__content, .is-style-photo-row:not(.is-poster) > .wp-block-column:not(:has(> .wp-block-gallery:only-child, > .wp-block-image:only-child, > .wp-block-embed:only-child)))').forEach((col) => {
		if (col.querySelector('[data-readmore]')) return;
		const paras = [...col.children].filter((c) => c.matches('p, ul, ol'));
		if (paras.length <= 2) return;
		const box = document.createElement('div');
		box.className = 'readmore row-readmore';
		box.dataset.readmore = '';
		paras[0].before(box);
		paras.forEach((p) => box.append(p));
	});
}

/* ---------- Video galleries: own poster + play button; YouTube loads only when played ---------- */
export function initVideoFacades() {
	const play = (btn, id, title) => {
		const f = document.createElement('iframe');
		f.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1&playsinline=1&iv_load_policy=3`;
		f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		f.allowFullscreen = true;
		f.title = title || 'Video';
		btn.replaceWith(f);
	};
	document.querySelectorAll('.video-facade[data-yt]:not([data-bound])').forEach((btn) => {
		btn.dataset.bound = '1';
		btn.closest('.wp-block-embed')?.classList.add('has-facade');
		btn.addEventListener('click', () => play(btn, btn.dataset.yt, btn.getAttribute('aria-label')));
	});
	document.querySelectorAll('.site-main .entry-content .wp-block-embed iframe[src*="youtube"]').forEach((frame) => {
		const m = frame.src.match(/(?:embed\/|v=|youtu\.be\/)([\w-]{11})/);
		if (!m) return;
		const id = m[1];
		const wrap = frame.closest('.wp-block-embed');
		const btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'video-facade';
		btn.setAttribute('aria-label', (frame.title || 'Video') + ' – play');
		btn.style.backgroundImage = `url(https://i.ytimg.com/vi/${id}/hqdefault.jpg)`;
		btn.innerHTML = '<span class="video-facade__play"><svg viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg></span>';
		btn.addEventListener('click', () => {
			const f = document.createElement('iframe');
			f.src = `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&rel=0&modestbranding=1&playsinline=1&iv_load_policy=3`;
			f.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
			f.allowFullscreen = true;
			f.title = frame.title || 'Video';
			btn.replaceWith(f);
		});
		frame.replaceWith(btn);
		wrap?.classList.add('has-facade');
	});
}

/* ---------- Video galleries: rows of "video | title + text" → a grid of video cards ---------- */
export function initVideoGallery() {
	const isVideoRow = (el) => el.matches?.('.wp-block-columns, .wp-block-media-text') && el.querySelector('.video-facade, .wp-block-embed.is-provider-youtube') && el.querySelector('h2, h3, h4, p');
	document.querySelectorAll('.site-main .entry-content, .site-main .entry-content .tab-panel, .site-main .entry-content .wp-block-group').forEach((root) => {
		const kids = [...root.children];
		const runs = [];
		let run = [];
		kids.forEach((el) => {
			if (isVideoRow(el)) { run.push(el); return; }
			// A lone "Video" label between rows doesn't break the run; it is dropped.
			if (run.length && /^\s*video\s*$/i.test(el.textContent) && !el.querySelector('img, iframe')) { el.remove(); return; }
			if (run.length >= 2) runs.push(run);
			run = [];
		});
		if (run.length >= 2) runs.push(run);
		runs.forEach((rows) => {
			const grid = document.createElement('div');
			grid.className = 'video-grid';
			rows.forEach((row, i) => {
				const card = document.createElement('article');
				const lead = rows.length % 2 === 1;
				const rest = rows.length - (lead ? 1 : 0);
				const tail = rest % 3 === 1 && i === rows.length - 1 && rows.length > 2;
				card.className = 'video-card' + ((i === 0 && lead) || tail ? ' is-featured' : '') + (tail ? ' is-tail' : '');
				const media = row.querySelector('.wp-block-embed') || row.querySelector('.video-facade');
				const body = document.createElement('div');
				body.className = 'video-card__body';
				row.querySelectorAll('h2, h3, h4, p').forEach((t) => {
					if (media.contains(t) || /^\s*(video)?[\s⁠]*$/i.test(t.textContent)) return;
					body.append(t);
				});
				const title = body.querySelector('h2, h3, h4');
				if (title) { const h = document.createElement('h3'); h.className = 'video-card__title'; h.innerHTML = title.innerHTML; title.replaceWith(h); }
				const text = body.querySelector('p');
				if (text && text.textContent.length > 150) {
					text.classList.add('video-card__text');
					const more = document.createElement('button');
					more.type = 'button';
					more.className = 'video-card__more';
					more.textContent = 'Read more';
					more.setAttribute('aria-expanded', 'false');
					more.addEventListener('click', () => {
						const open = card.classList.toggle('is-open');
						more.textContent = open ? 'Show less' : 'Read more';
						more.setAttribute('aria-expanded', String(open));
					});
					body.append(more);
					// Only offer "Read more" when the text is really cut off.
					const fit = () => { if (!card.classList.contains('is-open') && text.clientHeight) more.hidden = text.scrollHeight <= text.clientHeight + 2; };
					if ('ResizeObserver' in window) new ResizeObserver(fit).observe(text); // also fires when a hidden tab opens
					else requestAnimationFrame(fit);
				}
				card.append(media, body);
				// Sharper poster when YouTube has one (no letterbox bars).
				const btn = card.querySelector('.video-facade[data-yt]');
				if (btn) {
					btn.classList.add('is-hq'); // hqdefault is 4:3 with bars → zoomed to 16:9 in CSS
					const img = new Image();
					img.onload = () => { if (img.naturalWidth > 200) { btn.style.backgroundImage = `url(${img.src})`; btn.classList.remove('is-hq'); } };
					img.src = `https://i.ytimg.com/vi/${btn.dataset.yt}/maxresdefault.jpg`;
				}
				grid.append(card);
			});
			rows[0].before(grid);
			rows.forEach((r) => r.remove());
		});
	});
}

/* ---------- Photo galleries: one group at a time (chips) when a panel holds 3+ titled galleries ---------- */
export function initGalleryTabs() {
	document.querySelectorAll('.site-main .entry-content, .site-main .entry-content .tab-panel').forEach((root, n) => {
		const kids = [...root.children];
		const pairs = [];
		kids.forEach((el, i) => {
			const g = kids[i + 1];
			if (el.matches('h2, h3, h4') && !el.matches('.sr-only, .tab-panel__title') && g && g.matches('.wp-block-gallery')) pairs.push([el, g]);
		});
		if (pairs.length < 3 || root.dataset.galleryTabs) return;
		root.dataset.galleryTabs = '1';
		const list = document.createElement('div');
		list.className = 'chip-rail gallery-tabs__list';
		list.setAttribute('role', 'tablist');
		const panels = pairs.map(([h, g], i) => {
			const panel = document.createElement('div');
			panel.className = 'gallery-tabs__panel';
			panel.id = `gallery-${n}-${i}`;
			panel.setAttribute('role', 'tabpanel');
			h.before(panel);
			h.classList.add('sr-only');
			panel.append(h, g);
			const b = document.createElement('button');
			b.type = 'button';
			b.className = 'chip';
			b.setAttribute('role', 'tab');
			b.setAttribute('aria-controls', panel.id);
			b.textContent = h.textContent.trim();
			list.append(b);
			return panel;
		});
		panels[0].before(list);
		const chips = [...list.children];
		const show = (i) => {
			chips.forEach((c, j) => { c.classList.toggle('is-active', i === j); c.setAttribute('aria-selected', String(i === j)); });
			panels.forEach((p, j) => { p.hidden = i !== j; });
			panels[i].classList.remove('is-entering'); void panels[i].offsetWidth; panels[i].classList.add('is-entering');
			panels[i].querySelectorAll('[data-reveal]').forEach((el) => el.classList.add('is-in'));
		};
		chips.forEach((c, i) => c.addEventListener('click', () => show(i)));
		show(0);
	});
}


/* ---------- Anchor links (/dining/#surya, /packages/#yoga): open the tab, scroll to the item ---------- */
export function initAnchors() {
	const norm = (t) => (t || '').toLowerCase().replace(/&amp;/g, '').replace(/[^a-z0-9]/g, '');
	const find = (hash) => {
		const id = decodeURIComponent((hash || '').replace(/^#/, ''));
		if (!id || id === 'main' || id === 'consent-banner') return null;
		const exact = document.getElementById(id);
		if (exact) return exact;
		const key = norm(id);
		if (key.length < 3) return null;
		const cands = [...document.querySelectorAll('.site-main .entry-content :is(h2, h3, h4, h5, .tab-panel, .bagus-anchor, p > strong:first-child, p > b:first-child, dt, summary)')];
		const score = (el) => {
			const n = norm(el.id) || '';
			const t = norm(el.matches('.tab-panel') ? el.getAttribute('aria-labelledby') && document.getElementById(el.getAttribute('aria-labelledby'))?.textContent : el.textContent);
			for (const v of [n, t]) {
				if (!v) continue;
				if (v === key) return 3;
				if (v.startsWith(key) || (key.startsWith(v) && v.length >= 4)) return 2;
				if (key.length >= 5 && v.includes(key)) return 1;
			}
			return 0;
		};
		let best = null, top = 0;
		for (const el of cands) { const s = score(el); if (s > top) { top = s; best = el; } }
		// A bold lead-in ("Organic Farm Experience:") → scroll to its paragraph.
		return best && best.matches('strong, b') ? best.parentElement : best;
	};
	const go = (hash, smooth) => {
		const el = find(hash);
		if (!el) return false;
		const panel = el.closest('.tab-panel');
		if (panel && panel.hidden) document.getElementById(`${panel.id}-tab`)?.click();
		const det = el.closest('details'); if (det) det.open = true;
		const target = el.matches('.tab-panel') ? el.closest('.is-style-tabs') || el : el;
		requestAnimationFrame(() => target.scrollIntoView({ behavior: smooth ? 'smooth' : 'auto', block: 'start' }));
		return true;
	};
	if (location.hash) setTimeout(() => go(location.hash, false), 60);
	window.addEventListener('hashchange', () => go(location.hash, true));
	document.addEventListener('click', (e) => {
		const a = e.target.closest('a[href*="#"]');
		if (!a || a.target === '_blank') return;
		const url = new URL(a.href, location.href);
		if (url.pathname !== location.pathname || url.host !== location.host || !url.hash) return;
		if (go(url.hash, true)) { e.preventDefault(); history.pushState(null, '', url.hash); document.querySelector('[data-drawer][open], dialog[open].drawer')?.close?.(); }
	});
}

/* ---------- Facility cards: icon by title; download links; quieter card buttons ---------- */
export function initContentIcons() {
	const map = [['kids', /kid|child|family|baby/], ['shower', /bath|toilet|shower/], ['shield', /safety|security|safe/], ['tv', /entertain|tv|media/], ['sofa', /comfort|layout|furnish|living/], ['shirt', /cloth|laundry|iron/], ['wifi', /internet|wi-?fi/], ['car', /getting|transport|around|airport|parking/], ['key', /access|check|security|front/], ['dining', /dining|drink|food|snack|restaurant|bar\b/], ['bell', /service|convenien|concierge|laundry/], ['leaf', /things|relax|activit|garden|yoga|wellness/], ['pool', /pool|swim/], ['spa', /spa|massage|treatment/], ['briefcase', /meeting|business|event|wedding/], ['bed', /room|villa|bed/]];
	document.querySelectorAll('.entry-content .is-style-facilities > .wp-block-group').forEach((card) => {
		const t = (card.querySelector('h3, h4')?.textContent || '').toLowerCase();
		card.dataset.icon = (map.find(([, re]) => re.test(t)) || ['spark'])[0];
	});
	document.querySelectorAll('.entry-content .wp-block-button__link').forEach((a) => {
		const t = a.textContent.trim();
		if (/download|e-?menu|brochure|factsheet|schedule|rates|\bpdf\b/i.test(t) && !/book|reserve/i.test(t)) {
			const btn = a.closest('.wp-block-button');
			btn?.classList.add('is-download');
			const row = a.closest('.wp-block-buttons');
			if (row && row.children.length === 1 && !row.closest('.wp-block-columns, .wp-block-media-text, .is-style-card, .card-glass__body')) row.classList.add('is-content-justification-center', 'is-download-row');
		}
	});
}

/* ---------- Villa cards: "+ N more amenities" ---------- */
export function initVillaMore() {
	document.addEventListener('click', (e) => {
		const btn = e.target.closest('.villa-card__more');
		if (!btn) return;
		const list = document.getElementById(btn.getAttribute('aria-controls'));
		if (!list) return;
		const open = btn.getAttribute('aria-expanded') !== 'true';
		list.querySelectorAll('.is-more').forEach((li) => { li.hidden = !open; });
		list.classList.toggle('is-open', open);
		btn.setAttribute('aria-expanded', String(open));
		btn.firstElementChild.textContent = open ? btn.dataset.less : btn.dataset.more;
	});
}
