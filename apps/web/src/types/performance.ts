export type EvidenceStatus = "pending" | "verified" | "returned";

export type EvidenceAttachableType = "task" | "schedule_item" | "goal";

export interface Evidence {
  id: number;
  attachable_type: string;
  attachable_id: number;
  uploaded_by: number;
  file_name: string;
  mime_type: string | null;
  size_bytes: number | null;
  sha256?: string | null;
  note: string | null;
  status: EvidenceStatus;
  verified_by: number | null;
  verified_at: string | null;
  return_reason: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export interface ScorecardMeasure {
  id: number;
  definition_id?: number;
  name: string;
  weight?: string | number | null;
  target?: string | number | null;
  source_type: string;
  metric_key?: string | null;
  sort_order?: number;
}

export interface ScorecardDefinition {
  id: number;
  role: string;
  scoring_style: string;
  name: string;
  version?: number;
  active?: boolean;
  measures?: ScorecardMeasure[];
}

export interface ScorecardEntry {
  id: number;
  user_id: number;
  definition_id: number;
  week_ending: string;
  values: Record<string, unknown>;
  score: string | number;
  rag?: string | null;
  serious_failure?: boolean;
  entered_by?: number;
  created_at?: string | null;
  updated_at?: string | null;
  definition?: ScorecardDefinition;
  user?: { id: number; name: string };
}

export interface AppraisalCriterion {
  id: number;
  cycle_id: number;
  name: string;
  description?: string | null;
  weight: string | number;
}

export interface AppraisalCycle {
  id: number;
  period_id: number;
  name: string;
  status: string;
  opens_on?: string | null;
  closes_on?: string | null;
  criteria?: AppraisalCriterion[];
  period?: { id: number; name: string };
}

export interface AppraisalScore {
  id?: number;
  appraisal_id?: number;
  criterion_id: number;
  score: string | number;
  comment?: string | null;
  criterion?: AppraisalCriterion;
}

export interface Appraisal {
  id: number;
  cycle_id: number;
  user_id: number;
  appraiser_id: number;
  status: string;
  total_score?: string | number | null;
  summary?: string | null;
  submitted_at?: string | null;
  acknowledged_at?: string | null;
  disputed_at?: string | null;
  dispute_reason?: string | null;
  finalized_at?: string | null;
  cycle?: AppraisalCycle;
  user?: { id: number; name: string };
  appraiser?: { id: number; name: string };
  scores?: AppraisalScore[];
}

export interface KpiSnapshot {
  id?: number | null;
  source?: "live" | "snapshot";
  entity_type: string;
  entity_id: number;
  period_id: number;
  metrics: Record<string, unknown>;
  score: string | number;
  computed_at: string;
  period?: { id: number; name: string };
}
