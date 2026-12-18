/* Bagus collections editor: photo thumbnails (add, remove, drag to reorder) and poster picker. */
(function () {
	'use strict';
	function sync(box) {
		var field = document.getElementById(box.dataset.bagusGallery);
		field.value = [].map.call(box.querySelectorAll('.bagus-gal__list li'), function (li) { return li.dataset.url; }).join('\n');
	}
	function item(url, thumb) {
		var li = document.createElement('li');
		li.draggable = true;
		li.dataset.url = url;
		li.innerHTML = '<img alt=""><button type="button" class="bagus-gal__x" aria-label="Remove photo">&times;</button>';
		li.querySelector('img').src = thumb || url;
		return li;
	}
	document.addEventListener('click', function (e) {
		var x = e.target.closest('.bagus-gal__x');
		if (x) { var box = x.closest('[data-bagus-gallery]'); x.closest('li').remove(); sync(box); return; }
		var rm = e.target.closest('.bagus-img__x');
		if (rm) {
			var ib = rm.closest('[data-bagus-image]');
			document.getElementById(ib.dataset.bagusImage).value = '';
			ib.querySelector('.bagus-img__prev').innerHTML = '';
			rm.hidden = true;
			return;
		}
		var b = e.target.closest('[data-bagus-media]');
		if (!b || !window.wp || !wp.media) return;
		e.preventDefault();
		var multi = !!b.dataset.multiple;
		var fr = wp.media({ multiple: multi ? 'add' : false, library: { type: 'image' } });
		fr.on('select', function () {
			var picks = fr.state().get('selection').map(function (a) {
				a = a.toJSON();
				var s = a.sizes || {};
				return { url: a.url, thumb: (s.thumbnail || s.medium || {}).url || a.url, medium: (s.medium || s.large || {}).url || a.url };
			});
			if (multi) {
				var gal = b.closest('[data-bagus-gallery]'), list = gal.querySelector('.bagus-gal__list');
				picks.forEach(function (p) { list.appendChild(item(p.url, p.thumb)); });
				sync(gal);
			} else if (picks[0]) {
				var ib = b.closest('[data-bagus-image]');
				document.getElementById(ib.dataset.bagusImage).value = picks[0].url;
				ib.querySelector('.bagus-img__prev').innerHTML = '<img alt="">';
				ib.querySelector('.bagus-img__prev img').src = picks[0].medium;
				ib.querySelector('.bagus-img__x').hidden = false;
			}
		});
		fr.open();
	});
	/* Drag to reorder. */
	var dragged = null;
	document.addEventListener('dragstart', function (e) {
		var li = e.target.closest && e.target.closest('.bagus-gal__list li');
		if (!li) return;
		dragged = li;
		li.classList.add('is-drag');
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData('text/plain', li.dataset.url);
	});
	document.addEventListener('dragover', function (e) {
		if (!dragged) return;
		var over = e.target.closest && e.target.closest('.bagus-gal__list li');
		if (!over || over === dragged || over.parentNode !== dragged.parentNode) return;
		e.preventDefault();
		var r = over.getBoundingClientRect();
		over.parentNode.insertBefore(dragged, e.clientX > r.left + r.width / 2 ? over.nextSibling : over);
	});
	document.addEventListener('dragend', function () {
		if (!dragged) return;
		dragged.classList.remove('is-drag');
		sync(dragged.closest('[data-bagus-gallery]'));
		dragged = null;
	});
})();
