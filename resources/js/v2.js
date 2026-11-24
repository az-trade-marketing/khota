// UPDATE-09 «خُطى v2»: the guided session (اسمع · احفظ · سمّع → النتيجة) and the schedule editor. Small on purpose (in the main bundle,
// cached by the SW → works offline). Writes go through the outbox (offline_uuid / /sync), never lost without internet.
import { Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { enqueue, post, flush, uuid4, queue } from './offline-queue';

const AR = '٠١٢٣٤٥٦٧٨٩';
const ar = (n) => String(n).replace(/[0-9]/g, (d) => AR[d]);
const toast = (msg) => window.dispatchEvent(new CustomEvent('toast', { detail: { msg } }));

Alpine.data('khotaSession', (cfg) => ({
    cfg,
    steps: cfg.review ? ['listen', 'recite'] : ['listen', 'memorise', 'recite'],
    labels: { listen: 'اسمع', memorise: 'احفظ', recite: 'سمّع' },
    step: 'listen', rep: 3, hide: true, peek: {}, marks: [], rating: 'excellent', adj: null,
    busy: false, saved: false, msg: '', err: false, uuid: uuid4(),
    init() {
        try { const r = Number(localStorage.getItem('khota-v2-rep')); if ([1, 3, 7].includes(r)) this.rep = r; } catch (e) { /* ignore */ }
        if (this.cfg.start && this.steps.concat(['result']).includes(this.cfg.start)) this.step = this.cfg.start;
        this.$watch('step', (s) => { this.paint(); if (s !== 'listen') this.stopAudio(); window.scrollTo(0, 0); });
        this.$watch('hide', () => this.paint());
        this.paint();
    },
    idx(s) { return s === 'result' ? 9 : this.steps.indexOf(s); },
    next() { const i = this.steps.indexOf(this.step); this.step = this.steps[i + 1] || 'result'; },
    // ---- listen (the existing «كرّر واحفظ» engine + background-playback rules)
    setRep(n) { this.rep = n; try { localStorage.setItem('khota-v2-rep', String(n)); } catch (e) { /* ignore */ } if (this.playing()) this.start(); },
    playing() { const p = Alpine.store('player'); return !!(p && p.on && (p.playing || p.loading)); },
    start() {
        const p = Alpine.store('player'); if (!p) return;
        p.start({ surah: this.cfg.surah, from: this.cfg.from, to: this.cfg.to, child: this.cfg.child, sheet: false, preset: { range: this.rep, each: 1 } });
    },
    play() { const p = Alpine.store('player'); if (!p) return; if (p.on && p.m && p.m.surah === this.cfg.surah) p.toggle(); else this.start(); },
    stopAudio() { const p = Alpine.store('player'); if (p && p.on) p.close(); },
    // ---- the words on the page: hide (memorise) / mark (recite)
    tapText(e) {
        const w = e.target.closest('[data-w].v2-w'); const mk = e.target.closest('[data-mark]');
        if (this.step === 'memorise' && this.hide) {
            if (mk) { const a = mk.dataset.mark; document.querySelectorAll(`[data-w^="${a}:"]`).forEach((x) => { this.peek[x.dataset.w] = 1; }); this.paint(); return; }
            if (w) { this.peek[w.dataset.w] = 1; this.paint(); }
            return;
        }
        if (this.step !== 'recite' || !w) return;
        const [a, n] = w.dataset.w.split(':').map(Number);
        const i = this.marks.findIndex((m) => m.a === a && m.w === n);
        if (i >= 0) this.marks.splice(i, 1); else this.marks.push({ a, w: n, t: this.cfg.forget });
        this.rating = this.suggest(); this.paint();
    },
    undo() { this.marks.pop(); this.rating = this.suggest(); this.paint(); },
    paint() {
        const hiding = this.step === 'memorise' && this.hide; const on = new Set(this.marks.map((m) => m.a + ':' + m.w));
        document.querySelectorAll('[data-w].v2-w').forEach((el) => {
            el.classList.toggle('v2-hid', hiding && !this.peek[el.dataset.w]);
            el.classList.toggle('v2-err', on.has(el.dataset.w) && this.step !== 'memorise');
        });
    },
    // ---- score (§5.2) and the three answers (config v2)
    cost() { return this.marks.reduce((s, m) => s + ((this.cfg.types.find((t) => t.id === m.t) || { c: 1 }).c), 0); },
    auto() { return Math.max(0, Math.round((10 - this.cost()) * 100) / 100); },
    suggest() {
        const n = this.marks.length; if (!n) return 'excellent';
        const blocks = Math.max(1, Math.round(this.cfg.ayat / 3));
        return n <= this.cfg.goodPer3 * blocks ? 'good' : 'again';
    },
    banded() { const [lo, hi] = this.cfg.bands[this.rating]; return Math.min(hi, Math.max(lo, this.auto())); },
    finalScore() { return this.adj !== null ? this.adj : this.banded(); },
    step25(d) { this.adj = Math.max(0, Math.min(10, Math.round((this.finalScore() + d * 0.25) * 4) / 4)); },
    marksText() { const n = this.marks.length; return n === 0 ? 'من غير ولا غلطة' : (n === 1 ? 'غلطة واحدة' : (n === 2 ? 'غلطتين' : ar(n) + (n <= 10 ? ' غلطات' : ' غلطة'))); },
    hint() {
        const w = { excellent: '«ممتاز»', good: '«كويس»', again: '«يعيده بكرة»' }[this.suggest()];
        return 'اخترنالك ' + w + ' عشان فيه ' + this.marksText() + ' — غيّرها لو شايف غير كده.';
    },
    finish() { this.next(); },
    // ---- save: the existing tasmee endpoint (server computes the final score from the answer)
    async save() {
        if (this.busy || this.saved) return;
        this.busy = true; this.msg = ''; this.err = false;
        if (!this.cfg.teach) { // the halaqa teacher scores it — here we only mark the step done
            await queue('mark', { child: this.cfg.child, day: this.cfg.day, kind: this.cfg.kind });
            this.saved = true; this.busy = false; this.msg = this.cfg.kid ? 'برافو! ✓ — مستني بابا أو ماما يأكّدوا' : 'اتعلّم إنه خلص ✓'; return;
        }
        const body = {
            kind: this.cfg.kind, surah: this.cfg.surah, ayah_from: this.cfg.from, word_from: this.cfg.wf, ayah_to: this.cfg.to, word_to: this.cfg.wt,
            errors: this.marks.map((m) => ({ ayah: m.a, word: m.w, type_id: m.t || this.cfg.forget })),
            offline_uuid: this.uuid, recorded_at: new Date().toISOString(), session: 1,
        };
        if (this.cfg.teacherMode && this.adj !== null) body.final_score = this.adj; else body.rating = this.rating;
        try {
            const r = await post(this.cfg.saveUrl, body);
            if (r.ok) { this.saved = true; this.msg = 'اتحفظ ✓'; }
            else if (r.status === 422) { const j = await r.json().catch(() => ({})); this.err = true; this.msg = (j && j.message) || 'فيه حاجة مش مظبوطة'; }
            else throw new Error('net');
        } catch (e) {
            await enqueue({ uuid: this.uuid, url: this.cfg.saveUrl, body }).catch(() => {});
            this.saved = true; this.msg = 'اتحفظ على الموبايل ✓ — هيتبعت لوحده أول ما النت يرجع'; setTimeout(flush, 1500);
        }
        this.busy = false;
    },
}));

// ------------------------------------------------------------------ «الجدول» (W3)
Alpine.data('khotaSchedule', (cfg) => ({
    cfg, open: false, d: null, to: 0, more: false, surah: 0, busy: false, undo: null, undoT: null, finish: cfg.finish, rows: cfg.rows,
    pick(key) {
        const r = this.rows[key]; if (!r || !this.cfg.canEdit || r.past) return;
        this.d = r; this.to = r.new ? r.new.to : 0; this.more = false; this.surah = 0; this.open = true;
    },
    count() { return this.d && this.d.new ? Math.max(1, this.to - this.d.new.from + 1) : 0; },
    plus() { if (this.d.new && this.to < this.d.new.max) this.to++; },
    minus() { if (this.d.new && this.to > this.d.new.from) this.to--; },
    async send(action, extra = {}) {
        if (this.busy) return; this.busy = true;
        const body = Object.assign({ child: this.cfg.child, day: this.d.date, action }, extra);
        let ok = false, j = null;
        try {
            const r = await post(this.cfg.editUrl, body);
            if (r.ok) { j = await r.json(); ok = true; }
            else if (r.status === 403 || r.status === 422) { toast('مش مسموح التعديل ده'); this.busy = false; return; }
        } catch (e) { /* offline → outbox */ }
        const day = this.d.date; const label = { custom: 'اتغيّر الحفظ', off: 'بقى إجازة', review: 'بقى مراجعة بس', postpone: 'اتأجّل يوم', surah: 'اتبدّلت السورة', clear: 'رجع زي ما كان' }[action] || 'اتعدّل';
        if (!ok) { await queue('sched', body); toast('اتحفظ على الموبايل ✓ — هيتبعت أول ما النت يرجع'); }
        this.open = false; this.busy = false;
        if (ok) {
            this.undo = { day, before: j.before, label };
            clearTimeout(this.undoT); this.undoT = setTimeout(() => { this.undo = null; }, this.cfg.undoSec * 1000);
            // the following days re-flow on the server: reload the week (cached page refreshed)
            if (window.Livewire && Livewire.navigate) Livewire.navigate(location.href); else location.reload();
            try { sessionStorage.setItem('khota-sched-undo', JSON.stringify({ day, before: j.before, label, until: Date.now() + this.cfg.undoSec * 1000 })); } catch (e) { /* ignore */ }
        }
    },
    save() {
        if (this.more && this.surah) return this.send('surah', { surah: this.surah });
        if (this.d.new && this.to !== this.d.new.to) return this.send('custom', { to_ayah: this.to, surah: this.d.new.s });
        this.open = false;
    },
    initUndo() {
        try {
            const u = JSON.parse(sessionStorage.getItem('khota-sched-undo') || 'null');
            if (u && u.until > Date.now()) { this.undo = u; this.undoT = setTimeout(() => { this.undo = null; sessionStorage.removeItem('khota-sched-undo'); }, u.until - Date.now()); }
        } catch (e) { /* ignore */ }
    },
    async doUndo() {
        const u = this.undo; if (!u) return; this.undo = null; sessionStorage.removeItem('khota-sched-undo');
        try { const r = await post(this.cfg.editUrl, { day: u.day, action: 'restore', before: u.before }); if (!r.ok) throw new Error('x'); }
        catch (e) { await queue('sched', { child: this.cfg.child, day: u.day, action: 'restore', before: u.before }); }
        if (window.Livewire && Livewire.navigate) Livewire.navigate(location.href); else location.reload();
    },
}));

// ------------------------------------------------------------------ W5: «≈ 45 م.ب» before a download (the reciter + quality this device uses)
window.khotaSizeLabel = async (q) => {
    try {
        const r = await fetch('/audio-sizes?' + q, { credentials: 'same-origin' }); if (!r.ok) return '';
        const j = await r.json(); let slug = null; try { slug = localStorage.getItem('khota-reciter'); } catch (e) { /* ignore */ }
        const v = j.sizes[slug] || j.sizes[j.def] || Object.values(j.sizes)[0]; if (!v) return '';
        // eslint-disable-next-line compat/compat
        const c = navigator.connection || {};
        const low = document.documentElement.dataset.lite === '1' || c.saveData || (window.khotaDataSaver && window.khotaDataSaver());
        const mb = (low ? v[0] : v[1]) / 1048576;
        return '≈ ' + ar(mb >= 10 ? Math.round(mb) : Math.round(mb * 10) / 10).replace('.', '٫') + ' م.ب';
    } catch (e) { return ''; }
};
// only when the label scrolls into view (no extra request on page load — perf gate counts requests)
window.khotaSizeSeen = (el, q, done) => {
    if (!('IntersectionObserver' in window)) return;
    const io = new IntersectionObserver((es) => { if (es.some((e) => e.isIntersecting)) { window.khotaSizeLabel(q()).then(done); } });
    io.observe(el);
};
