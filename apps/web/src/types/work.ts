export type GoalLevel = "organization" | "department" | "individual";

export interface Goal {
  id: number;
  level: GoalLevel;
  parent_goal_id: number | null;
  period_id: number;
  period_closed?: boolean;
  department_id: number | null;
  owner_user_id: number;
  title: string;
  description: string | null;
  target_value: string | number | null;
  unit: string | null;
  current_value: string | number | null;
  weight: string | number;
  status: string;
  progress_override: string | number | null;
  progress_override_reason: string | null;
  progress?: number | string | null;
}

export type TaskStatus =
  | "not_started"
  | "in_progress"
  | "blocked"
  | "done"
  | "to_verify"
  | "n_a";
export type TaskPriority = "low" | "medium" | "high";
export type TaskLateness = "on_time" | "late" | "late_extension_approved";

export interface Task {
  id: number;
  goal_id: number | null;
  programme_id: number | null;
  template_item_id: number | null;
  ref: string | null;
  phase_id: number | null;
  area_key: string | null;
  owner_role: string | null;
  bucket_id: number | null;
  assignee_id: number | null;
  assignee_name?: string | null;
  can_update?: boolean;
  can_extend?: boolean;
  created_by: number;
  title: string;
  description: string | null;
  priority: TaskPriority;
  status: TaskStatus;
  start_date: string | null;
  baseline_due_date: string;
  due_date: string;
  completed_at: string | null;
  estimated_hours: string | number | null;
  lateness?: TaskLateness;
}

export interface TaskEvent {
  id: number;
  task_id: number;
  actor_id: number | null;
  type: string;
  old_value: Record<string, unknown> | null;
  new_value: Record<string, unknown> | null;
  created_at: string | null;
}

export interface ExtensionRequest {
  id: number;
  task_id: number;
  requested_by: number;
  old_due_date: string;
  new_due_date: string;
  reason: string;
  status: "pending" | "approved" | "rejected";
  workflow_instance_id: number | null;
}

export interface ApprovalItem {
  extension_request: ExtensionRequest;
  task: Task;
  workflow_instance_id: number | null;
}

export interface ScheduleItem {
  id: number;
  user_id: number;
  date: string;
  start_time: string;
  end_time: string;
  task_id: number | null;
  description: string | null;
  status: "planned" | "done";
  notes: string | null;
}

export interface TaskBucket {
  id: number;
  department_id: number;
  name: string;
  description: string | null;
  sort_order: number;
}

export interface AppNotification {
  id: number;
  user_id: number;
  type: string;
  payload: Record<string, unknown> | null;
  read_at: string | null;
  created_at: string | null;
}
