// The Mushaf reader's Alpine state (UPDATE-06 W4: moved out of the page — it was ~10 KB of inline code re-sent with EVERY
// Mushaf page view; now it is part of the cached app bundle). cfg = { childId, auth, public, fromLink } — must be the same on every render.
window.khotaMushaf = (cfg) => ({
        sel: null, pick: false, q: '', zoom: +(localStorage.getItem('khota-mz') || 0), x0: 0, y0: 0,
        wide: false, singleFs: 0, ro: null, fsOpen: false, navOpen: false, navTab: 'surah', immersive: false,
        // UPDATE-04 W1: S (0) = the page fits the screen; M/L/XL (1–3) = bigger text in «قراءة متصلة» (the card grows, never overflows)
        sizes: ['ص', 'م', 'ك', 'ك+'],
        // UPDATE-05-ADD1: free listening + search for everyone (never tied to a plan / goal / tasmee)
        srOpen: false, srQ: '', srBusy: false, srRes: null, srP: 1,
        childId: cfg.childId,
        listen(d) { window.dispatchEvent(new CustomEvent('khota-play', { detail: Object.assign({ child: this.childId }, d) })) },
        playPage() {
            if (this.$store.player && this.$store.player.on) { this.$store.player.toggle(); return }
            const el = document.querySelector('[data-page] [data-k]'); if (!el) return; const [s, a] = el.dataset.k.split(':');
            this.listen({ surah: +s, from: +a });
        },
        playJuz(ranges) { const [f, ...rest] = ranges; this.listen({ surah: f[0], from: f[1], to: f[2], chain: rest.map((r) => ({ surah: r[0], from: r[1], to: r[2] })) }) },
        search(more) {
            const q = this.srQ.trim(); if (!q) { this.srRes = null; return }
            this.srP = more ? this.srP + 1 : 1; this.srBusy = true;
            fetch('/quran-search?q=' + encodeURIComponent(q) + '&p=' + this.srP, { headers: { Accept: 'application/json' } }).then((r) => r.json()).then((j) => {
                this.srRes = more && this.srRes ? Object.assign(j, { items: this.srRes.items.concat(j.items) }) : j; this.srBusy = false;
            }).catch(() => { this.srBusy = false });
        },
        goNav(n) { this.srOpen = false; if (n.type === 'page') this.manual(() => this.$wire.goPage(n.page)); else if (n.type === 'juz') this.manual(() => this.$wire.goJuz(n.juz)); else if (n.type === 'surah') this.manual(() => this.$wire.goSurah(n.s)); else this.manual(() => this.$wire.goAyah(n.s, n.a)) },
        copyRef(t) { try { navigator.clipboard.writeText(t).then(() => window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'اتنسخ: ' + t } }))) } catch (e) {} },
        // UPDATE-05 W4: ONE page per screen always; «قراءة متصلة» (pages one after another) is a separate option, OFF by default
        flowOpt: (() => { try { return localStorage.getItem('khota-flowopt') === '1' } catch (e) { return false } })(),
        toggleFlowOpt() { this.flowOpt = !this.flowOpt; try { localStorage.setItem('khota-flowopt', this.flowOpt ? '1' : '0') } catch (e) {} this.$wire.setFlow(this.flowOpt); this.$nextTick(() => this.fit()) },
        /** justified on BOTH edges; the last line too when it is well filled and the page does not end a surah */
        justifyLast() {
            document.querySelectorAll('.khota-flow').forEach((el) => {
                if (el.style.textAlignLast) el.style.textAlignLast = ''; // fresh nodes: nothing to reset (no extra layout)
                if (el.dataset.end === '1') return;
                const ks = el.querySelectorAll('[data-k]'); const last = ks[ks.length - 1]; if (!last) return;
                const rs = last.getClientRects(); const lr = rs[rs.length - 1]; const cr = el.getBoundingClientRect();
                if (lr && cr.width && (cr.right - lr.left) / cr.width > 0.6) el.style.textAlignLast = 'justify';
            });
        },
        toggleImmersive(e) { if (e.target.closest('[data-k], button, a, input, select')) return; this.immersive = !this.immersive; document.body.classList.toggle('khota-immersive', this.immersive) },
        // UPDATE-03 W2: the spread depends on the READING AREA's own width (ResizeObserver, Chrome 64+), never the viewport
        watchArea() {
            const area = this.$el; // the component root is stable across page flips and spans the reading column
            const apply = (w) => {
                this.wide = w >= 900;
                let want = this.$wire.spreadPref; try { if (!cfg.auth) want = localStorage.getItem('khota-spread') === '1' } catch (e) {}
                const on = this.wide && want;
                if (on !== this.$wire.spread) this.$wire.setSpread(on); else this.$nextTick(() => this.fit());
            };
            if (window.ResizeObserver) { this.ro = new ResizeObserver((es) => apply(es[0].contentRect.width)); this.ro.observe(area) } else apply(0); // no RO → single page
        },
        // UPDATE-03 W3: a guest's last page lives in the browser (no server writes); a deep link wins
        restoreLast() {
            if (!cfg.public || cfg.fromLink) return;
            try { const l = +localStorage.getItem('khota-pm-last'); if (l > 1 && l !== this.$wire.page) this.$wire.goPage(l) } catch (e) {}
        },
        saveLast(p) { try { localStorage.setItem('khota-pm-last', p) } catch (e) {} },
        toggleSpread() {
            const on = !this.$wire.spread;
            try { localStorage.setItem('khota-spread', on ? '1' : '0') } catch (e) {}
            this.$wire.setSpread(on, true);
        },
        playing() { return this.$store.player && this.$store.player.on && this.$store.player.playing },
        /** UPDATE-08 W0: opened «at» a range — show it (marked server-side), bring it into view, and play it with the repeat sheet open */
        deepLink(h) {
            if (!h) return;
            setTimeout(() => {
                const el = document.querySelector('.khota-hl-range');
                if (el) el.scrollIntoView({ block: 'center' });
                if (h.play) this.listen({ surah: h.s, from: h.from, to: h.to, wf: h.wf, wt: h.wt, sheet: true, preset: h.each ? { each: h.each, pause: 1 } : undefined });
            }, 350);
        },
        manual(fn) { if (this.playing()) this.$store.player.follow = false; fn() },
        // UPDATE-06 W4: INSTANT flip — the neighbour pages' HTML is kept in the browser (fetched once, in the background,
        // AFTER a flip) and swapped in locally: a flip is 0 requests and no server render. Spread / continuous → server.
        cur: { p: 0, n: 1, names: '', s: 0, a: 1 }, // read from the page cards (x-data must not change between renders)
        pc() { const k = 'c' + (this.childId || 0) + (this.$wire.overlay ? 'o' : ''); window.__khotaPg = window.__khotaPg || {}; return (window.__khotaPg[k] = window.__khotaPg[k] || new Map()) },
        readCur() { const cards = this.$refs.pages ? this.$refs.pages.querySelectorAll('[data-page]') : []; if (!cards.length) return; const c = cards[0].dataset; this.cur = { p: +c.page, n: cards.length, names: c.names, s: +c.s, a: +c.a } },
        flip(dir) {
            if (this.$wire.spread || this.$wire.flow) { this.$wire.flip(dir); return }
            const n = this.cur.p + dir; if (n < 1 || n > 604) return;
            const h = this.pc().get(n);
            if (h) { this.swap(n, h); return }
            if (navigator.onLine) { this.$wire.flip(dir); return } // not fetched yet → the normal way
            // UPDATE-06 W6: no internet → the pages kept on this phone (prefetched earlier, Cache Storage)
            this.fromStore(n).then((x) => { if (x) { this.pc().set(n, x); this.swap(n, x) } else window.dispatchEvent(new CustomEvent('toast', { detail: { msg: 'الصفحة دي مش متحمّلة على الجهاز — محتاج نت' } })) });
        },
        swap(n, h) {
            const box = this.$refs.pages;
            if (this.cur.p && !this.pc().has(this.cur.p)) this.pc().set(this.cur.p, box.innerHTML); // flipping back = local too
            box.innerHTML = h; this.sel = null;
            if (document.documentElement.dataset.lite !== '1' && box.firstElementChild) box.firstElementChild.classList.add('khota-flip-in'); // a fresh element animates without a forced re-layout
            this.readCur(); this.$wire.$set('page', n, false); // the server learns it with the next request (or the background prefetch)
            try { const u = new URL(location.href); if (/^\/mushaf\/\d+$/.test(u.pathname)) u.pathname = '/mushaf/' + n; else u.searchParams.set('page', n); history.replaceState(history.state, '', u) } catch (e) {}
            this.fast = true; this.fit(); if (this.$store.player && this.$store.player.on) this.$store.player.remark();
            this.flipped = true; this.prefetch();
        },
        pfT: 0, flipped: false, avail: 0, availK: '', fast: false,
        // pages are also kept on the phone for offline flips (one small HTML card each; the current child's colours)
        pkey(n) { return '/__mushaf/' + (this.childId || 0) + (this.$wire.overlay ? 'o' : '') + '/' + n },
        keep(n, h) { if (window.caches) caches.open('khota-mushaf-v1').then((c) => c.put(this.pkey(n), new Response(h, { headers: { 'Content-Type': 'text/html' } }))).catch(() => {}) },
        fromStore(n) { return window.caches ? caches.open('khota-mushaf-v1').then((c) => c.match(this.pkey(n))).then((r) => (r ? r.text() : null)).catch(() => null) : Promise.resolve(null) },
        prefetch() {
            clearTimeout(this.pfT);
            this.pfT = setTimeout(() => {
                if (this.$wire.spread || this.$wire.flow || !navigator.onLine) return;
                const p = this.cur.p, m = this.pc(); const ds = window.khotaDataSaver && window.khotaDataSaver();
                // the first time only the NEXT page (reading forward); after a flip the neighbours in both directions
                const want = (!this.flipped ? [p + 1] : ds ? [p + 1, p - 1] : [p + 1, p - 1, p + 2]).filter((x) => x >= 1 && x <= 604 && !m.has(x));
                if (!want.length && p === this.$wire.page) return;
                this.$wire.pagesHtml(p, want).then((r) => { for (const k in (r || {})) { m.set(+k, r[k]); this.keep(+k, r[k]) } if (m.size > 14) for (const k of [...m.keys()]) if (Math.abs(k - this.cur.p) > 4) m.delete(k) }).catch(() => {});
            }, 700);
        },
        fit() {
            const el = this.$refs.pages; if (!el) return;
            el.style.maxHeight = '';
            if (this.zoom > 0 || this.$wire.spread) { // bigger text / spread: the card grows with the text — never overflow, never inner scroll
                const base = this.singleFs || +(localStorage.getItem('khota-mfs') || 24);
                el.style.fontSize = (base + (this.zoom > 0 ? 4 + this.zoom * 4 : 0)) + 'px';
                this.$nextTick(() => this.justifyLast());
                return;
            }
            // UPDATE-06 W4: the free height only changes with the window → measured once per size (a local flip = ONE layout)
            const wk = window.innerWidth + 'x' + window.innerHeight;
            if (!this.availK || this.availK !== wk || !this.fast) { this.avail = Math.max(320, window.innerHeight - el.getBoundingClientRect().top - (window.innerWidth >= 600 ? 124 : 132)); this.availK = wk }
            const avail = this.avail; this.fast = false;
            // UPDATE-06 W1: each try is a full re-layout of shaped Arabic text (a long task on a slow phone) → try the last size
            // first (neighbour pages: 2 layouts), else a binary search (≤ 5) instead of up to 15 linear steps
            const fits = (f) => { if (el.style.fontSize !== f + 'px') el.style.fontSize = f + 'px'; return el.scrollHeight <= avail };
            let lo = 15, hi = 30, fs = 15; const c = +(localStorage.getItem('khota-mfs') || 0);
            // UPDATE-06 W4: the last size fits with less than ~1.5 lines to spare → keep it (ONE layout per flip)
            if (c >= lo && c <= hi && fits(c) && (c === hi || avail - el.scrollHeight < c * 3.4 || !fits(c + 1))) fs = c;
            else { while (lo <= hi) { const m = (lo + hi) >> 1; if (fits(m)) { fs = m; lo = m + 1 } else hi = m - 1 } }
            if (el.style.fontSize !== fs + 'px') el.style.fontSize = fs + 'px';
            this.singleFs = fs; try { localStorage.setItem('khota-mfs', fs) } catch (e) {}
            this.justifyLast();
        },
        setZoom(d, abs) {
            const z = Math.max(0, Math.min(3, abs === undefined ? this.zoom + d : abs));
            const was = this.zoom; this.zoom = z; localStorage.setItem('khota-mz', z);
            this.$nextTick(() => this.fit())
        },
        follow(k) {
            if (!this.$store.player || !this.$store.player.follow || !k) return;
            if (!document.querySelector('[data-k="' + k + '"]')) { const [s, a] = k.split(':'); this.$wire.goAyah(+s, +a) }
        },
        back() { this.$store.player.follow = true; this.follow(this.$store.player.current()); const el = document.querySelector('.khota-playing'); if (el) el.scrollIntoView({ block: 'center' }) },
});
