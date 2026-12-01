/* Menu page: live quantities and price (same formula as cb_menu_calculate in PHP),
   or pick limits for "choice" menus. The server recalculates everything on submit. */
(function () {
	var D = window.CB_MENU;
	if (!D) return;
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var money = function (n) { return '₪' + Math.round(n).toLocaleString('he-IL'); };
	var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };

	/* ---------- choice menus: limit picks per group ---------- */
	if (D.groups) {
		document.querySelectorAll('[data-pick]').forEach(function (box) {
			var max = +box.getAttribute('data-pick'), count = box.querySelector('.cb-count');
			var sync = function () {
				var checks = box.querySelectorAll('input[type=checkbox]'), n = 0;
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
	var swaps = {};
	form.querySelectorAll('input[name^="cb_swap"]').forEach(function (i) { var m = i.name.match(/\d+/); if (m && +i.value) swaps[m[0]] = +i.value; });

	function qty(mode, value, guests, capacity) {
		if (value <= 0 || guests <= 0) return 0;
		var raw = mode === 'pieces' ? guests * value / Math.max(1, capacity) : guests / value;
		return Math.max(1, Math.ceil(Math.round(raw * 1e6) / 1e6));
	}
	function calc() {
		var a = Math.max(0, parseInt(adults.value, 10) || 0), k = kids ? Math.max(0, parseInt(kids.value, 10) || 0) : 0, rows = [], total = 0, trays = 0;
		D.rows.forEach(function (r) {
			var g = r.for === 'kids' ? k : (r.for === 'all' ? a + k : a);
			if (g <= 0) return;
			var pid = swaps[r.index] && r.alts.indexOf(swaps[r.index]) > -1 ? swaps[r.index] : r.product, d = D.dishes[pid];
			if (!d) return;
			var q = qty(r.mode, r.value, g, d.capacity);
			total += q * d.price; trays += q;
			rows.push({ r: r, d: d, q: q });
		});
		return { rows: rows, total: total, trays: trays, guests: a + k, adults: a, kids: k };
	}
	function render() {
		var c = calc(), list = $('#cb-rows'), groups = { adults: [], kids: [] };
		c.rows.forEach(function (x) { (x.r.for === 'kids' ? groups.kids : groups.adults).push(x); });
		var html = '';
		[['adults', D.kids ? 'למבוגרים' : ''], ['kids', 'לילדים']].forEach(function (g) {
			if (!groups[g[0]].length) return;
			if (g[1]) html += '<h4 class="cb-rows-h">' + g[1] + '</h4>';
			groups[g[0]].forEach(function (x) {
				var d = x.d, opts = '';
				if (x.r.alts.length) {
					opts = '<select class="cb-swap" data-i="' + x.r.index + '" aria-label="החלפת ' + esc(d.name) + '"><option value="">החלפה במנה אחרת…</option>' +
						(swaps[x.r.index] ? '<option value="0">חזרה ל' + esc(D.dishes[x.r.product].name) + '</option>' : '') +
						x.r.alts.filter(function (id) { return id !== d.id && D.dishes[id]; }).map(function (id) { return '<option value="' + id + '">' + esc(D.dishes[id].name) + ' · ' + money(D.dishes[id].price) + '</option>'; }).join('') + '</select>';
				}
				html += '<div class="qrow"><div class="ph' + (d.image_source !== 'studio' ? ' is-' + d.image_source : '') + '"><img src="' + esc(d.image) + '" alt="" loading="lazy"></div>' +
					'<div><b>' + esc(d.name) + '</b><div class="mut sm">' + esc(d.label || '') + (d.label ? ' · ' : '') + money(d.price) + '</div>' + opts + '</div>' +
					'<div class="q"><b>' + x.q + ' ' + esc(x.q === 1 ? d.words[0] : d.words[1]) + '</b><small>' + (d.kind === 'units' ? (x.q * d.capacity) + ' יחידות' : (d.kind === 'single' ? 'יחידות אישיות' : '')) + '</small></div></div>';
			});
		});
		list.innerHTML = html || '<p class="mut">הזינו מספר אורחים.</p>';
		var pp = c.guests ? c.total / c.guests : 0, ok = c.guests >= D.minGuests;
		document.querySelectorAll('[data-cb="total"]').forEach(function (e) { e.textContent = money(c.total); });
		document.querySelectorAll('[data-cb="pp"]').forEach(function (e) { e.textContent = money(pp); });
		document.querySelectorAll('[data-cb="trays"]').forEach(function (e) { e.textContent = c.trays; });
		document.querySelectorAll('[data-cb="guests"]').forEach(function (e) { e.textContent = c.guests; });
		document.querySelectorAll('[data-cb="min"]').forEach(function (e) { e.hidden = ok; });
		form.querySelectorAll('button[name="cb_add_menu"]').forEach(function (b) { b.disabled = !ok; });
		// keep hidden swap inputs in sync for the submit
		form.querySelectorAll('input[name^="cb_swap"]').forEach(function (i) { i.remove(); });
		Object.keys(swaps).forEach(function (i) { var h = document.createElement('input'); h.type = 'hidden'; h.name = 'cb_swap[' + i + ']'; h.value = swaps[i]; form.appendChild(h); });
	}
	form.addEventListener('click', function (e) {
		var b = e.target.closest('[data-step]');
		if (!b) return;
		var inp = b.getAttribute('data-step') === 'kids' ? kids : adults;
		inp.value = Math.max(0, (parseInt(inp.value, 10) || 0) + (+b.getAttribute('data-d')));
		render();
	});
	form.addEventListener('input', function (e) { if (e.target === adults || e.target === kids) render(); });
	form.addEventListener('change', function (e) {
		if (!e.target.classList.contains('cb-swap') || e.target.value === '') return;
		var i = e.target.getAttribute('data-i');
		if (+e.target.value) swaps[i] = +e.target.value; else delete swaps[i];
		render();
	});
	render();
})();
