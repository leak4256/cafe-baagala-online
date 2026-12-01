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

	/* shop: category chips + search */
	var shop = $('#shop');
	if (shop) {
		var cat = shop.getAttribute('data-start') || 'הכל', q = '', cards = $$('.prod', shop);
		var apply = function () {
			var shown = 0;
			cards.forEach(function (c) {
				var ok = (cat === 'הכל' || c.getAttribute('data-cats').split('|').indexOf(cat) > -1) && (!q || c.getAttribute('data-text').indexOf(q) > -1);
				c.hidden = !ok; if (ok) shown++;
			});
			$$('[data-cat]', shop).forEach(function (b) { if (b.classList.contains('chip')) b.classList.toggle('on', b.getAttribute('data-cat') === cat); });
			$('#cnt2').textContent = shown;
			$('#none').hidden = shown > 0;
		};
		shop.addEventListener('click', function (e) {
			var b = e.target.closest('.chip[data-cat]');
			if (b) { cat = b.getAttribute('data-cat'); apply(); }
		});
		$('#sq').addEventListener('input', function () { q = this.value.trim(); apply(); });
		if (!$$('.chip[data-cat]', shop).some(function (b) { return b.getAttribute('data-cat') === cat; })) cat = 'הכל';
		apply();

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
