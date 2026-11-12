import test from 'node:test';
import assert from 'node:assert/strict';
import { buildQueue } from '../../resources/js/queue.js';

const three = [{ a: 1, d: 1000 }, { a: 2, d: 2000 }, { a: 3, d: 3000 }];

test('range 3 ayat, each ×2, range ×2 → 12 items', () => {
    const q = buildQueue(three, { each: 2, range: 2, pause: 0 });
    assert.equal(q.length, 12);
    assert.deepEqual(q.slice(0, 6).map((x) => x.a), [1, 1, 2, 2, 3, 3]);
});

test('cumulative on 3 ayat, each ×1 → 1 | 1,2 | 1,2,3 = 6 items', () => {
    assert.deepEqual(buildQueue(three, { each: 1, range: 1, cumulative: true }).map((x) => x.a), [1, 1, 2, 1, 2, 3]);
});

test('part of an ayah ×3 → 3 items with seek/stop from timings; pause = factor × part duration', () => {
    const ayah = [{ a: 282, d: 90000, t: [[1, 0, 400, 0, 5], [2, 400, 900, 6, 10], [3, 900, 1500, 11, 15], [4, 1500, 2100, 16, 20]] }];
    const q = buildQueue(ayah, { each: 3, range: 1, pause: 1, part: { wf: 2, wt: 3 } });
    assert.equal(q.length, 3);
    assert.deepEqual(q[0], { a: 282, from: 400, to: 1500, pause: 1100 });
});

test('pause factor uses each ayah duration', () => {
    assert.deepEqual(buildQueue(three, { each: 1, range: 1, pause: 0.5 }).map((x) => x.pause), [500, 1000, 1500]);
});

test('UPDATE-04 W3: pause in SECONDS wins over the factor; clamped to 0–120 s', () => {
    assert.deepEqual(buildQueue(three, { each: 1, range: 1, pause: 1, psec: 10 }).map((x) => x.pause), [10000, 10000, 10000]);
    assert.deepEqual(buildQueue(three, { each: 1, range: 1, pause: 1, psec: 0 }).map((x) => x.pause), [0, 0, 0]);
    assert.deepEqual(buildQueue(three, { each: 1, range: 1, psec: 500 }).map((x) => x.pause), [120000, 120000, 120000]);
});

test('UPDATE-04 W3: «قد طول الآية» ×2 (psec null) = twice each ayah duration', () => {
    assert.deepEqual(buildQueue(three, { each: 1, range: 1, pause: 2, psec: null }).map((x) => x.pause), [2000, 4000, 6000]);
});
