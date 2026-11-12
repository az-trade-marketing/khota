// «كرّر واحفظ» play order — pure function (AUDIO.md §5). ayat: [{a, d, t}] (d = duration ms, t = [[word,start,end,cs,ce]...]).
// s: {each, range, pause (factor of the item's duration — «قد طول الآية»), psec (UPDATE-04 W3: pause in SECONDS; wins when not null), cumulative, part: {wf, wt} | null}. null/0 counts → 1 (player loops for ∞).
export function buildQueue(ayat, s) {
    const each = Math.max(1, s.each || 1), range = Math.max(1, s.range || 1), f = s.pause || 0;
    const sec = s.psec === null || s.psec === undefined ? null : Math.max(0, Math.min(120, +s.psec || 0));
    const item = (x) => {
        let from = null, to = null, d = x.d;
        if (s.part && x.t) {
            const a = x.t.find((w) => w[0] === s.part.wf), b = x.t.filter((w) => w[0] === s.part.wt).pop();
            if (a && b) { from = a[1]; to = b[2]; d = to - from; }
        }
        return { a: x.a, from, to, pause: Math.min(120000, sec === null ? Math.round(f * d) : sec * 1000) };
    };
    const out = [];
    const list = s.part ? ayat.slice(0, 1) : ayat;
    for (let r = 0; r < range; r++) {
        if (s.cumulative && !s.part) {
            for (let k = 1; k <= list.length; k++) for (let i = 0; i < k; i++) for (let e = 0; e < each; e++) out.push(item(list[i]));
        } else {
            for (const x of list) for (let e = 0; e < each; e++) out.push(item(x));
        }
    }
    return out;
}
