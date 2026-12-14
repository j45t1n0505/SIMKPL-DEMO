export type RoleName = 'admin' | 'officer' | 'user' | (string & {});

export interface Role {
  name: RoleName;
  label: string;
}

export interface Capabilities {
  is_admin: boolean;
  is_officer: boolean;
  is_read_only: boolean;
  can_create_movements: boolean;
  can_update_movements: boolean;
  can_delete_movements: boolean;
  can_approve_movements: boolean;
  can_reject_movements: boolean;
  can_export: boolean;
  can_download_documents: boolean;
}

export interface AuthUser {
  id: number;
  name: string;
  username: string | null;
  email: string;
  phone: string | null;
  job_title: string | null;
  is_active: boolean;
  last_login_at: string | null;
  initials: string;
  roles: Role[];
  permissions: string[];
  capabilities: Capabilities;
  created_at: string | null;
  updated_at: string | null;
}

export type CachedUser = Omit<AuthUser, 'permissions'>;

export interface LoginInput {
  login: string;
  password: string;
  device_name?: string;
}

export interface LoginData {
  token: string;
  token_type: string;
  expires_at: string;
  user: AuthUser;
  roles: Role[];
  permissions: string[];
  capabilities: Capabilities;
}

export interface MeData {
  user: AuthUser;
  roles: Role[];
  permissions: string[];
  capabilities: Capabilities;
}

export interface HealthData {
  app_name: string;
  api_version: string;
  server_time: string;
  timezone: string;
  status: string;
}

export interface ApiEnvelope<T> {
  success: boolean;
  message: string;
  data: T;
  meta?: ApiMeta;
  errors?: Record<string, string[]> | null;
}

export interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number | null;
  to: number | null;
  has_more_pages: boolean;
  sort_by?: string;
  sort_dir?: 'asc' | 'desc' | string;
}

export type ApiMeta = PaginationMeta & Record<string, unknown>;

export type MovementType = 'arrival' | 'departure';

export type MovementStatus =
  | 'draft'
  | 'pending'
  | 'approved'
  | 'rejected'
  | 'completed'
  | 'cancelled';

export type TrafficState =
  | 'all'
  | 'scheduled'
  | 'berthed'
  | 'ready_departure'
  | 'departed';

export interface Port {
  id: number;
  code: string;
  name: string;
  city: string;
  province: string;
  type: string;
  type_label: string;
  latitude: number | null;
  longitude: number | null;
  coordinates: string | null;
  address: string | null;
  phone: string | null;
  email: string | null;
  description: string | null;
  is_active: boolean;
  display_name: string;
  berths_count?: number;
  created_at: string | null;
  updated_at: string | null;
}

export interface CurrentBerthMovement {
  id: number;
  reference_number: string | null;
  vessel_name: string | null;
  berthed_at: string | null;
  departure_at: string | null;
}

