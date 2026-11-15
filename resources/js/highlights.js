// UPDATE-08 W7 «علّم ولوّن» — colour words / phrases of the Mushaf + an optional short note of the user's OWN.
// Layers: «علاماتي» (personal) and «علامات المجموعة» (written by the group's teacher / manager, seen by its members + learners).
// Loaded only on Mushaf screens (separate chunk). Offline: the list is kept on the phone; saves / deletes go through the outbox.
// Coordinates: (surah, ayah, char offset) inside our own displayed Tanzil text ([data-k="s:a"] [data-t]) — never a word list of
// another source. Ranges are re-applied after every render (Livewire morph, page flip, «قراءة متصلة»).
const KEY = 'khota-hl-v1', LAYERS = 'khota-hl-layers';
const COLORS = { 1: 'أصفر', 2: 'أخضر', 3: 'أزرق', 4: 'وردي', 5: 'برتقالي', 6: 'بنفسجي' };
const H = window.khotaHl = window.khotaHl || {
    on: false, items: [], write: false, share: [], sel: null, sheet: null, bar: null, loaded: false,
    layers: (() => { try { return Object.assign({ me: true, g: true }, JSON.parse(localStorage.getItem(LAYERS) || '{}')); } catch (e) { return { me: true, g: true }; } })(),
};
const ar = (n) => (window.khotaDigits ? window.khotaDigits(n) : String(n));
const toast = (msg) => window.dispatchEvent(new CustomEvent('toast', { detail: { msg } }));
const save = () => { try { localStorage.setItem(KEY, JSON.stringify({ items: H.items, write: H.write, share: H.share })); } catch (e) { /* full */ } };

function hostText(host) { return host.dataset.hlText !== undefined ? host.dataset.hlText : host.textContent; }

/** wrap the covered parts of one ayah's text; overlapping marks: the newest colour on top */
function paint(host) {
    const k = host.closest('[data-k]'); if (!k) return;
    const [s, a] = k.dataset.k.split(':').map(Number);
    const text = hostText(host);
    const mine = H.items.filter((h) => h.s === s && h.af <= a && h.at >= a && (h.g ? H.layers.g : H.layers.me));
    const sig = mine.map((h) => h.u + h.c + (h.n ? 1 : 0)).join('|') + (H.sel && H.sel.s === s && H.sel.af <= a && H.sel.at >= a ? 'S' + H.sel.cs + '-' + H.sel.ce : '');
    if (host.dataset.hlSig === sig && host.dataset.hlText === text) return;
    if (host.querySelector('.khota-word')) return; // the player is highlighting a word here right now — it restores the marks itself
    host.dataset.hlText = text; host.dataset.hlSig = sig;
    const iv = mine.map((h) => ({ f: h.af === a ? h.cs : 0, t: h.at === a ? h.ce : text.length, h }));
    if (H.sel && H.sel.s === s && H.sel.af <= a && H.sel.at >= a) iv.push({ f: H.sel.af === a ? H.sel.cs : 0, t: H.sel.at === a ? H.sel.ce : text.length, sel: true });
    if (!iv.length) { if (host.childElementCount) host.textContent = text; return; }
    const cuts = [...new Set([0, text.length, ...iv.flatMap((x) => [Math.max(0, x.f), Math.min(text.length, x.t)])])].sort((x, y) => x - y);
    const frag = document.createDocumentFragment();
    for (let i = 0; i < cuts.length - 1; i++) {
        const [f, t] = [cuts[i], cuts[i + 1]]; if (t <= f) continue;
        const cover = iv.filter((x) => x.f <= f && x.t >= t); const seg = text.slice(f, t);
        if (!cover.length) { frag.append(document.createTextNode(seg)); continue; }
        const top = cover[cover.length - 1]; const el = document.createElement('span');
        if (top.sel) el.className = 'khota-mk-sel';
        else { el.className = 'khota-mk khota-mk-' + top.h.c + (top.h.n ? ' khota-mk-note' : ''); el.dataset.hl = top.h.u; if (top.h.n) el.title = top.h.n; }
        el.textContent = seg; frag.append(el);
    }
    host.textContent = ''; host.append(frag);
}
function paintAll() { document.querySelectorAll('[data-k] [data-t]').forEach(paint); }

