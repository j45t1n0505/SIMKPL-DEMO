import type {
  MovementListParams,
  MovementStatus,
  MovementType,
} from '@/types/maritime';

const MOVEMENT_STATUS_VALUES: MovementStatus[] = [
  'draft',
  'pending',
  'approved',
  'rejected',
  'completed',
  'cancelled',
];

export interface MovementFilterDraft {
  statuses: MovementStatus[];
  movementType: MovementType | null;
  portId: number | null;
  berthId: number | null;
  vesselType: string | null;
  etaFrom: string;
  etaTo: string;
  etdFrom: string;
  etdTo: string;
}

export const EMPTY_FILTER_DRAFT: MovementFilterDraft = {
  statuses: [],
  movementType: null,
  portId: null,
  berthId: null,
  vesselType: null,
  etaFrom: '',
  etaTo: '',
  etdFrom: '',
  etdTo: '',
};

export function parseStatusList(value: string | null | undefined): MovementStatus[] {
  if (!value || value === 'all') {
    return [];
  }

  return value
    .split(',')
    .map((status) => status.trim())
    .filter((status): status is MovementStatus =>
      MOVEMENT_STATUS_VALUES.includes(status as MovementStatus),
    );
}

export function toFilterDraft(filters: MovementListParams): MovementFilterDraft {
  return {
    statuses: parseStatusList(filters.status),
    movementType: filters.movement_type ?? null,
    portId: filters.port_id ?? null,
    berthId: filters.berth_id ?? null,
    vesselType: filters.vessel_type ?? null,
    etaFrom: filters.eta_from ?? '',
    etaTo: filters.eta_to ?? '',
    etdFrom: filters.etd_from ?? '',
    etdTo: filters.etd_to ?? '',
  };
}

export function fromFilterDraft(
  draft: MovementFilterDraft,
): Pick<
  MovementListParams,
  | 'status'
  | 'movement_type'
  | 'port_id'
  | 'berth_id'
  | 'vessel_type'
  | 'eta_from'
  | 'eta_to'
  | 'etd_from'
  | 'etd_to'
> {
  return {
    status: draft.statuses.length > 0 ? draft.statuses.join(',') : undefined,
    movement_type: draft.movementType ?? undefined,
    port_id: draft.portId ?? undefined,
    berth_id: draft.berthId ?? undefined,
    vessel_type: draft.vesselType ?? undefined,
    eta_from: draft.etaFrom || undefined,
    eta_to: draft.etaTo || undefined,
    etd_from: draft.etdFrom || undefined,
    etd_to: draft.etdTo || undefined,
  };
}

export function countActiveFilters(filters: MovementListParams): number {
  let count = 0;

  if (parseStatusList(filters.status).length > 0) {
    count += 1;
  }

  if (filters.movement_type) {
    count += 1;
  }

  if (filters.port_id) {
    count += 1;
  }

  if (filters.berth_id) {
    count += 1;
  }

  if (filters.vessel_type) {
    count += 1;
  }

  if (filters.eta_from || filters.eta_to) {
    count += 1;
  }

  if (filters.etd_from || filters.etd_to) {
    count += 1;
  }

  return count;
}

export function buildQueryParams(
  params: MovementListParams,
  options: { includePagination?: boolean } = {},
): Record<string, string> {
  const query: Record<string, string> = {};

  const assign = (key: string, value: string | number | null | undefined) => {
    if (value === null || value === undefined || value === '') {
      return;
    }

    query[key] = String(value);
  };

  const search = params.search?.trim();

  if (search) {
    query.search = search;
  }

  if (params.status && params.status !== 'all') {
    query.status = params.status;
  }

  if (params.traffic && params.traffic !== 'all') {
    query.traffic = params.traffic;
  }

  assign('movement_type', params.movement_type);
  assign('port_id', params.port_id);
  assign('berth_id', params.berth_id);
  assign('shipping_agency_id', params.shipping_agency_id);
  assign('vessel_type', params.vessel_type);
  assign('eta_from', params.eta_from);
  assign('eta_to', params.eta_to);
  assign('etd_from', params.etd_from);
  assign('etd_to', params.etd_to);
  assign('atd_from', params.atd_from);
  assign('atd_to', params.atd_to);
  assign('date_from', params.date_from);
  assign('date_to', params.date_to);
  assign('sort_by', params.sort_by);
  assign('sort_dir', params.sort_dir);

  if (options.includePagination !== false) {
    assign('per_page', params.per_page);
    assign('page', params.page);
  }

  return query;
}
