# UPDATE-01 W11: WCAG contrast of every text/background token pair, both themes (target ≥ 4.5:1) + strength lightness spread.
import re, sys
css = open('resources/css/app.css', encoding='utf-8').read()
def tokens(block):
    return {k: tuple(int(x) for x in v.split()) for k, v in re.findall(r'--c-([\w-]+): (\d+ \d+ \d+);', block)}
light = tokens(css.split('@media')[0])
dark = {**light, **tokens(css[css.index(":root[data-theme='dark']"):])}
def L(c):
    c = [x / 255 for x in c]; c = [x / 12.92 if x <= 0.03928 else ((x + 0.055) / 1.055) ** 2.4 for x in c]
    return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2]
def cr(a, b):
    a, b = L(a), L(b); return (max(a, b) + 0.05) / (min(a, b) + 0.05)
pairs = [('ink', 'paper'), ('ink', 'surface'), ('muted', 'surface'), ('muted', 'paper'), ('text-2', 'surface'), ('on-deep', 'deep'), ('accent', 'surface'), ('accent', 'paper'),
         ('quran', 'page'), ('gold-ink', 'gold-soft'), ('gold-ink', 'surface'), ('red', 'surface'), ('green', 'surface'), ('accent', 'mint'), ('red', 'red-soft'),
         ('head-sub', 'deep'), ('ink', 'mint'), ('ink', 'gold-soft'), ('garden-ink', 'garden-bg'), ('muted', 'track'), ('on-gold', 'gold')]
bad = 0
for name, t in (('light', light), ('dark', dark)):
    row = []
    for a, b in pairs:
        r = cr(t[a], t[b]); bad += r < 4.5
        row.append(f'{a}/{b} {r:.2f}{"" if r >= 4.5 else " ✗"}')
    strength = sorted(L(t[k]) for k in ('green', 'gold', 'red', 'sand'))
    print(name + ': ' + ' · '.join(row))
    print(f'  strength lightness (green/gold/red/sand) sorted: ' + ', '.join(f'{x:.3f}' for x in strength))
sys.exit(1 if bad else 0)
