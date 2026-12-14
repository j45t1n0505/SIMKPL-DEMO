/**
 * Shared motion language for the VTS 2.0 interface.
 *
 * Semua animasi memakai fisika yang sama agar UI terasa satu sistem:
 * pegas untuk interaksi langsung, timing lembut untuk transisi data.
 */
export const MOTION = {
  spring: {
    snappy: { damping: 18, stiffness: 240, mass: 0.7 },
    gentle: { damping: 22, stiffness: 160, mass: 0.9 },
    bouncy: { damping: 12, stiffness: 220, mass: 0.8 },
    soft: { damping: 22, stiffness: 150, mass: 0.9 },
    pill: { damping: 20, stiffness: 190, mass: 0.8 },
    sheet: { damping: 26, stiffness: 210, mass: 0.9 },
  },
  timing: {
    fast: 160,
    base: 280,
    slow: 520,
    draw: 900,
    shimmer: 1500,
    radar: 5200,
  },
  stagger: {
    tight: 45,
    base: 70,
    loose: 110,
  },
} as const;

export function stagger(index: number, step: number = MOTION.stagger.base): number {
  return index * step;
}

/** Clamp 0..1 untuk progres animasi. */
export function progress(value: number, from: number, to: number): number {
  if (to === from) {
    return value >= to ? 1 : 0;
  }

  return Math.min(1, Math.max(0, (value - from) / (to - from)));
}
