// UPDATE-04 W7 «سمّع بصوتك» — record (opus/webm; mp4/aac on iOS) with a level meter, max 10 min, upload in 512 KB
// chunks (resumable: the server answers with its size, we continue from there), then poll until the automatic
// evaluation is ready → the review screen. The review screen (app/voice) is in the same module.
import { post, voiceSave, voiceAll, voiceRemove, status } from './offline-queue';

const AR = '٠١٢٣٤٥٦٧٨٩';
const ar = (n) => String(n).replace(/[0-9]/g, (d) => AR[d]);
const csrf = () => { const m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; };
const CHUNK = 512 * 1024;
const MAX_MS = 10 * 60 * 1000;

function pickMime() {
    const MR = window.MediaRecorder;
    if (!MR || !MR.isTypeSupported) return '';
    for (const t of ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/aac', 'audio/ogg;codecs=opus']) if (MR.isTypeSupported(t)) return t;
    return '';
}

/** start → resumable 512 KB chunks → finish; throws {net:true} on network trouble */
async function sendRecording(cfg, blob, onPct) {
    let r0;
    try { r0 = await post(cfg.startUrl, { items: cfg.items, mime: blob.type }); } catch (e) { e.net = true; throw e; }
    const j0 = await r0.json(); if (!r0.ok) throw new Error(j0.message || (j0.errors && Object.values(j0.errors)[0][0]) || 'start');
    const id = j0.id; let size = j0.size || 0; let tries = 0;
    while (size < blob.size) {
        const part = blob.slice(size, size + CHUNK);
        try {
            const r = await fetch(cfg.chunkUrl.replace('__ID__', id), { method: 'POST', credentials: 'same-origin', body: part,
                headers: { 'Content-Type': 'application/octet-stream', 'X-Offset': String(size), 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' } });
            const j = await r.json(); if (!r.ok) throw new Error(j.message || 'chunk');
            if (window.khotaCountUpload) window.khotaCountUpload(part.size + 500);
            size = j.size; tries = 0; if (onPct) onPct(Math.round(size / blob.size * 100));
        } catch (e) {
            if (++tries > 8) { e.net = true; throw e; }
            await new Promise((res) => setTimeout(res, Math.min(15000, 1000 * 2 ** tries))); // weak network: back off and resume
        }
    }
    const rf = await post(cfg.finishUrl.replace('__ID__', id), {});
    const jf = await rf.json(); if (!rf.ok) throw new Error((jf.errors && Object.values(jf.errors)[0][0]) || jf.message || 'finish');
    return { id, url: jf.url };
}
/** recordings kept on the phone → uploaded when there is internet (app start, «online», visible again) */
let sendingSaved = false;
async function sendSaved(force) {
    if (sendingSaved || !navigator.onLine) return;
    if (force !== true && window.khotaVoiceWifiOnly && window.khotaVoiceWifiOnly()) return; // W5: waits for Wi-Fi (or «ارفعه دلوقتي»)
    sendingSaved = true;
    try {
        for (const rec of await voiceAll()) {
            try {
                await sendRecording(rec.cfg, rec.blob);
                await voiceRemove(rec.id);
                window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'اترفع تسجيل التسميع اللي كان مستني النت — بيتحلل دلوقتي ✓' } }));
            } catch (e) { if (e.net || !navigator.onLine) break; await voiceRemove(rec.id); } // a rejected one (e.g. no consent) is dropped
        }
    } catch (e) { /* no idb */ }
    sendingSaved = false; status();
}
window.khotaVoiceSendSaved = sendSaved;
window.addEventListener('online', sendSaved);
window.addEventListener('khota-net', sendSaved); // connection type changed (mobile data → Wi-Fi)
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') sendSaved(); });
setTimeout(() => sendSaved(), 2500);

