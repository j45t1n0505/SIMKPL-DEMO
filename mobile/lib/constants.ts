import type { Capabilities, MovementStatus, TrafficState } from '@/types/maritime';

export const COLORS = {
  abyss: '#040914',
  hull: '#0B1426',
  hullSoft: '#101C31',
  hullRaised: '#16243B',
  radar: '#00E5FF',
  radarSoft: '#67F0FF',
  harbor: '#FFB020',
  spb: '#10B981',
  alert: '#FF3B5C',
  hairline: 'rgba(56, 189, 248, 0.16)',
  mist: '#8BA6C9',
  steel: '#4C6584',
  white: '#F4FAFF',
} as const;

export const STORAGE_KEYS = {
  token: 'simkpl.auth.token',
  user: 'simkpl.auth.user',
  expiresAt: 'simkpl.auth.expiresAt',
  apiBaseUrl: 'simkpl.server.apiBaseUrl',
} as const;

export const DEFAULT_API_URL = 'http://10.0.2.2:8000/api/v1';

export interface StatusMeta {
  label: string;
  textClass: string;
  containerClass: string;
  dotClass: string;
}

export const STATUS_META: Record<MovementStatus, StatusMeta> = {
  draft: {
    label: 'Draft',
    textClass: 'text-slate-300',
    containerClass: 'bg-slate-500/10 border-slate-500/30',
    dotClass: 'bg-slate-400',
  },
  pending: {
    label: 'Menunggu',
    textClass: 'text-harbor',
    containerClass: 'bg-harbor/10 border-harbor/35',
    dotClass: 'bg-harbor',
  },
  approved: {
    label: 'Disetujui',
    textClass: 'text-radar',
    containerClass: 'bg-radar/10 border-radar/35',
    dotClass: 'bg-radar',
  },
  rejected: {
    label: 'Ditolak',
    textClass: 'text-alert-soft',
    containerClass: 'bg-alert/10 border-alert/35',
    dotClass: 'bg-alert',
  },
  completed: {
    label: 'Selesai',
    textClass: 'text-spb-soft',
    containerClass: 'bg-spb/10 border-spb/35',
    dotClass: 'bg-spb',
  },
  cancelled: {
    label: 'Dibatalkan',
    textClass: 'text-slate-300',
    containerClass: 'bg-slate-500/10 border-slate-500/30',
    dotClass: 'bg-slate-400',
  },
};

export interface TrafficChip {
  key: TrafficState;
  label: string;
  icon: 'all' | 'inbound' | 'anchor' | 'departure' | 'outbound';
}

export const TRAFFIC_CHIPS: TrafficChip[] = [
  { key: 'all', label: 'Semua', icon: 'all' },
  { key: 'scheduled', label: 'Jadwal Masuk', icon: 'inbound' },
  { key: 'berthed', label: 'Sedang Sandar', icon: 'anchor' },
  { key: 'ready_departure', label: 'Siap SPB', icon: 'departure' },
  { key: 'departed', label: 'Berangkat', icon: 'outbound' },
];

export interface RoleBadgeMeta {
  title: string;
  subtitle: string;
  icon: 'shield' | 'radio' | 'eye';
  containerClass: string;
  textClass: string;
}

export function getRoleBadge(capabilities: Capabilities): RoleBadgeMeta {
  if (capabilities.is_admin) {
    return {
      title: 'ADMIN MODE',
      subtitle: 'FULL ACCESS',
      icon: 'shield',
      containerClass: 'bg-cyan-500/15 border-cyan-400/40',
      textClass: 'text-cyan-300',
    };
  }

  if (capabilities.is_officer) {
    return {
      title: 'OFFICER MODE',
      subtitle: 'OPERATIONAL ACCESS',
      icon: 'radio',
      containerClass: 'bg-amber-500/10 border-amber-400/35',
      textClass: 'text-amber-300',
    };
  }

  return {
    title: 'PORTAL MODE',
    subtitle: 'READ ONLY',
    icon: 'eye',
    containerClass: 'bg-slate-500/10 border-slate-500/35',
    textClass: 'text-slate-300',
  };
}

export const BERTH_AVAILABILITY_META = {
  available: {
    label: 'Tersedia',
    containerClass: 'bg-spb/10 border-spb/30',
    textClass: 'text-spb-soft',
    dotClass: 'bg-spb',
  },
  occupied: {
    label: 'Terisi',
    containerClass: 'bg-harbor/10 border-harbor/30',
    textClass: 'text-harbor-soft',
    dotClass: 'bg-harbor',
  },
  maintenance: {
    label: 'Perawatan',
    containerClass: 'bg-slate-500/10 border-slate-500/30',
    textClass: 'text-slate-300',
    dotClass: 'bg-slate-400',
  },
} as const;
