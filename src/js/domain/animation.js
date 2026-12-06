// Pure easing used by the 3D content. Every input is progress, clamped to 0…1.
export const clamp01 = x => Math.min(1, Math.max(0, x));

/** Falls and bounces: 0 → 1 with smaller and smaller rebounds. */
export function bounce(x) {
    let p = clamp01(x);
    const n = 7.5625, d = 2.75;
    if (p < 1 / d) return n * p * p;
    if (p < 2 / d) return n * (p -= 1.5 / d) * p + 0.75;
    if (p < 2.5 / d) return n * (p -= 2.25 / d) * p + 0.9375;
    return n * (p -= 2.625 / d) * p + 0.984375;
}

/** Goes out and comes back: 0 → 1 → 0. */
export const pulse = x => Math.sin(Math.PI * clamp01(x));

/** Overshoots a little, then settles at 1. */
export const pop = x => {
    const p = clamp01(x) - 1;
    return 1 + 2.7 * p ** 3 + 1.7 * p ** 2;
};
