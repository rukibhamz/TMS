import type { User } from "@/types/api";

export type RoutineFrequency = "daily" | "weekly" | "monthly";
export type RoutineCheckStatus = "pending" | "done" | "skipped" | "missed";

export interface RoutineTemplate {
  id: number;
  department_id: number;
  frequency: RoutineFrequency;
  when_text: string | null;
  check_text: string;
  owner_role: string;
  assignee_user_id: number | null;
  active: boolean;
}

export interface RoutineCheck {
  id: number;
  template_id: number;
  user_id: number;
  occurrence_on: string;
  status: RoutineCheckStatus;
  done_by: number | null;
  done_at: string | null;
  note: string | null;
  template?: RoutineTemplate;
  user?: User;
}