/** char offset of a tap inside an ayah's text, expanded to the whole word (words are separated by normal spaces) */
function wordAt(ev) {
    let node, off;
    if (document.caretPositionFromPoint) { const p = document.caretPositionFromPoint(ev.clientX, ev.clientY); if (p) { node = p.offsetNode; off = p.offset; } }
    else if (document.caretRangeFromPoint) { const r = document.caretRangeFromPoint(ev.clientX, ev.clientY); if (r) { node = r.startContainer; off = r.startOffset; } }
    const host = (node && (node.nodeType === 3 ? node.parentElement : node))?.closest('[data-t]') || ev.target.closest('[data-k]')?.querySelector('[data-t]');
    if (!host) return null;
    const k = host.closest('[data-k]').dataset.k; const text = hostText(host);
    let pos = 0;
    if (node && host.contains(node)) {
        const w = document.createTreeWalker(host, NodeFilter.SHOW_TEXT); let n;
        while ((n = w.nextNode())) { if (n === node) { pos += off; break; } pos += n.textContent.length; }
    }
    pos = Math.min(Math.max(0, pos), Math.max(0, text.length - 1));
    if (text[pos] === ' ' && pos > 0) pos--;
    let f = pos, t = pos; while (f > 0 && text[f - 1] !== ' ') f--; while (t < text.length && text[t] !== ' ') t++;
    const [s, a] = k.split(':').map(Number);
    return { s, a, f, t };
}

function el(tag, attrs = {}, kids = []) { const e = document.createElement(tag); for (const [k, v] of Object.entries(attrs)) { if (k === 'on') for (const [ev, fn] of Object.entries(v)) e.addEventListener(ev, fn); else if (k === 'text') e.textContent = v; else e.setAttribute(k, v); } for (const c of [].concat(kids)) if (c) e.append(c); return e; }

function bar() {
    if (H.bar) H.bar.remove();
    const b = el('div', { class: 'khota-hl-bar', role: 'toolbar', 'aria-label': 'علّم ولوّن' });
    const pill = (txt, on, fn, pressed) => el('button', { type: 'button', class: 'khota-hl-pill' + (pressed ? ' on' : ''), 'aria-pressed': pressed ? 'true' : 'false', text: txt, on: { click: fn } });
    b.append(
        el('span', { class: 'khota-hl-hint', text: H.write ? 'دوس على كلمة تعلّمها' : 'العلامات' }),
        pill('علاماتي', 0, () => { H.layers.me = !H.layers.me; layersChanged(); }, H.layers.me),
        pill('المجموعة', 0, () => { H.layers.g = !H.layers.g; layersChanged(); }, H.layers.g),
        el('button', { type: 'button', class: 'khota-hl-pill', text: 'اطبع', on: { click: () => window.print() } }),
        el('button', { type: 'button', class: 'khota-hl-pill khota-hl-done', text: 'خلاص', on: { click: () => toggle(false) } }),
    );
    document.body.append(b); H.bar = b;
}
function layersChanged() { try { localStorage.setItem(LAYERS, JSON.stringify(H.layers)); } catch (e) { /* */ } bar(); paintAll(); }

function closeSheet() { if (H.sheet) { H.sheet.remove(); H.sheet = null; } H.sel = null; paintAll(); }
function sheet(edit) {
    if (H.sheet) H.sheet.remove();
    const cur = edit || { c: +(localStorage.getItem('khota-hl-c') || 1), n: '', g: null };
    let color = cur.c, layer = cur.g || null;
    const sh = el('div', { class: 'khota-hl-sheet', role: 'dialog', 'aria-label': edit ? 'علامة' : 'لوّن' });
    if (edit && !edit.mine) {
        sh.append(el('div', { class: 'khota-hl-title', text: 'علامة ' + (edit.gn ? '«' + edit.gn + '»' : '') }), el('p', { class: 'khota-hl-note-view', text: edit.n || 'من غير ملاحظة' }),
            el('button', { type: 'button', class: 'khota-hl-btn ghost', text: 'تمام', on: { click: closeSheet } }));
        document.body.append(sh); H.sheet = sh; return;
    }
    const dots = el('div', { class: 'khota-hl-dots', role: 'radiogroup', 'aria-label': 'اللون' });
    Object.entries(COLORS).forEach(([c, name]) => {
        const d = el('button', { type: 'button', role: 'radio', class: 'khota-hl-dot khota-mk-' + c, 'aria-label': name, 'aria-checked': +c === color ? 'true' : 'false',
            on: { click: () => { color = +c; dots.querySelectorAll('button').forEach((x) => x.setAttribute('aria-checked', x === d ? 'true' : 'false')); } } });
        dots.append(d);
    });
    const note = el('input', { type: 'text', maxlength: '200', class: 'khota-hl-input', placeholder: 'ملاحظة قصيرة منك (اختياري)', 'aria-label': 'ملاحظة' }); note.value = cur.n || '';
    const kids = [el('div', { class: 'khota-hl-title', text: edit ? 'عدّل العلامة' : 'لوّن — ولو عايز كمّل لحد كلمة تانية' }), dots, note];
    if (H.share.length && !(edit && edit.mine && edit.g === undefined)) {
        const sel = el('select', { class: 'khota-hl-input', 'aria-label': 'مين يشوفها' });
        sel.append(el('option', { value: '', text: 'ليا بس' }));
        H.share.forEach((g) => sel.append(el('option', { value: String(g.id), text: 'لمجموعة «' + g.name + '» (طلابها يشوفوها)' })));
        sel.value = layer ? String(layer) : ''; sel.addEventListener('change', () => { layer = sel.value ? +sel.value : null; });
        kids.push(sel);
    }
    const row = el('div', { class: 'khota-hl-row' }, [
        el('button', { type: 'button', class: 'khota-hl-btn', text: 'احفظ', on: { click: () => commit(edit, color, note.value, layer) } }),
        edit ? el('button', { type: 'button', class: 'khota-hl-btn danger', text: 'امسح', on: { click: () => remove(edit) } }) : null,
        el('button', { type: 'button', class: 'khota-hl-btn ghost', text: 'إلغاء', on: { click: closeSheet } }),
    ]);
    kids.push(row); sh.append(...kids); document.body.append(sh); H.sheet = sh;
}