window.khotaVoice = (cfg) => ({
    cfg, st: 'idle', wifi: false, // idle | rec | up | wait | done | err | saved
    async sendNow() { this.wifi = false; this.st = 'up'; await sendSaved(true); const left = await voiceAll().catch(() => []); this.st = left.length ? 'saved' : 'idle'; },
    ms: 0, level: 0, pct: 0, msg: '', label: '', url: '', ahead: 0, eta: 0, waitT0: 0,
    left() { return Math.max(0, this.eta - Math.round((Date.now() - this.waitT0) / 1000)); },
    rec: null, chunks: [], stream: null, ctx: null, raf: 0, t0: 0, timer: 0,
    ar,
    supported() { return !!(navigator.mediaDevices && window.MediaRecorder); },
    clock() { const s = Math.floor(this.ms / 1000); return ar(Math.floor(s / 60)) + ':' + ar(String(s % 60).padStart(2, '0')); },
    async start() {
        this.msg = '';
        try {
            this.stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
        } catch (e) { this.msg = 'لازم تسمح بالمايك عشان نسجّل.'; return; }
        const mime = pickMime();
        this.rec = mime ? new MediaRecorder(this.stream, { mimeType: mime, audioBitsPerSecond: 32000 }) : new MediaRecorder(this.stream);
        this.chunks = [];
        this.rec.ondataavailable = (e) => { if (e.data && e.data.size) this.chunks.push(e.data); };
        this.rec.onstop = () => this.upload();
        this.rec.start(1000);
        // level meter (feature-detected)
        const AC = window.AudioContext || window.webkitAudioContext;
        if (AC) {
            this.ctx = new AC(); const src = this.ctx.createMediaStreamSource(this.stream); const an = this.ctx.createAnalyser(); an.fftSize = 512; src.connect(an);
            const buf = new Uint8Array(an.fftSize);
            const loop = () => { an.getByteTimeDomainData(buf); let s = 0; for (const v of buf) { const x = (v - 128) / 128; s += x * x; } this.level = Math.min(1, Math.sqrt(s / buf.length) * 4); this.raf = requestAnimationFrame(loop); };
            loop();
        }
        this.t0 = Date.now(); this.st = 'rec';
        this.timer = setInterval(() => { this.ms = Date.now() - this.t0; if (this.ms >= MAX_MS) this.stop(); }, 250);
    },
    stop() {
        if (this.st !== 'rec') return;
        clearInterval(this.timer); cancelAnimationFrame(this.raf);
        if (this.ctx) { try { this.ctx.close(); } catch (e) { /* ignore */ } }
        if (this.stream) this.stream.getTracks().forEach((t) => t.stop());
        this.st = 'up';
        this.rec.stop(); // → onstop → upload
    },
    async upload() {
        const blob = new Blob(this.chunks, { type: (this.rec && this.rec.mimeType) || 'audio/webm' });
        if (blob.size < 2000) { this.st = 'err'; this.msg = 'التسجيل قصير قوي — جرّب تاني.'; return; }
        // UPDATE-06 W3: no internet (or it drops) → the recording stays on THIS phone and uploads by itself later
        const keep = async () => {
            await voiceSave({ id: Date.now() + '-' + Math.random().toString(36).slice(2, 7), at: new Date().toISOString(), cfg: JSON.parse(JSON.stringify(this.cfg)), mime: blob.type, blob, ms: this.ms }).catch((e) => console.error('voice keep', e)); // a plain copy: an Alpine proxy cannot be stored
            status(); this.st = 'saved';
        };
        if (!navigator.onLine) { await keep(); return; }
        if (window.khotaVoiceWifiOnly && window.khotaVoiceWifiOnly()) { this.wifi = true; await keep(); return; } // W5 «توفير البيانات»: Wi-Fi only
        try {
            const r = await sendRecording(this.cfg, blob, (p) => { this.pct = p; });
            this.url = r.url; this.st = 'wait'; this.eta = Math.max(10, Math.round(this.ms / 1000 * 0.8) + 8); this.waitT0 = Date.now(); this.poll(this.cfg.statusUrl.replace('__ID__', r.id));
        } catch (e) {
            if (!navigator.onLine || String(e.message || e) === 'Failed to fetch' || e.net) { await keep(); return; }
            this.st = 'err'; this.msg = String(e.message || e);
        }
    },
    async poll(u) {
        for (;;) {
            await new Promise((res) => setTimeout(res, 3000));
            try {
                const j = await (await fetch(u, { credentials: 'same-origin', headers: { Accept: 'application/json' } })).json();
                this.label = j.label; this.ahead = j.ahead || 0;
                if (['done', 'needs_review', 'reviewed', 'failed'].includes(j.status)) {
                    this.st = j.status === 'failed' ? 'err' : 'done';
                    if (j.status === 'failed') { this.msg = this.cfg.kid ? 'محصلش — جرّب تسجّل تاني.' : 'فشل التحليل — جرّب تاني من «تسميعاتي السابقة».'; return; }
                    if (this.cfg.kid) return; // UPDATE-08 W4: the child's recording went to the adult — no result screen for the child
                    window.location = j.url; // UPDATE-05 W3: the result opens by itself
                    return;
                }
            } catch (e) { /* keep polling */ }
        }
    },
});

