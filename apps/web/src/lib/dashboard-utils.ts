import type {
  ChartSeriesPoint,
  ChartWidgetData,
  TableWidgetData,
  TileWidgetData,
  WidgetData,
} from "@/types/dashboards";
import { unwrapList, unwrapOne } from "@/lib/performance-utils";
import type { Dashboard, DashboardDataPayload, SavedChart } from "@/types/dashboards";

export function unwrapDashboardList(
  payload: { data: Dashboard[] } | Dashboard[],
): Dashboard[] {
  return unwrapList(payload);
}

export function unwrapDashboard(
  payload: { data: Dashboard } | Dashboard,
): Dashboard {
  return unwrapOne(payload);
}

export function unwrapDashboardData(
  payload: { data: DashboardDataPayload } | DashboardDataPayload,
): DashboardDataPayload {
  const dashboard = unwrapOne(payload);
  return {
    ...dashboard,
    widgets: dashboard.widgets.map(widget => ({
      ...widget,
      title: widget.title || widget.metric_key.replaceAll("_", " "),
      data: widget.metric ?? widget.data,
    })),
  };
}

export function unwrapSavedChart(
  payload: { data: SavedChart } | SavedChart,
): SavedChart {
  return unwrapOne(payload);
}

export function isTableWidgetData(data: WidgetData): data is TableWidgetData {
  return (
    typeof data === "object" &&
    data !== null &&
    "rows" in data &&
    Array.isArray((data as TableWidgetData).rows)
  );
}

export function isTileWidgetData(data: WidgetData): data is TileWidgetData {
  return (
    typeof data === "object" &&
    data !== null &&
    ("value" in data || "label" in data)
  );
}

export function chartDataFromWidget(data: WidgetData): ChartWidgetData | null {
  if (typeof data !== "object" || data === null) return null;
  const d = data as ChartWidgetData;
  if (d.series?.length || d.rows?.length) return d;
  if (Array.isArray(data)) {
    return { series: data as ChartSeriesPoint[] };
  }
  return null;
}

export function tableRowsFromWidget(data: WidgetData): TableWidgetData | null {
  if (isTableWidgetData(data)) return data;
  const chart = chartDataFromWidget(data);
  if (chart?.rows?.length) {
    return { rows: chart.rows };
  }
  return null;
}

export function tileValueFromWidget(data: WidgetData): number | string | null {
  if (typeof data === "number" || typeof data === "string") return data;
  if (isTileWidgetData(data) && data.value != null) return data.value;
  if (typeof data === "object" && data !== null && "value" in data) {
    const v = (data as TileWidgetData).value;
    return v != null ? v : null;
  }
  return null;
}

export function inferSeriesKeys(series: ChartSeriesPoint[]): string[] {
  if (series.length === 0) return [];
  const sample = series[0];
  return Object.keys(sample).filter((k) => k !== "name" && k !== "value" && typeof sample[k] === "number");
}

export const CHART_TEAL = "hsl(173, 80%, 32%)";
export const CHART_PALETTE = [
  CHART_TEAL,
  "hsl(173, 55%, 42%)",
  "hsl(25, 95%, 53%)",
  "hsl(199, 89%, 40%)",
  "hsl(142, 55%, 40%)",
];