function commit(edit, c, n, g) {
    const base = edit || H.sel; if (!base) return;
    const it = { u: edit ? edit.u : window.khotaOutbox.uuid4(), s: base.s, af: base.af, cs: base.cs, at: base.at, ce: base.ce, c, n: (n || '').trim().slice(0, 200) || null, g: g || null, mine: true,
        gn: g ? (H.share.find((x) => x.id === g) || {}).name : null };
    H.items = H.items.filter((x) => x.u !== it.u).concat(it); save();
    try { localStorage.setItem('khota-hl-c', String(c)); } catch (e) { /* */ }
    window.khotaOutbox.queue('hl_save', it);
    closeSheet(); toast(navigator.onLine ? 'اتعلّمت ✓' : 'اتعلّمت ✓ — هتتحفظ لما النت يرجع');
}
function remove(h) { H.items = H.items.filter((x) => x.u !== h.u); save(); window.khotaOutbox.queue('hl_del', { u: h.u }); closeSheet(); toast('اتمسحت'); }

/** mark mode tap: an existing mark → edit / view; else select a word; a second tap extends the selection */
H.tap = (ev) => {
    const mk = ev.target.closest('[data-hl]');
    if (mk && !H.sel) { const h = H.items.find((x) => x.u === mk.dataset.hl); if (h) { sheet(h); return; } }
    if (!H.write) return;
    const w = wordAt(ev); if (!w) return;
    if (H.sel && H.sel.s === w.s) {
        const start = H.sel.af < w.a || (H.sel.af === w.a && H.sel.cs <= w.f); // tapped after the selection start → extend the end
        H.sel = start ? { s: w.s, af: H.sel.af, cs: H.sel.cs, at: w.a, ce: Math.max(w.t, H.sel.af === w.a ? H.sel.ce : 0) } : { s: w.s, af: w.a, cs: w.f, at: H.sel.at, ce: H.sel.ce };
        if (H.sel.at - H.sel.af >= 50) { toast('أقصى حاجة ٥٠ آية'); return; }
    } else H.sel = { s: w.s, af: w.a, cs: w.f, at: w.a, ce: w.t };
    paintAll(); if (!H.sheet || H.sheet.dataset.edit) sheet(null);
};

function toggle(on) {
    H.on = on === undefined ? !H.on : on;
    document.body.classList.toggle('khota-hl-on', H.on);
    if (H.on) { bar(); if (!H.write) toast('العلامات: علامات مجموعتك بس'); } else { if (H.bar) H.bar.remove(); H.bar = null; closeSheet(); }
}
window.khotaHlToggle = () => toggle();

async function load() {
    try { const c = JSON.parse(localStorage.getItem(KEY) || 'null'); if (c) Object.assign(H, { items: c.items || [], write: !!c.write, share: c.share || [] }); } catch (e) { /* */ }
    paintAll();
    if (!navigator.onLine) return;
    try {
        const r = await fetch('/hl', { credentials: 'same-origin', headers: { Accept: 'application/json' } }); if (!r.ok) return;
        const j = await r.json(); let items = j.items || [];
        // writes still waiting in the outbox stay on top of the server copy
        for (const q of await window.khotaOutbox.all().catch(() => [])) {
            if (q.type === 'hl_save') items = items.filter((x) => x.u !== q.body.u).concat(q.body);
            if (q.type === 'hl_del') items = items.filter((x) => x.u !== q.body.u);
        }
        Object.assign(H, { items, write: !!j.write, share: j.share || [], loaded: true }); save(); paintAll();
    } catch (e) { /* offline */ }
}

if (!H.started) {
    H.started = true;
    let t = 0; const later = () => { clearTimeout(t); t = setTimeout(paintAll, 30); };
    new MutationObserver((ms) => { if (ms.some((m) => [...m.addedNodes].some((n) => n.nodeType === 1 && (n.matches?.('[data-k],[data-t],[data-page]') || n.querySelector?.('[data-t]'))))) later(); })
        .observe(document.body, { childList: true, subtree: true });
    document.addEventListener('livewire:navigated', () => { if (document.querySelector('[data-khota-topbar]')) load(); else toggle(false); });
    load();
}
