export type ProgrammeType = "event" | "campaign" | "project" | "cycle";

export type ProgrammeStatus =
  | "planned"
  | "active"
  | "completed"
  | "cancelled";

export interface Programme {
  id: number;
  department_id: number;
  template_id: number | null;
  type: ProgrammeType;
  name: string;
  location: string | null;
  tier: string | null;
  start_date: string | null;
  end_date: string | null;
  status: ProgrammeStatus;
  date_status: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface TemplatePhase {
  id: number;
  template_id: number;
  phase_no: number;
  name: string;
  window_start_days: number;
  window_end_days: number;
  day_band: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface TemplateItem {
  id: number;
  template_id: number;
  phase_id: number;
  ref: string;
  title: string;
  area_key: string | null;
  owner_role: string | null;
  offset_days: number;
  created_at: string | null;
  updated_at: string | null;
}

export interface ProgrammeTemplate {
  id: number;
  department_id: number;
  name: string;
  type: ProgrammeType;
  phases?: TemplatePhase[];
  items?: TemplateItem[];
  created_at: string | null;
  updated_at: string | null;
}

export type RiskRating = "red" | "amber" | "green";

export type RiskStatus = "open" | "mitigating" | "closed";

export interface Risk {
  id: number;
  programme_id: number;
  title: string;
  area_key: string | null;
  rating: RiskRating;
  owner_id: number | null;
  mitigation: string | null;
  deadline: string | null;
  trigger: string | null;
  escalation_route: string | null;
  status: RiskStatus;
  incomplete: boolean;
  created_at: string | null;
  updated_at: string | null;
}

export type CommitmentStatus =
  | "open"
  | "in_progress"
  | "delivered"
  | "waived";

export interface Commitment {
  id: number;
  programme_id: number;
  outcome_type: string | null;
  counterparty: string | null;
  owner_id: number | null;
  next_action: string | null;
  deadline: string | null;
  status: CommitmentStatus;
  pathway_stage: string | null;
  proof_data: string | null;
  proof_testimony: string | null;
  proof_artefact: string | null;
  proof_story: string | null;
  system_record_ref: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export type ReviewType = 90 | 180 | 365;

export type ReviewStatus = "scheduled" | "held" | "waived";

export interface Review {
  id: number;
  programme_id: number;
  review_type: ReviewType;
  due_date: string;
  status: ReviewStatus;
  decision: string | null;
  held_on: string | null;
  question: string | null;
  outcome_summary: string | null;
  proof_link: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export type ImportJobStatus =
  | "uploaded"
  | "previewed"
  | "committed"
  | "failed";

export interface ImportJob {
  id: number;
  department_id: number;
  created_by: number;
  source_type: string;
  file_name: string;
  stored_path: string;
  mapping: Record<string, string | null> | null;
  status: ImportJobStatus;
  report: Record<string, unknown> | null;
  created_at: string | null;
  updated_at: string | null;
}

export type ReadinessRag =
  | "green"
  | "amber"
  | "red"
  | "to_verify";

export interface Readiness {
  programme_id: number;
  days_to_go: number | null;
  due_to_date: number;
  done: number;
  readiness_pct: string;
  target_pct: string;
  rag: ReadinessRag;
  overdue: number;
  to_verify: number;
  phase_today: { id: number; name: string; phase_no: number } | null;
}

export interface LookupList {
  id: number;
  department_id: number;
  list_key: string;
  options: string[];
  created_at: string | null;
  updated_at: string | null;
}

export const IMPORT_MAPPING_FIELDS = [
  "ref",
  "title",
  "area_key",
  "owner_role",
  "offset_days",
  "due_date",
  "status",
  "programme_name",
] as const;

export type ImportMappingField = (typeof IMPORT_MAPPING_FIELDS)[number];

export interface ImportPreviewRow {
  row: number;
  data: Record<string, string | null>;
  problems: Array<{ row: number; code: string; message: string }>;
}

export interface ImportPreviewResponse {
  import_job: ImportJob;
  rows: ImportPreviewRow[];
  problems: Array<{ row: number; code: string; message: string }>;
}