// ---------- review screen
window.khotaVoiceReview = (cfg) => ({
    cfg, words: cfg.words.map((w) => Object.assign({}, w, { o: null })), taj: (cfg.tajweed || []).slice(), sel: -1, adj: null, busy: false, msg: '', saved: false,
    ar(n) { return String(Math.round(n * 100) / 100).replace('.', '٫').replace(/[0-9]/g, (d) => AR[d]); },
    verdict(w) { return w.o || (w.v === 'ok' && w.hes ? 'hesitate' : w.v); },
    color(w) { return ({ ok: '', unsure: 'bg-gold-soft', hesitate: 'bg-gold-soft underline decoration-dotted', missed: 'bg-red-soft line-through', wrong: 'bg-red-soft' })[this.verdict(w)] || ''; },
    tap(i) { this.sel = i; const w = this.words[i]; const a = this.$refs.audio; if (a && w.t0 !== null) { a.currentTime = Math.max(0, w.t0 / 1000 - 0.3); a.play().catch(() => {}); } },
    set(v) { if (this.sel < 0) return; this.words[this.sel].o = v; this.saved = false; },
    addTaj(t) { if (this.sel < 0) return; this.taj.push({ i: this.sel, type_id: t.id, n: t.n }); this.saved = false; },
    tajOf(i) { return this.taj.filter((t) => t.i === i); },
    // same scoring as manual tasmee: a run of missed/wrong = one «نسيان», each hesitation = one «تردد», tajweed by type cost
    auto() {
        let cost = 0, run = false;
        this.words.forEach((w) => { const v = this.verdict(w); const bad = v === 'missed' || v === 'wrong'; if (bad && !run) cost += this.cfg.costs.forget; run = bad; if (v === 'hesitate') cost += this.cfg.costs.hesitate; });
        this.taj.forEach((t) => { const ty = this.cfg.types.find((x) => x.id === t.type_id); cost += ty ? ty.c : 0; });
        return Math.max(0, 10 - cost);
    },
    score() { return this.adj === null ? this.auto() : this.adj; },
    grade(s) { const g = this.cfg.grades.find((x) => s + 1e-9 >= x[1]); return g ? g[0] : ''; },
    step(d) { this.adj = Math.max(0, Math.min(10, Math.round(((this.adj === null ? this.auto() : this.adj) + d) * 4) / 4)); this.saved = false; },
    async save() {
        this.busy = true; this.msg = '';
        const verdicts = {}; this.words.forEach((w) => { if (w.o) verdicts[w.i] = w.o; });
        const r = await post(this.cfg.saveUrl, { verdicts, tajweed: this.taj.map((t) => ({ i: t.i, type_id: t.type_id })), final: this.adj });
        const j = await r.json().catch(() => ({}));
        this.busy = false;
        if (!r.ok) { this.msg = (j.errors && Object.values(j.errors)[0][0]) || j.message || 'حصلت مشكلة'; return; }
        this.saved = true;
    },
});
