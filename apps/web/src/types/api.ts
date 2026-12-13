export type RoleName =
  | "staff"
  | "hod"
  | "executive"
  | "hr"
  | "finance"
  | "admin";

export interface Department {
  id: number;
  name: string;
  parent_id: number | null;
  head_user_id: number | null;
}

export interface Period {
  id: number;
  name: string;
  type: "quarter" | "year";
  starts_on: string;
  ends_on: string;
  status: "open" | "closed";
}

export interface User {
  id: number;
  name: string;
  email: string;
  job_title: string | null;
  status: string;
  department_id: number | null;
  manager_id: number | null;
  department?: Department | null;
  roles?: RoleName[];
}

export interface AuditLog {
  id: number;
  actor_id: number | null;
  action: string;
  entity_type: string | null;
  entity_id: number | null;
  ip: string | null;
  metadata: Record<string, unknown> | null;
  created_at: string;
}

export interface Paginated<T> {
  data: T[];
  meta?: {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
}
