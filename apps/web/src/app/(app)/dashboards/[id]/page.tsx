"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useParams } from "next/navigation";
import { MetricChart } from "@/components/charts/metric-chart";
import { WidgetDataTable } from "@/components/dashboards/widget-data-table";
import { WidgetTile } from "@/components/dashboards/widget-tile";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { buttonVariants } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import {
  chartDataFromWidget,
  tableRowsFromWidget,
  tileValueFromWidget,
  unwrapDashboard,
  unwrapDashboardData,
} from "@/lib/dashboard-utils";
import type {
  ChartVisualType,
  Dashboard,
  DashboardDataPayload,
  DashboardWidget,
} from "@/types/dashboards";

function widgetChartType(widget: DashboardWidget): ChartVisualType {
  if (widget.type === "line") return "line";
  if (widget.type === "bar") return "bar";
  const data = chartDataFromWidget(widget.data);
  if (data?.type === "line") return "line";
  return "bar";
}

function WidgetCard({ widget }: { widget: DashboardWidget }) {
  const table = tableRowsFromWidget(widget.data);
  const chart = chartDataFromWidget(widget.data);
  const tileVal = tileValueFromWidget(widget.data);
  const isTile =
    widget.type === "tile" ||
    (tileVal != null && !table?.rows?.length && !chart?.series?.length);

  const spanClass =
    widget.type === "rag_table" ||
    widget.type === "discipline_table" ||
    table?.rows?.length
      ? "md:col-span-2 xl:col-span-3"
      : "";

  if (isTile) {
    return (
      <WidgetTile
        title={widget.title}
        value={tileVal ?? "—"}
        subtitle={
          typeof widget.data === "object" &&
          widget.data !== null &&
          "label" in widget.data
            ? String((widget.data as { label?: string }).label ?? "")
            : undefined
        }
        status={
          typeof widget.data === "object" &&
          widget.data !== null &&
          "status" in widget.data
            ? String((widget.data as { status?: string }).status ?? "")
            : undefined
        }
        className={spanClass}
      />
    );
  }

  return (
    <section className={`surface-card space-y-3 p-4 ${spanClass}`}>
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="text-sm font-semibold">{widget.title}</h2>
        <Badge variant="outline" className="normal-case">
          {widget.metric_key}
        </Badge>
      </div>

      {(widget.type === "rag_table" ||
        widget.type === "discipline_table" ||
        table?.rows?.length) &&
      table ? (
        <WidgetDataTable rows={table.rows} columns={table.columns} />
      ) : null}

      {(widget.type === "chart" ||
        widget.type === "bar" ||
        widget.type === "line" ||
        chart?.series?.length) &&
      chart?.series?.length ? (
        <MetricChart series={chart.series} type={widgetChartType(widget)} />
      ) : null}

      {!table?.rows?.length && !chart?.series?.length ? (
        <p className="text-sm text-muted-foreground">No widget data yet.</p>
      ) : null}
    </section>
  );
}

export default function DashboardDetailPage() {
  const params = useParams();
  const id = params?.id as string;

  const metaQuery = useQuery({
    queryKey: ["dashboard", id],
    enabled: !!id,
    queryFn: async () => {
      const res = await apiFetch<{ data: Dashboard } | Dashboard>(
        `/api/v1/dashboards/${id}`,
      );
      return unwrapDashboard(res);
    },
  });

  const dataQuery = useQuery({
    queryKey: ["dashboard-data", id],
    enabled: !!id,
    queryFn: async () => {
      const res = await apiFetch<
        { data: DashboardDataPayload } | DashboardDataPayload
      >(`/api/v1/dashboards/${id}/data`);
      return unwrapDashboardData(res);
    },
  });

  const asOf = dataQuery.data?.as_of;
  const widgets = dataQuery.data?.widgets ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title={metaQuery.data?.name ?? "Dashboard"}
        description="Operational metrics and tables as of the latest snapshot."
        actions={
          <div className="flex flex-wrap gap-2">
            <Link
              href="/dashboards"
              className={buttonVariants({ variant: "outline", size: "sm" })}
            >
              All dashboards
            </Link>
            <Link
              href="/dashboards/charts"
              className={buttonVariants({ size: "sm" })}
            >
              Chart builder
            </Link>
          </div>
        }
      />

      {asOf ? (
        <p className="text-xs text-muted-foreground">
          As of{" "}
          <time dateTime={asOf}>{new Date(asOf).toLocaleString()}</time>
        </p>
      ) : dataQuery.isSuccess ? (
        <p className="text-xs text-muted-foreground">As-of time not reported.</p>
      ) : null}

      {dataQuery.isLoading || metaQuery.isLoading ? (
        <div className="surface-card p-4 text-sm text-muted-foreground">
          Loading dashboard data…
        </div>
      ) : null}

      {dataQuery.isError ? (
        <div className="surface-card p-4 text-sm text-muted-foreground">
          Could not load dashboard data. Check permissions or try again later.
        </div>
      ) : null}

      {widgets.length > 0 ? (
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {widgets.map((widget) => (
            <WidgetCard key={String(widget.id)} widget={widget} />
          ))}
        </div>
      ) : dataQuery.isSuccess && !dataQuery.isError ? (
        <div className="surface-card p-6 text-sm text-muted-foreground">
          This dashboard has no widgets yet.
        </div>
      ) : null}
    </div>
  );
}