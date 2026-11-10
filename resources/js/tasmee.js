// تسميع client (prototype tab "تسميع"). Registers window.khotaTasmee before Alpine starts.
import { enqueue, post, flush } from './offline-queue';

const AR = '٠١٢٣٤٥٦٧٨٩';
const ar = (n) => String(Math.round(n * 100) / 100).replace('.', '٫').replace(/[0-9]/g, (d) => AR[d]);
function uuid() {
    if (window.crypto && crypto.getRandomValues) {
        const b = crypto.getRandomValues(new Uint8Array(16)); b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
        const h = Array.from(b, (x) => x.toString(16).padStart(2, '0')).join('');
        return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
    }
    return 'xxxxxxxx-xxxx-4xxx-8xxx-xxxxxxxxxxxx'.replace(/x/g, () => ((Math.random() * 16) | 0).toString(16));
}

window.khotaTasmee = (cfg) => ({
    cfg, sel: -1, errs: [], adj: 0, reason: '', note: '', notes: '', kind: cfg.kind || 'new',
    expanded: -1, word: null, saved: null, busy: false, queued: false, msg: '', uuid: uuid(),
    ar,
    total() { return this.errs.reduce((a, e) => a + e.c, 0); },
    auto() { return Math.max(0, 10 - this.total()); },
    score() { return Math.max(0, Math.min(10, this.auto() + this.adj)); },
    grade(s) { const g = this.cfg.grades.find((x) => s + 1e-9 >= x[1]); return g ? g[0] : ''; },
    badge() { const s = this.score(); return s >= 9 ? '#1E6B47' : (s >= 7.5 ? '#8A5A0B' : '#B4310A'); },
    errsOf(i) { return this.errs.filter((e) => e.b === i); },
    pick(i) { this.sel = i; this.saved = null; this.msg = ''; if (this.expanded !== i) { this.expanded = -1; this.word = null; } },
    longPress(i) { this.sel = i; this.expanded = this.expanded === i ? -1 : i; this.word = null; },
    pickWord(i, k) { this.sel = i; this.word = k; },
    add(t) {
        const i = this.sel < 0 ? 0 : this.sel; const b = this.cfg.blocks[i];
        // a part block always carries a word (its first word unless a word was picked) — every error has a part
        const w = this.word !== null ? b.wf + this.word : (b.part ? b.wf : null);
        this.errs.push({ b: i, a: b.a, w, t: t.id, c: t.c, n: t.n, col: t.col });
        this.sel = i; this.saved = null; this.msg = '';
        if (navigator.vibrate) { try { navigator.vibrate(15); } catch (e) { /* ignore */ } }
    },
    wordHas(i, k) { const b = this.cfg.blocks[i]; return this.errs.find((e) => e.b === i && e.w === b.wf + k); },
    undo() { this.errs.pop(); this.saved = null; },
    step(d) {
        const lim = this.cfg.limit; let v = Math.round((this.adj + d) * 4) / 4;
        if (lim !== null) v = Math.max(-lim, Math.min(lim, v));
        if (this.auto() + v > 10) v = 10 - this.auto();
        if (this.auto() + v < 0) v = -this.auto();
        this.adj = v; if (this.saved) this.adjustSaved();
    },
    resetAdj() { this.adj = 0; this.reason = ''; if (this.saved) this.adjustSaved(); },
    adjLabel() { return this.adj === 0 ? 'بدون تعديل' : (this.adj > 0 ? '+' : '−') + ar(Math.abs(this.adj)); },
    body() {
        const last = this.cfg.blocks[this.cfg.blocks.length - 1];
        const first = this.cfg.blocks[0];
        return {
            kind: this.kind, surah: this.cfg.surah, ayah_from: first.a, word_from: first.wf, ayah_to: last.a, word_to: last.wt,
            errors: this.errs.map((e) => ({ ayah: e.a, word: e.w, type_id: e.t })),
            final_score: this.adj !== 0 ? this.score() : null, adjust_reason: this.adj !== 0 ? this.reason || null : null,
            adjust_note: this.adj !== 0 ? this.note || null : null, notes: this.notes || null,
            offline_uuid: this.uuid, recorded_at: new Date().toISOString(), recording_id: this.cfg.recording || null,
        };
    },
    async save() {
        if (this.busy) return; this.busy = true; this.msg = '';
        const body = this.body();
        try {
            if (!navigator.onLine) throw new TypeError('offline');
            const r = await post(this.cfg.saveUrl, body);
            const j = await r.json().catch(() => ({}));
            if (!r.ok) { this.msg = (j.errors && Object.values(j.errors)[0][0]) || j.message || 'حصلت مشكلة، جرب تاني.'; this.busy = false; return; }
            this.saved = j; this.queued = false;
        } catch (e) {
            await enqueue({ uuid: this.uuid, url: this.cfg.saveUrl, body }).catch(() => {});
            this.queued = true; this.saved = { queued: true };
        }
        this.busy = false;
    },
    async adjustSaved() {
        if (!this.saved || !this.saved.id) return;
        const r = await post(this.cfg.adjustUrl.replace('__ID__', this.saved.id), { final_score: this.score(), reason: this.reason || null, note: this.note || null }).catch(() => null);
        if (r && !r.ok) { const j = await r.json().catch(() => ({})); this.msg = (j.errors && Object.values(j.errors)[0][0]) || 'التعديل مش مسموح.'; }
        else if (r) { this.saved = await r.json(); }
    },
    again() { this.errs = []; this.adj = 0; this.reason = ''; this.note = ''; this.notes = ''; this.saved = null; this.queued = false; this.sel = -1; this.uuid = uuid(); flush(); },
});
