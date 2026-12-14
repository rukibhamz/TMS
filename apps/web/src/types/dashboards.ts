/** Widget kinds returned by GET /dashboards/{id}/data */
export type DashboardWidgetType =
  | "tile"
  | "rag_table"
  | "discipline_table"
  | "chart"
  | "bar"
  | "line";

export type ChartVisualType = "bar" | "line";

export interface Dashboard {
  id: number;
  department_id: number | null;
  name: string;
  layout?: Record<string, unknown> | null;
  created_at?: string;
  updated_at?: string;
}

export interface DashboardWidget {
  id: string | number;
  type: DashboardWidgetType;
  title: string;
  metric_key: string;
  data: WidgetData;
  metric?: WidgetData;
}

export interface DashboardDataPayload {
  as_of: string;
  widgets: DashboardWidget[];
}

export type WidgetData =
  | TileWidgetData
  | TableWidgetData
  | ChartWidgetData
  | Record<string, unknown>;

export interface TileWidgetData {
  value?: number | string;
  label?: string;
  unit?: string;
  status?: "ok" | "warning" | "danger" | string;
}

export interface TableWidgetData {
  columns?: TableColumn[];
  rows: Record<string, string | number | null>[];
}

export interface TableColumn {
  key: string;
  label: string;
}

export interface ChartWidgetData {
  type?: ChartVisualType;
  series?: ChartSeriesPoint[];
  rows?: Record<string, string | number | null>[];
}

export interface ChartSeriesPoint {
  name: string;
  value: number;
  [seriesKey: string]: string | number;
}

export interface ChartQueryRequest {
  metric_key: string;
  chart_type?: ChartVisualType;
  filters?: ChartQueryFilters;
}

export interface ChartQueryFilters {
  department_id?: number | null;
  period_id?: number | null;
  programme_id?: number | null;
  user_id?: number | null;
  [key: string]: string | number | boolean | null | undefined;
}

export interface ChartQueryResponse {
  metric_key: string;
  type: ChartVisualType | "scalar" | "table";
  series?: ChartSeriesPoint[];
  rows?: Record<string, string | number | null>[];
  value?: number | string;
}

export interface SavedChartDefinition {
  measure: string;
  chart_type: ChartVisualType;
  filters?: ChartQueryFilters;
  title?: string;
}

export interface SavedChart {
  id: number;
  title: string;
  owner_id: number;
  dashboard_id: number | null;
  definition: SavedChartDefinition;
  created_at?: string;
  updated_at?: string;
}

/** Metrics exposed in the chart builder (v1 catalogue subset). */
export const CHART_BUILDER_METRICS: { key: string; label: string }[] = [
  { key: "tasks_by_status", label: "Tasks by status" },
  { key: "evidence_by_status", label: "Evidence by status" },
  { key: "tasks_on_time_trend", label: "On-time rate trend" },
  { key: "goal_progress", label: "Goal progress" },
  { key: "scorecard_weekly_trend", label: "Weekly scorecard trend" },
  { key: "risks_by_rating", label: "Risks by rating" },
  { key: "routine_completion_rate", label: "Routine completion rate" },
  { key: "overdue_tasks", label: "Overdue tasks" },
];
