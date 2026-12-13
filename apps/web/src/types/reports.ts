export type ActivityRange = "daily" | "weekly" | "monthly";

export interface ActivityReportData {
  user: {
    id: number;
    name: string;
    email: string;
    department_id: number | null;
  };
  range_type: ActivityRange;
  period_start: string;
  period_end: string;
  generated_at: string;
  totals: {
    tasks_completed: number;
    tasks_late: number;
    schedule_items_done: number;
    routines_done: number;
    working_days: number;
    estimated_hours: number;
  };
  tasks: Array<{
    id: number;
    title: string;
    priority: string;
    completed_at: string | null;
    baseline_due_date: string;
    due_date: string;
    estimated_hours: string | number | null;
    late: boolean;
  }>;
  schedule_items: Array<{
    id: number;
    date: string | null;
    start_time: string;
    end_time: string;
    description: string | null;
    task_id: number | null;
  }>;
  routines: Array<{
    id: number;
    occurrence_on: string | null;
    check_text: string | null;
    done_at: string | null;
    note: string | null;
  }>;
  narrative: string;
}

export interface SavedActivityReport {
  id: number;
  user_id: number;
  generated_by: number;
  range_type: ActivityRange;
  period_start: string;
  period_end: string;
  summary: ActivityReportData;
  generated_at: string | null;
}