export interface Berth {
  id: number;
  port_id: number;
  port?: Port;
  code: string;
  name: string;
  type: string;
  type_label: string;
  length_m: number | null;
  depth_m: number | null;
  capacity_gt: number | null;
  is_active: boolean;
  notes: string | null;
  display_name: string;
  availability_status: 'available' | 'occupied' | 'maintenance';
  availability_label: string;
  current_movement?: CurrentBerthMovement | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface ShippingAgency {
  id: number;
  code: string;
  name: string;
  npwp: string | null;
  address: string | null;
  city: string;
  province: string;
  phone: string | null;
  email: string | null;
  contact_person: string | null;
  is_active: boolean;
  display_name: string;
  vessels_count?: number;
  created_at: string | null;
  updated_at: string | null;
}

export interface Vessel {
  id: number;
  shipping_agency_id: number;
  shipping_agency?: ShippingAgency;
  name: string;
  registration_number: string | null;
  imo_number: string | null;
  mmsi: string | null;
  call_sign: string | null;
  flag: string;
  type: string;
  type_label: string;
  gross_tonnage: number | null;
  net_tonnage: number | null;
  length_overall: number | null;
  breadth: number | null;
  depth: number | null;
  year_built: number | null;
  owner_name: string | null;
  master_name: string | null;
  is_active: boolean;
  display_name: string;
  notes: string | null;
  movements_count?: number;
  documents_count?: number;
  created_at: string | null;
  updated_at: string | null;
}

export interface VesselDocument {
  id: number;
  vessel_id: number;
  vessel_movement_id: number | null;
  type: string;
  type_label: string;
  title: string;
  document_number: string;
  file_name: string;
  mime_type: string;
  file_size: number;
  file_size_label: string;
  issued_at: string | null;
  expires_at: string | null;
  issued_by: string | null;
  status: string;
  status_label: string;
  notes: string | null;
  download_url: string;
  uploaded_at: string | null;
}

export interface TimelineStep {
  key: 'eta' | 'ata' | 'atb' | 'etd' | 'atd';
  label: string;
  caption: string;
  time: string | null;
  kind: 'planned' | 'actual';
  is_recorded: boolean;
}

export interface MovementAbilities {
  update: boolean;
  delete: boolean;
  approve: boolean;
  reject: boolean;
  quick_status?: boolean;
}

export interface ApprovedBy {
  id: number;
  name: string;
  job_title: string | null;
}

export interface VesselMovement {
  id: number;
  reference_number: string | null;
  spb_number: string | null;
  spb_date: string | null;
  movement_type: MovementType;
  movement_type_label: string;
  status: MovementStatus;
  status_label: string;
  status_color: string;
  voyage_phase: VoyagePhase;
  voyage_phase_label: string;
  voyage_phase_caption: string;
  voyage_phase_tone: VoyageTone;
  voyage_progress: number;
  voyage_number: string | null;
  captain_name: string | null;
  eta: string | null;
  ata: string | null;
  atb: string | null;
  etd: string | null;
  atd: string | null;
  arrival_at: string | null;
  departure_at: string | null;
  actual_arrival_at: string | null;
  berthed_at: string | null;
  actual_departure_at: string | null;
  schedule: string | null;
  route_label: string;
  crew_count: number;
  passenger_count: number;
  cargo_description: string | null;
  cargo_tonnage: number | null;
  tonnage: number | null;
  tonnage_unit: string;
  purpose: string | null;
  notes: string | null;
  rejection_reason: string | null;
  submitted_at: string | null;
  approved_at: string | null;
  duration_at_berth: number | null;
  duration_at_berth_label: string | null;
  is_berthed: boolean;
  is_pending: boolean;
  is_approved: boolean;
  vessel?: Vessel;
  shipping_agency?: ShippingAgency | null;
  port?: Port | null;
  origin_port?: Port | null;
  destination_port?: Port | null;
  berth?: Berth | null;
  approved_by?: ApprovedBy | null;
  documents_count?: number;
  documents?: VesselDocument[];
  timeline: TimelineStep[];
  quick_action: QuickActionDefinition | null;
  can: MovementAbilities;
  created_at: string | null;
  updated_at: string | null;
}

export interface TrafficDay {
  date: string;
  day: string;
  label: string;
  arrivals: number;
  departures: number;
  total: number;
}

export interface DashboardStats {
  total_ships_berthed: number;
  eta_today: number;
  etd_today: number;
  total_tonnage_month: number;
  tonnage_unit: string;
  pending_spb: number;
  total_vessels: number;
  active_berths: number;
  documents_expiring_30_days: number;
  generated_at: string;
  timezone: string;
}

export interface DashboardData {
  stats: DashboardStats;
  traffic_chart: TrafficDay[];
  live_traffic: VesselMovement[];
}

export interface SelectOption {
  value: string;
  label: string;
}

export interface MasterDataOptions {
  vessel_types: SelectOption[];
  berth_types: SelectOption[];
  port_types: SelectOption[];
  document_types: SelectOption[];
  movement_types: SelectOption[];
  movement_statuses: SelectOption[];
}

export interface MasterDataCounts {
  ports: number;
  berths: number;
  active_berths: number;
  occupied_berths: number;
  maintenance_berths: number;
  shipping_agencies: number;
  vessels: number;
}

export interface MasterData {
  ports: Port[];
  berths: Berth[];
  shipping_agencies: ShippingAgency[];
  vessels: Vessel[];
  options: MasterDataOptions;
  counts: MasterDataCounts;
  generated_at: string;
}

export interface MovementListParams {
  search?: string;
  status?: MovementStatus | 'all' | string;
  movement_type?: MovementType;
  port_id?: number;
  berth_id?: number;
  shipping_agency_id?: number;
  vessel_type?: string;
  traffic?: TrafficState;
  eta_from?: string;
  eta_to?: string;
  etd_from?: string;
  etd_to?: string;
  atd_from?: string;
  atd_to?: string;
  date_from?: string;
  date_to?: string;
  sort_by?: string;
  sort_dir?: 'asc' | 'desc';
  per_page?: number;
  page?: number;
}

export interface MovementListResult {
  items: VesselMovement[];
  meta: PaginationMeta;
}

export interface MovementMutationPayload {
  vessel_id: number;
  port_id: number;
  movement_type: MovementType;
  berth_id?: number | null;
  shipping_agency_id?: number | null;
  origin_port_id?: number | null;
  destination_port_id?: number | null;
  spb_date?: string | null;
  voyage_number?: string | null;
  captain_name?: string | null;
  arrival_at?: string | null;
  departure_at?: string | null;
  actual_arrival_at?: string | null;
  berthed_at?: string | null;
  actual_departure_at?: string | null;
  crew_count?: number | null;
  passenger_count?: number | null;
  cargo_description?: string | null;
  cargo_tonnage?: number | null;
  purpose?: string | null;
  notes?: string | null;
}

export type StatusAction = 'submit' | 'approve' | 'reject' | 'complete' | 'cancel';

export interface DownloadResult {
  uri: string;
  fileName: string;
  mimeType: string;
  size?: number;
}

/* ------------------------------------------------------------------------- */
/* VTS 2.0 contracts                                                          */
/* ------------------------------------------------------------------------- */

export type VoyagePhase =
  | 'scheduled'
  | 'anchored'
  | 'berthed'
  | 'cleared'
  | 'departed'
  | 'cancelled';

export type VoyageTone = 'radar' | 'harbor' | 'spb' | 'alert' | 'steel';

export type QuickActionName =
  | 'approve'
  | 'mark_arrived'
  | 'mark_berthed'
  | 'mark_departed';

export interface QuickActionDefinition {
  action: QuickActionName;
  label: string;
  description: string;
  tone: VoyageTone;
  icon: string;
  next_phase: VoyagePhase;
  next_progress: number;
}

export interface QuickStatusResult {
  movement: VesselMovement;
  applied_action: QuickActionName;
  message: string;
}

export interface BerthRadarVessel {
  id: number;
  name: string;
  imo_number: string | null;
  call_sign: string | null;
  flag: string;
  type: string;
  type_label: string;
  length_overall: number | null;
  gross_tonnage: number | null;
  shipping_agency_name: string | null;
}

export interface BerthRadarMovement {
  id: number;
  reference_number: string | null;
  spb_number: string | null;
  spb_date: string | null;
  movement_type: MovementType;
  status: MovementStatus;
  status_label: string;
  voyage_phase: VoyagePhase;
  voyage_phase_label: string;
  voyage_phase_tone: VoyageTone;
  voyage_progress: number;
  route_label: string;
  eta: string | null;
  ata: string | null;
  atb: string | null;
  etd: string | null;
  atd: string | null;
  berthed_at: string | null;
  departure_at: string | null;
  berth_minutes: number | null;
  purpose: string | null;
  cargo_description: string | null;
  cargo_tonnage: number | null;
  crew_count: number;
  passenger_count: number;
}

export interface BerthRadar {
  id: number;
  port_id: number;
  port?: Port | null;
  code: string;
  name: string;
  display_name: string;
  type: string;
  type_label: string;
  length_m: number | null;
  depth_m: number | null;
  capacity_gt: number | null;
  is_active: boolean;
  availability_status: 'available' | 'occupied' | 'maintenance';
  availability_label: string;
  occupancy_percent: number;
  is_over_capacity: boolean;
  vessel: BerthRadarVessel | null;
  movement: BerthRadarMovement | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface DashboardV2Stats {
  total_ships_berthed: number;
  occupancy_rate: number;
  occupied_berths: number;
  available_berths: number;
  maintenance_berths: number;
  total_berths: number;
  active_berths: number;
  eta_today: number;
  etd_today: number;
  pending_spb: number;
  ready_departure: number;
  total_tonnage_month: number;
  tonnage_unit: string;
  total_vessels: number;
  documents_expiring_30_days: number;
  generated_at: string;
  timezone: string;
}

export interface DashboardV2Port {
  id: number;
  code: string;
  name: string;
  city: string;
}

export interface DashboardOverviewV2 {
  stats: DashboardV2Stats;
  port: DashboardV2Port | null;
  berths: BerthRadar[];
  traffic_chart: TrafficDay[];
  active_vessels: VesselMovement[];
  recent_movements: VesselMovement[];
  capabilities: Capabilities;
}

export interface QuickStatusInput {
  action?: QuickActionName | 'auto';
}
