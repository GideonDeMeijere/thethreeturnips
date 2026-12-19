# Organische dalmatiërvlekken rond het logo: zacht onregelmatige ovalen, gelijkmatig verdeeld.
import math, random, sys
def blob(cx, cy, r, rnd):
    n = 8; rot = rnd.uniform(0, math.tau); sq = rnd.uniform(.72, .95)
    pts = []
    for i in range(n):
        a = i * math.tau / n
        rr = r * (1 + rnd.uniform(-.09, .09))
        x, y = rr * math.cos(a), rr * math.sin(a) * sq
        pts.append((cx + x*math.cos(rot) - y*math.sin(rot), cy + x*math.sin(rot) + y*math.cos(rot)))
    d = f"M{pts[0][0]:.1f} {pts[0][1]:.1f}"
    for i in range(n):
        p0, p1, p2, p3 = pts[i-1], pts[i], pts[(i+1)%n], pts[(i+2)%n]
        c1 = (p1[0]+(p2[0]-p0[0])/6, p1[1]+(p2[1]-p0[1])/6); c2 = (p2[0]-(p3[0]-p1[0])/6, p2[1]-(p3[1]-p1[1])/6)
        d += f"C{c1[0]:.1f} {c1[1]:.1f} {c2[0]:.1f} {c2[1]:.1f} {p2[0]:.1f} {p2[1]:.1f}"
    return d + "Z"
def ok(x, y, r, out, W, H, gap=9):
    return r+3 < x < W-r-3 and r+3 < y < H-r-3 and all(math.hypot(x-a, y-b) > r+c+gap for a, b, c in out)
def ring(W, H, R, count, extra, seed):
    rnd = random.Random(seed); cx = cy = W/2; out = []
    for k in range(count):
        for _ in range(400):
            a = (k + rnd.uniform(-.3, .3)) / count * math.tau
            r = rnd.choice([rnd.uniform(9, 16), rnd.uniform(14, 24), rnd.uniform(20, 31)])
            d = rnd.uniform(R*.98, R*1.18) + r*.4
            x, y = cx + d*math.cos(a), cy + d*math.sin(a)
            if ok(x, y, r, out, W, H): out.append((x, y, r)); break
    for _ in range(extra):
        for _ in range(800):
            r = rnd.uniform(5, 11); x, y = rnd.uniform(0, W), rnd.uniform(0, H)
            if math.hypot(x-cx, y-cy) > R*1.05 and ok(x, y, r, out, W, H, 14): out.append((x, y, r)); break
    out.sort(key=lambda p: (math.atan2(p[1]-cy, p[0]-cx) + math.pi*0.75) % math.tau)
    return out
def strip(W, H, count, seed):
    rnd = random.Random(seed); out = []
    while len(out) < count:
        r = rnd.uniform(5, 15); x, y = rnd.uniform(0, W), rnd.uniform(0, H)
        if ok(x, y, r, out, W, H, 8): out.append((x, y, r))
    return sorted(out)
def svg(cls, W, H, spots, reds, seed):
    rnd = random.Random(seed)
    return f'<svg class="spots {cls}" viewBox="0 0 {W} {H}" aria-hidden="true" focusable="false">' + ''.join(
        f'<path{" class=\"r\"" if i in reds else ""} d="{blob(x, y, r, rnd)}"/>' for i, (x, y, r) in enumerate(spots)) + '</svg>\n'
lg = ring(460, 460, 150, 15, 6, 1966)
sm = strip(150, 80, 7, 67)
open(sys.argv[1], 'w').write(svg('spots-lg', 460, 460, lg, {3, 11}, 5))
open(sys.argv[2], 'w').write(svg('spots-sm', 150, 80, sm, {4}, 6))
print(len(lg), len(sm))
