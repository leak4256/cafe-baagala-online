/* Menus page: live price per menu as the guest count changes.
   Menu page: live quantities and price (same formula as cb_menu_calculate in PHP),
   manual quantity changes with a reset, or pick limits for "choice" menus.
   The server recalculates everything on submit. */
(function () {
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	var money = function (n) { return '₪' + Math.round(n).toLocaleString('he-IL'); };
	/* the only JS copy of cb_row_quantity() */
	function qty(mode, value, guests, capacity) {
		if (value <= 0 || guests <= 0) return 0;
		var raw = mode === 'pieces' ? guests * value / Math.max(1, capacity) : guests / value;
		return Math.max(1, Math.ceil(Math.round(raw * 1e6) / 1e6));
	}
	var withGuests = function (href, n) { var u = new URL(href, location.href); u.searchParams.set('guests', n); return u.toString(); };

	/* ---------- menus page (archive): adults only, default dishes, like cb_t_menu_price() ---------- */
	var L = window.CB_MENUS, mG = $('#mG');
	if (L && mG) {
		var price = function () {
			var n = Math.max(1, parseInt(mG.value, 10) || 1);
			$$('[data-menu-price]').forEach(function (box) {
				var M = L[box.getAttribute('data-menu-price')];
				if (!M) return;
				var g = Math.max(M.minGuests, n), total = 0;
				M.rows.forEach(function (r) { if (r.for !== 'kids') total += qty(r.mode, r.value, g, r.capacity) * r.price; });
				$('[data-p="pp"]', box).textContent = money(total / g);
				$('[data-p="total"]', box).textContent = money(total);
				$('[data-p="guests"]', box).textContent = g;
			});
			$$('a[data-keep-guests]').forEach(function (a) { a.href = withGuests(a.href, n); });
			try { history.replaceState(null, '', withGuests(location.href, n)); } catch (e) {}
		};
		mG.addEventListener('input', price);
		mG.closest('form').addEventListener('submit', function (e) { e.preventDefault(); price(); });
		return;
	}

	var D = window.CB_MENU;
	if (!D) return;
	var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

	/* ---------- choice menus: limit picks per group ---------- */
	if (D.groups) {
		$$('[data-pick]').forEach(function (box) {
			var max = +box.getAttribute('data-pick'), count = box.querySelector('.cb-count');
			var sync = function () {
				var checks = $$('input[type=checkbox]', box), n = 0;
				checks.forEach(function (c) { if (c.checked) n++; });
				checks.forEach(function (c) { c.disabled = !c.checked && n >= max; c.closest('label').classList.toggle('on', c.checked); });
				if (count) count.textContent = n + ' מתוך ' + max;
			};
			box.addEventListener('change', sync); sync();
		});
		return;
	}

	/* ---------- calculated menus ---------- */
	var form = $('#cb-menu-form'), adults = $('#cb-adults'), kids = $('#cb-kids');
	if (!form) return;
	var swaps = {}, over = {};
	$$('input[name^="cb_swap"]', form).forEach(function (i) { var m = i.name.match(/\d+/); if (m && +i.value) swaps[m[0]] = +i.value; });
	$$('input[name^="cb_qty"]', form).forEach(function (i) { var m = i.name.match(/\d+/); if (m && i.value !== '') over[m[0]] = +i.value; });

	function calc() {
		var a = Math.max(0, parseInt(adults.value, 10) || 0), k = kids ? Math.max(0, parseInt(kids.value, 10) || 0) : 0, rows = [], total = 0, trays = 0;
		D.rows.forEach(function (r) {
			var g = r.for === 'kids' ? k : (r.for === 'all' ? a + k : a);
			if (g <= 0) return;
			var pid = swaps[r.index] && r.alts.indexOf(swaps[r.index]) > -1 ? swaps[r.index] : r.product, d = D.dishes[pid];
			if (!d) return;
			var sug = qty(r.mode, r.value, g, d.capacity), changed = r.index in over && over[r.index] !== sug, q = changed ? over[r.index] : sug;
			total += q * d.price; trays += q;
			rows.push({ r: r, d: d, q: q, sug: sug, changed: changed });
		});
		return { rows: rows, total: total, trays: trays, guests: a + k };
	}
	function rowHtml(x) {
		var d = x.d, opts = '';
		if (x.r.alts.length) {
			opts = '<select class="cb-swap" data-i="' + x.r.index + '" aria-label="החלפת ' + esc(d.name) + '"><option value="">החלפה במנה אחרת…</option>' +
				(swaps[x.r.index] ? '<option value="0">חזרה ל' + esc(D.dishes[x.r.product].name) + '</option>' : '') +
				x.r.alts.filter(function (id) { return id !== d.id && D.dishes[id]; }).map(function (id) { return '<option value="' + id + '">' + esc(D.dishes[id].name) + ' · ' + money(D.dishes[id].price) + '</option>'; }).join('') + '</select>';
		}
		var unit = x.q === 1 ? d.words[0] : d.words[1], sub = d.kind === 'units' ? (x.q * d.capacity) + ' יחידות' : (d.kind === 'single' ? 'יחידות אישיות' : '');
		return '<div class="qrow' + (x.changed ? ' changed' : '') + (x.q === 0 ? ' off' : '') + '"><div class="ph' + (d.image_source !== 'studio' ? ' is-' + d.image_source : '') + '"><img src="' + esc(d.image) + '" alt="" loading="lazy"></div>' +
			'<div><b>' + esc(d.name) + '</b><div class="mut sm">' + esc(d.label || '') + (d.label ? ' · ' : '') + money(d.price) + '</div>' + opts + '</div>' +
			'<div class="q"><div class="qstep"><button type="button" data-q="' + x.r.index + '" data-d="1" aria-label="עוד ' + esc(d.words[0]) + ' ' + esc(d.name) + '">+</button>' +
			'<b>' + (x.q === 0 ? 'ללא' : x.q + ' ' + esc(unit)) + '</b>' +
			'<button type="button" data-q="' + x.r.index + '" data-d="-1" aria-label="פחות ' + esc(d.name) + '"' + (x.q === 0 ? ' disabled' : '') + '>−</button></div>' +
			'<small>' + (x.changed ? 'מומלץ: ' + x.sug + ' ' + esc(x.sug === 1 ? d.words[0] : d.words[1]) : sub) + '</small></div></div>';
	}
	var last = null;
	function render() {
		var c = calc(); last = c;
		var groups = { adults: [], kids: [] }, html = '';
		c.rows.forEach(function (x) { (x.r.for === 'kids' ? groups.kids : groups.adults).push(x); });
		[['adults', D.kids ? 'למבוגרים' : ''], ['kids', 'לילדים']].forEach(function (g) {
			if (!groups[g[0]].length) return;
			if (g[1]) html += '<h4 class="cb-rows-h">' + g[1] + '</h4>';
			groups[g[0]].forEach(function (x) { html += rowHtml(x); });
		});
		$('#cb-rows').innerHTML = html || '<p class="mut">הזינו מספר אורחים.</p>';
		var nChanged = c.rows.filter(function (x) { return x.changed; }).length;
		$$('[data-cb="reset"]').forEach(function (e) { e.hidden = !nChanged; });
		$$('[data-cb="changed"]').forEach(function (e) { e.textContent = nChanged; });
		var pp = c.guests ? c.total / c.guests : 0, ok = c.guests >= D.minGuests && c.total > 0;
		$$('[data-cb="total"]').forEach(function (e) { e.textContent = money(c.total); });
		$$('[data-cb="pp"]').forEach(function (e) { e.textContent = money(pp); });
		$$('[data-cb="trays"]').forEach(function (e) { e.textContent = c.trays; });
		$$('[data-cb="guests"]').forEach(function (e) { e.textContent = c.guests; });
		$$('[data-cb="min"]').forEach(function (e) { e.hidden = c.guests >= D.minGuests; });
		$$('button[name="cb_add_menu"]', form).forEach(function (b) { b.disabled = !ok; });
		// hidden inputs carry swaps and manual quantities to the server
		$$('input[name^="cb_swap"],input[name^="cb_qty"]', form).forEach(function (i) { i.remove(); });
		var add = function (name, v) { var h = document.createElement('input'); h.type = 'hidden'; h.name = name; h.value = v; form.appendChild(h); };
		Object.keys(swaps).forEach(function (i) { add('cb_swap[' + i + ']', swaps[i]); });
		c.rows.forEach(function (x) { if (x.changed) add('cb_qty[' + x.r.index + ']', x.q); });
	}
	form.addEventListener('click', function (e) {
		var b = e.target.closest('[data-step]');
		if (b) {
			var inp = b.getAttribute('data-step') === 'kids' ? kids : adults;
			inp.value = Math.max(0, (parseInt(inp.value, 10) || 0) + (+b.getAttribute('data-d')));
			render(); return;
		}
		var q = e.target.closest('[data-q]');
		if (q) {
			var i = q.getAttribute('data-q'), row = last.rows.filter(function (x) { return String(x.r.index) === i; })[0];
			if (!row) return;
			var n = Math.max(0, Math.min(999, row.q + (+q.getAttribute('data-d'))));
			if (n === row.sug) delete over[i]; else over[i] = n;
			render();
			var again = form.querySelector('[data-q="' + i + '"][data-d="' + q.getAttribute('data-d') + '"]');
			if (again && !again.disabled) again.focus();
			return;
		}
		if (e.target.closest('[data-cb="reset"] button')) { over = {}; render(); var h = form.querySelector('#cb-rows'); if (h) h.scrollIntoView({ block: 'nearest' }); }
	});
	form.addEventListener('input', function (e) { if (e.target === adults || e.target === kids) render(); });
	form.addEventListener('change', function (e) {
		if (!e.target.classList.contains('cb-swap') || e.target.value === '') return;
		var i = e.target.getAttribute('data-i');
		if (+e.target.value) swaps[i] = +e.target.value; else delete swaps[i];
		delete over[i]; // a different dish starts from its own suggested quantity
		render();
	});
	render();
})();
