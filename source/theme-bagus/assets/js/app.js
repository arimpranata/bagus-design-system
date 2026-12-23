/**
 * Bagus theme entry (ES module, no build step, no dependencies).
 */

import { initReveal, initMagnetic } from './lib/motion.js';
import { initCarousels } from './lib/carousel.js';
import { initDrawer, initSheets } from './lib/overlays.js';
import { initLightbox } from './lib/lightbox.js';
import { initImageLoaders } from './lib/loader.js';
import { initCommentGuard } from './lib/guard.js';
import {
	initScrollState,
	initMenus,
	initSlideshows,
	initScrollSpy,
	initReadMore,
	initBookingForms,
	initLeadForms,
	initWelcome,
	initContentGalleries,
	initHeroVideo,
	initExpandPanels,
	initLanguage,
	initContentMotion,
	initTabs,
	initParagraphAlign,
	initAnchors,
	initContentIcons,
	initRowReadMore,
	initVideoFacades,
	initVideoGallery,
	initGalleryTabs,
	initSwipeDots,
	initEventActions,
	initLoadMore,
	initVillaMore,
} from './lib/ui.js';

/* Lazy pictures with sizes="auto" are sized by a 3000×1500 placeholder in hidden
   tabs; drop "auto" so they always keep their real shape. */
document.querySelectorAll('img[sizes^="auto" i]').forEach((img) => {
	img.sizes = img.sizes.replace(/^auto,?\s*/i, '') || '100vw';
});

const run = (fn) => {
	try {
		fn();
	} catch (err) {
		console.error('[bagus]', err); // one failing feature never blocks the rest
	}
};

[
	initParagraphAlign,
	initVideoFacades,
	initVideoGallery,
	initGalleryTabs,
	initSwipeDots,
	initEventActions,
	initLoadMore,
	initVillaMore,
	initRowReadMore,
	initTabs,
	initContentIcons,
	initAnchors,
	initContentMotion,
	initReveal,
	initScrollState,
	initMenus,
	initDrawer,
	initSheets,
	initContentGalleries,
	initImageLoaders,
	initCarousels,
	initLightbox,
	initSlideshows,
	initScrollSpy,
	initReadMore,
	initBookingForms,
	initLeadForms,
	initCommentGuard,
	initMagnetic,
	initWelcome,
	initHeroVideo,
	initExpandPanels,
	initLanguage,
].forEach(run);

window.bagusReady = true;
