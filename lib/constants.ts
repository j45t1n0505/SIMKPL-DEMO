import type { Capabilities, MovementStatus, TrafficState } from '@/types/maritime';

export const COLORS = {
  navy950: '#060B16',
  navy900: '#0B1120',
  navy850: '#0E1728',
  navy800: '#121E33',
  navy700: '#1B2C47',
  navy600: '#263B5B',
  cyan: '#06B6D4',
  cyanLight: '#22D3EE',
  mint: '#2DD4BF',
  emerald: '#10B981',
  amber: '#F59E0B',
  rose: '#F43F5E',
  violet: '#8B5CF6',
  slate400: '#94A3B8',
  slate500: '#64748B',
  white: '#F8FAFC',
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
    textClass: 'text-amber-300',
    containerClass: 'bg-amber-500/10 border-amber-400/30',
    dotClass: 'bg-amber-400',
  },
  approved: {
    label: 'Disetujui',
    textClass: 'text-cyan-300',
    containerClass: 'bg-cyan-500/10 border-cyan-400/30',
    dotClass: 'bg-cyan-400',
  },
  rejected: {
    label: 'Ditolak',
    textClass: 'text-rose-300',
    containerClass: 'bg-rose-500/10 border-rose-400/30',
    dotClass: 'bg-rose-400',
  },
  completed: {
    label: 'Selesai',
    textClass: 'text-emerald-300',
    containerClass: 'bg-emerald-500/10 border-emerald-400/30',
    dotClass: 'bg-emerald-400',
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
  { key: 'ready_departure', label: 'Siap Berangkat', icon: 'departure' },
  { key: 'departed', label: 'Telah Berangkat', icon: 'outbound' },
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
    label: 'Available',
    containerClass: 'bg-emerald-500/10 border-emerald-400/30',
    textClass: 'text-emerald-300',
    dotClass: 'bg-emerald-400',
  },
  occupied: {
    label: 'Occupied',
    containerClass: 'bg-rose-500/10 border-rose-400/30',
    textClass: 'text-rose-300',
    dotClass: 'bg-rose-400',
  },
  maintenance: {
    label: 'Maintenance',
    containerClass: 'bg-slate-500/10 border-slate-500/30',
    textClass: 'text-slate-300',
    dotClass: 'bg-slate-400',
  },
} as const;
