import type {
  BerthRadar,
  MovementStatus,
  VesselMovement,
  VoyagePhase,
  VoyageTone,
} from '@/types/maritime';

/**
 * Palette VTS 2.0 — warna tunggal untuk JS dan kelas Tailwind.
 * Tailwind tokens: abyss, hull, radar, harbor, spb, alert.
 */
export const MARITIME = {
  abyss: '#040914',
  hull: '#0B1426',
  hullSoft: '#101C31',
  hullRaised: '#16243B',
  hairline: 'rgba(56, 189, 248, 0.16)',
  radar: '#00E5FF',
  radarSoft: '#67F0FF',
  harbor: '#FFB020',
  harborSoft: '#FFD166',
  spb: '#10B981',
  spbSoft: '#6EE7B7',
  alert: '#FF3B5C',
  alertSoft: '#FCA5B5',
  text: '#F8FAFC',
  muted: '#94A3B8',
  faint: '#64748B',
  steel: '#4C6584',
} as const;

export interface VoyagePhaseMeta {
  phase: VoyagePhase;
  label: string;
  caption: string;
  progress: number;
  tone: VoyageTone;
  color: string;
  softColor: string;
  surface: string;
  border: string;
}

export const VOYAGE_PHASES: Record<VoyagePhase, VoyagePhaseMeta> = {
  scheduled: {
    phase: 'scheduled',
    label: 'Jadwal Masuk',
    caption: 'Menunggu verifikasi dan penerbitan SPB.',
    progress: 10,
    tone: 'radar',
    color: MARITIME.radar,
    softColor: MARITIME.radarSoft,
    surface: 'bg-radar/[0.06]',
    border: 'border-radar/20',
  },
  anchored: {
    phase: 'anchored',
    label: 'Anchorage',
    caption: 'SPB terbit, kapal menuju area labuh.',
    progress: 30,
    tone: 'harbor',
    color: MARITIME.harbor,
    softColor: MARITIME.harborSoft,
    surface: 'bg-harbor/[0.06]',
    border: 'border-harbor/25',
  },
  berthed: {
    phase: 'berthed',
    label: 'Sandar',
    caption: 'Kapal tiba dan bersandar di dermaga.',
    progress: 55,
    tone: 'radar',
    color: MARITIME.radar,
    softColor: MARITIME.radarSoft,
    surface: 'bg-radar/[0.07]',
    border: 'border-radar/25',
  },
  cleared: {
    phase: 'cleared',
    label: 'SPB Terbit',
    caption: 'Dokumen SPB terbit dan siap berangkat.',
    progress: 85,
    tone: 'spb',
    color: MARITIME.spb,
    softColor: MARITIME.spbSoft,
    surface: 'bg-spb/[0.07]',
    border: 'border-spb/25',
  },
  departed: {
    phase: 'departed',
    label: 'Berangkat',
    caption: 'Kapal telah meninggalkan pelabuhan.',
    progress: 100,
    tone: 'spb',
    color: MARITIME.spb,
    softColor: MARITIME.spbSoft,
    surface: 'bg-spb/[0.07]',
    border: 'border-spb/25',
  },
  cancelled: {
    phase: 'cancelled',
    label: 'Dibatalkan',
    caption: 'Pergerakan dibatalkan oleh operator.',
    progress: 0,
    tone: 'alert',
    color: MARITIME.alert,
    softColor: MARITIME.alertSoft,
    surface: 'bg-alert/[0.07]',
    border: 'border-alert/25',
  },
};

export function voyagePhaseMeta(phase: VoyagePhase | undefined | null): VoyagePhaseMeta {
  if (phase && phase in VOYAGE_PHASES) {
    return VOYAGE_PHASES[phase];
  }

  return VOYAGE_PHASES.scheduled;
}

/**
 * Fallback client-side saat API lama belum mengirim voyage_phase.
 * Urutannya identik dengan VoyageTelemetry di backend.
 */
