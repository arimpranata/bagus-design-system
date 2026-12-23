/**
 * Picture loading for sliders and galleries.
 *
 * - hydrate(): slides after the first carry data-src / data-srcset (see bagus_carousel()
 *   in inc/template-tags.php), so a page full of galleries only downloads what is seen.
 * - waitFor(): a soft shimmer + spinner on the frame until its picture is in.
 */

export function hydrate(img) {
	if (!img?.dataset.src) return;
	img.loading = 'eager'; // it is wanted now, also while it is still outside the track's view
	if (img.dataset.srcset) img.srcset = img.dataset.srcset;
	img.src = img.dataset.src;
	delete img.dataset.src;
	delete img.dataset.srcset;
}

export const isReady = (img) => !img.dataset.src && img.complete && img.naturalWidth > 0;

export function waitFor(img, frame) {
	if (!frame || isReady(img)) return;
	frame.classList.add('img-wait');
	const done = () => {
		frame.classList.remove('img-wait');
		frame.classList.add('img-in');
	};
	img.addEventListener('load', done, { once: true });
	img.addEventListener('error', done, { once: true });
}

export function initImageLoaders() {
	document.querySelectorAll('.media-slide img, .entry-content .wp-block-gallery img').forEach((img) => {
		waitFor(img, img.closest('figure:not(.wp-block-gallery)'));
	});
}
