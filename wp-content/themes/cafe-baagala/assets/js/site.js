/* Cafe Baagala site behaviour: mobile menu, rotating images, steppers, shop filters and quick view. */
(function () {
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

	/* mobile menu */
	var burger = $('.burger'), nav = $('#nav');
	if (burger && nav) burger.addEventListener('click', function () {
		var open = nav.classList.toggle('open');
		burger.setAttribute('aria-expanded', open);
	});

	/* rotating images: arches one after another, the rest together */
	var still = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
	var step = function (r) {
		var a = r.children; if (a.length < 2) return;
		var i = Array.prototype.findIndex.call(a, function (x) { return x.classList.contains('on'); });
		a[i].classList.remove('on'); a[(i + 1) % a.length].classList.add('on');
	};
	if (!still) {
		var arches = $$('.arches .rot'), n = 0;
		if (arches.length) setInterval(function () { step(arches[n++ % arches.length]); }, 1900);
		var others = $$('.rot:not(.arch)');
		if (others.length) setInterval(function () { others.forEach(step); }, 3600);
	}

	/* generic +/- steppers: <button data-step-for="inputId" data-d="5"> */
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-step-for]');
		if (!b) return;
		var inp = document.getElementById(b.getAttribute('data-step-for'));
		inp.value = Math.max(+inp.min || 0, (parseInt(inp.value, 10) || 0) + (+b.getAttribute('data-d')));
		inp.dispatchEvent(new Event('input', { bubbles: true }));
	});

	/* header height, for everything that sticks under it */
	var top = $('.top');
	var setTop = function () { if (top) document.documentElement.style.setProperty('--top-h', top.offsetHeight + 'px'); };
	setTop(); window.addEventListener('resize', setTop);

	/* shop: one section per category; the category list follows the scroll */
	var shop = $('#shop');
	if (shop) {
		var cnav = $('#cnav'), links = $$('a[data-sec]', cnav), secs = $$('.csec', shop), cards = $$('.prod', shop), q = '', vegan = false, current = null;
		// the category bar sticks under the header only on narrow screens (it is a side column on wide ones)
		var barH = function () { return cnav.offsetHeight < 100 ? cnav.offsetHeight : 0; };
		var offset = function () { return (top ? top.offsetHeight : 0) + barH() + 16; };
		var mark = function (id) {
			if (id === current) return; current = id;
			links.forEach(function (a) { a.classList.toggle('on', a.getAttribute('data-sec') === id); });
			var a = cnav.querySelector('a[data-sec="' + id + '"]'); if (!a) return;
			var n = cnav.getBoundingClientRect(), r = a.getBoundingClientRect();
			if (cnav.scrollWidth > cnav.clientWidth + 2) cnav.scrollBy({ left: (r.left + r.width / 2) - (n.left + n.width / 2), behavior: still ? 'auto' : 'smooth' });
			else if (cnav.scrollHeight > cnav.clientHeight + 2) cnav.scrollBy({ top: (r.top + r.height / 2) - (n.top + n.height / 2), behavior: still ? 'auto' : 'smooth' });
		};
		var spy = function () {
			var y = offset() + 40, id = null;
			secs.forEach(function (s) { if (!s.hidden && s.getBoundingClientRect().top <= y) id = s.id; });
			if (!id) { var first = secs.filter(function (s) { return !s.hidden; })[0]; id = first && first.id; }
			if (id) mark(id);
		};
		var ticking = false;
		window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(function () { ticking = false; spy(); }); } }, { passive: true });
		var go = function (id, smooth) {
			var s = document.getElementById(id); if (!s) return;
			var dy = s.getBoundingClientRect().top - offset();
			// smooth only for short trips; a long one would take seconds on a phone ('instant' also overrides CSS scroll-behavior)
			window.scrollTo({ top: dy + window.pageYOffset, behavior: smooth && Math.abs(dy) < 2500 ? 'smooth' : 'instant' });
			mark(id);
		};
		cnav.addEventListener('click', function (e) {
			var a = e.target.closest('a[data-sec]'); if (!a) return;
			e.preventDefault(); go(a.getAttribute('data-sec'), !still);
		});
		var apply = function () {
			var shown = 0;
			cards.forEach(function (c) {
				var ok = (!q || c.getAttribute('data-text').indexOf(q) > -1) && (!vegan || c.getAttribute('data-cats').split('|').indexOf('טבעוני') > -1);
				c.hidden = !ok; if (ok) shown++;
			});
			secs.forEach(function (s) {
				var n = $$('.prod:not([hidden])', s).length, a = cnav.querySelector('a[data-sec="' + s.id + '"]');
				s.hidden = !n;
				if (a) { a.hidden = !n; a.querySelector('small').textContent = n; }
			});
			$('#cnt2').textContent = shown;
			$('#none').hidden = shown > 0;
			current = null; spy();
		};
		$('#sq').addEventListener('input', function () { q = this.value.trim(); apply(); });
		$('#vg').addEventListener('change', function () { vegan = this.checked; apply(); });
		// ?cat=… (links from the trays page) opens at that section
		var start = shop.getAttribute('data-start') || (location.search.match(/[?&]cat=([^&]+)/) || [])[1];
		if (start) { try { start = decodeURIComponent(start.replace(/\+/g, ' ')); } catch (err) { start = ''; } }
		var target = start && links.filter(function (a) { return a.getAttribute('data-name') === start; })[0];
		if (target) window.addEventListener('load', function () { go(target.getAttribute('data-sec'), false); });
		spy();

		/* quick view */
		var qv = $('#qv');
		shop.addEventListener('click', function (e) {
			var b = e.target.closest('.qv-open');
			if (!b) return;
			var d = b.dataset, card = b.closest('.prod'), add = card.querySelector('.add_to_cart_button');
			var src = d.src === 'ai' || d.src === 'missing' ? ' is-' + d.src : '';
			qv.innerHTML = '<div role="dialog" aria-modal="true" aria-label="' + esc(d.name) + '"><div class="ph' + src + '"><img src="' + esc(d.img) + '" alt=""></div><div class="tx">' +
				'<button class="x" type="button" aria-label="סגירה">✕</button><span class="mut sm">' + esc(d.cat) + '</span><h2>' + esc(d.name) + '</h2><p>' + esc(d.desc) + '</p><p class="mut">' + esc(d.label) + '</p>' +
				'<div class="price" style="justify-content:space-between"><b>' + esc(d.price) + '</b><span class="qv-add"></span></div></div></div>';
			if (add) { var clone = add.cloneNode(true); clone.textContent = 'הוספה להזמנה'; $('.qv-add', qv).appendChild(clone); }
			qv.hidden = false; $('.x', qv).focus();
		});
		qv.addEventListener('click', function (e) { if (e.target === qv || e.target.closest('.x')) qv.hidden = true; });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') qv.hidden = true; });
	}
})();