export function resolveVoyagePhase(
  movement: Pick<
    VesselMovement,
    | 'status'
    | 'actual_departure_at'
    | 'atd'
    | 'actual_arrival_at'
    | 'ata'
    | 'berthed_at'
    | 'atb'
    | 'voyage_phase'
  >,
): VoyagePhase {
  if (movement.voyage_phase) {
    return movement.voyage_phase;
  }

  if (movement.status === 'cancelled' || movement.status === 'rejected') {
    return 'cancelled';
  }

  if (movement.actual_departure_at || movement.atd || movement.status === 'completed') {
    return 'departed';
  }

  if (movement.berthed_at || movement.atb) {
    return 'cleared';
  }

  if (movement.actual_arrival_at || movement.ata) {
    return 'berthed';
  }

  if (movement.status === 'approved') {
    return 'anchored';
  }

  return 'scheduled';
}

export function resolveVoyageProgress(movement: VesselMovement): number {
  if (typeof movement.voyage_progress === 'number') {
    return clampPercent(movement.voyage_progress);
  }

  return voyagePhaseMeta(resolveVoyagePhase(movement)).progress;
}

export function clampPercent(value: number): number {
  if (!Number.isFinite(value)) {
    return 0;
  }

  return Math.min(100, Math.max(0, value));
}

export interface BerthAvailabilityMeta {
  label: string;
  color: string;
  softColor: string;
  dotClass: string;
  borderClass: string;
  surfaceClass: string;
  textClass: string;
}

export const BERTH_AVAILABILITY: Record<
  BerthRadar['availability_status'],
  BerthAvailabilityMeta
> = {
  available: {
    label: 'Tersedia',
    color: MARITIME.spb,
    softColor: MARITIME.spbSoft,
    dotClass: 'bg-spb',
    borderClass: 'border-spb/35',
    surfaceClass: 'bg-spb/[0.08]',
    textClass: 'text-spb-soft',
  },
  occupied: {
    label: 'Occupied',
    color: MARITIME.radar,
    softColor: MARITIME.radarSoft,
    dotClass: 'bg-radar',
    borderClass: 'border-radar/35',
    surfaceClass: 'bg-radar/[0.08]',
    textClass: 'text-radar-soft',
  },
  maintenance: {
    label: 'Maintenance',
    color: MARITIME.harbor,
    softColor: MARITIME.harborSoft,
    dotClass: 'bg-harbor',
    borderClass: 'border-harbor/35',
    surfaceClass: 'bg-harbor/[0.08]',
    textClass: 'text-harbor-soft',
  },
};

export function berthAvailabilityMeta(
  status: BerthRadar['availability_status'],
): BerthAvailabilityMeta {
  return BERTH_AVAILABILITY[status] ?? BERTH_AVAILABILITY.available;
}

export function occupancyTone(percent: number): 'spb' | 'harbor' | 'alert' {
  if (percent > 100) {
    return 'alert';
  }

  if (percent >= 85) {
    return 'harbor';
  }

  return 'spb';
}

export const STATUS_ACCENT: Record<MovementStatus, string> = {
  draft: MARITIME.faint,
  pending: MARITIME.harbor,
  approved: MARITIME.radar,
  rejected: MARITIME.alert,
  completed: MARITIME.spb,
  cancelled: MARITIME.faint,
};

/** Format jam sandar (menit) menjadi label ringkas berbahasa Indonesia. */
export function formatBerthMinutes(minutes: number | null | undefined): string {
  if (minutes === null || minutes === undefined || !Number.isFinite(minutes)) {
    return '—';
  }

  const safe = Math.max(0, Math.round(minutes));

  if (safe < 60) {
    return `${safe} mnt`;
  }

  const hours = Math.floor(safe / 60);
  const rest = safe % 60;

  if (hours < 24) {
    return rest === 0 ? `${hours} jam` : `${hours}j ${rest}m`;
  }

  const days = Math.floor(hours / 24);
  const restHours = hours % 24;

  return restHours === 0 ? `${days} hari` : `${days}h ${restHours}j`;
}
