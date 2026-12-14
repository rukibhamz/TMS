"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { FormEvent, useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { MetricChart } from "@/components/charts/metric-chart";
import { WidgetDataTable } from "@/components/dashboards/widget-data-table";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonVariants } from "@/components/ui/button";
import { allPages, apiFetch, apiUrl } from "@/lib/api";
import { unwrapOne } from "@/lib/performance-utils";
import { unwrapSavedChart } from "@/lib/dashboard-utils";
import type { Department } from "@/types/api";
import type {
  ChartQueryRequest,
  ChartQueryResponse,
  ChartVisualType,
  SavedChart,
} from "@/types/dashboards";
import { CHART_BUILDER_METRICS } from "@/types/dashboards";

function tableRowsFromQuery(result: ChartQueryResponse | null) {
  if (!result) return [];
  if (result.rows?.length) return result.rows;
  if (result.series?.length) {
    return result.series.map((point) => ({
      name: point.name ?? point.label,
      value: point.value,
      ...Object.fromEntries(
        Object.entries(point).filter(
          ([k]) => !["name", "value", "label"].includes(k),
        ),
      ),
    }));
  }
  return [];
}

export default function ChartBuilderPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const [metricKey, setMetricKey] = useState(
    CHART_BUILDER_METRICS[0]?.key ?? "",
  );
  const [chartType, setChartType] = useState<ChartVisualType>("bar");
  const [departmentId, setDepartmentId] = useState("");
  const [chartName, setChartName] = useState("");
  const [result, setResult] = useState<ChartQueryResponse | null>(null);
  const [queryError, setQueryError] = useState(false);

  const isAdmin = hasRole("admin");

  const departmentsQuery = useQuery({
    queryKey: ["departments"],
    queryFn: () => allPages<Department>("/api/v1/departments"),
    enabled: isAdmin,
  });

  const savedQuery = useQuery({
    queryKey: ["saved-charts"],
    queryFn: async ({ signal }) =>
      (await allPages<SavedChart>("/api/v1/charts", signal)).data,
  });

  const runQuery = useMutation({
    mutationFn: async () => {
      const filters: ChartQueryRequest["filters"] = {};
      const dept =
        departmentId || (user?.department_id ? String(user.department_id) : "");
      if (dept) filters.department_id = Number(dept);

      const body: ChartQueryRequest = {
        metric_key: metricKey,
        chart_type: chartType,
        filters: Object.keys(filters).length ? filters : undefined,
      };
      const res = await apiFetch<
        { data: ChartQueryResponse } | ChartQueryResponse
      >("/api/v1/charts/query", { method: "POST", body: JSON.stringify(body) });
      return unwrapOne(res);
    },
    onSuccess: (data) => {
      setResult(data);
      setQueryError(false);
    },
    onError: () => {
      setResult(null);
      setQueryError(true);
    },
  });

  const saveChart = useMutation({
    mutationFn: async () => {
      const filters: ChartQueryRequest["filters"] = {};
      const dept =
        departmentId || (user?.department_id ? String(user.department_id) : "");
      if (dept) filters.department_id = Number(dept);

      const name =
        chartName.trim() ||
        CHART_BUILDER_METRICS.find((m) => m.key === metricKey)?.label ||
        metricKey;

      const res = await apiFetch<{ data: SavedChart } | SavedChart>(
        "/api/v1/charts",
        {
          method: "POST",
          body: JSON.stringify({
            title: name,
            definition: {
              measure: metricKey,
              chart_type: chartType,
              filters: Object.keys(filters).length ? filters : undefined,
              title: name,
            },
          }),
        },
      );
      return unwrapSavedChart(res);
    },
    onSuccess: () => {
      setChartName("");
      queryClient.invalidateQueries({ queryKey: ["saved-charts"] });
    },
  });

  const tableRows = useMemo(() => tableRowsFromQuery(result), [result]);
  const series = result?.series ?? [];

  function onSubmit(e: FormEvent) {
    e.preventDefault();
    runQuery.mutate();
  }

  const departments = departmentsQuery.data?.data ?? [];
  const csv = new URLSearchParams({ metric_key: metricKey });
  if (departmentId || user?.department_id)
    csv.set(
      "filters[department_id]",
      departmentId || String(user?.department_id),
    );

  return (
    <div className="space-y-6">
      <PageHeader
        title="Chart builder"
        description="Query the metrics layer, preview a chart and table, then save to your catalogue."
        actions={
          <Link
            href="/dashboards"
            className={buttonVariants({ variant: "outline", size: "sm" })}
          >
            Dashboards
          </Link>
        }
      />

      <form
        onSubmit={onSubmit}
        className="surface-card flex flex-wrap items-end gap-3 p-4"
      >
        <label className="min-w-[12rem] flex-1 space-y-1 text-sm">
          <span className="text-muted-foreground">Metric</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={metricKey}
            disabled={runQuery.isPending}
            onChange={(e) => {
              setMetricKey(e.target.value);
              setResult(null);
              saveChart.reset();
            }}
          >
            {CHART_BUILDER_METRICS.map((m) => (
              <option key={m.key} value={m.key}>
                {m.label}
              </option>
            ))}
          </select>
        </label>

        {isAdmin ? (
          <label className="min-w-[10rem] space-y-1 text-sm">
            <span className="text-muted-foreground">Department</span>
            <select
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={departmentId}
              disabled={runQuery.isPending}
              onChange={(e) => {
                setDepartmentId(e.target.value);
                setResult(null);
                saveChart.reset();
              }}
            >
              <option value="">My department</option>
              {departments.map((d) => (
                <option key={d.id} value={String(d.id)}>
                  {d.name}
                </option>
              ))}
            </select>
          </label>
        ) : null}

        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Chart type</span>
          <select
            className="block h-10 rounded-md border border-border bg-background px-3"
            value={chartType}
            onChange={(e) => setChartType(e.target.value as ChartVisualType)}
          >
            <option value="bar">Bar</option>
            <option value="line">Line</option>
          </select>
        </label>

        <Button type="submit" disabled={runQuery.isPending || !metricKey}>
          {runQuery.isPending ? "Running…" : "Run query"}
        </Button>
      </form>

      {queryError ? (
        <div className="surface-card p-4 text-sm text-muted-foreground">
          {runQuery.error?.message || "The chart could not load. Try again."}
        </div>
      ) : null}

      {result ? (
        <div className="space-y-4">
          <div className="flex flex-wrap items-center gap-2">
            <h2 className="text-lg font-semibold">Preview</h2>
            <Badge variant="outline">{result.metric_key}</Badge>
            <a
              className={buttonVariants({ variant: "outline", size: "sm" })}
              href={apiUrl(`/api/v1/charts/export.csv?${csv}`)}
            >
              Export CSV
            </a>
            {result.type ? (
              <Badge variant="secondary" className="normal-case">
                {result.type}
              </Badge>
            ) : null}
          </div>

          {result.type === "scalar" || result.value != null ? (
            <div className="surface-card p-4">
              <p className="section-label">Value</p>
              <p className="mt-2 text-3xl font-bold text-primary">
                {result.value ?? "—"}
              </p>
            </div>
          ) : null}

          {series.length > 0 ? (
            <div className="surface-card p-4">
              <MetricChart series={series} type={chartType} />
            </div>
          ) : null}

          {tableRows.length > 0 ? (
            <div className="surface-card space-y-3 p-4">
              <h3 className="text-sm font-semibold">Data table</h3>
              <WidgetDataTable rows={tableRows} />
            </div>
          ) : null}

          {series.length === 0 &&
          tableRows.length === 0 &&
          result.value == null ? (
            <div className="surface-card p-4 text-sm text-muted-foreground">
              Query returned no chartable data.
            </div>
          ) : null}

          <div className="surface-card flex flex-wrap items-end gap-3 p-4">
            <label className="min-w-[14rem] flex-1 space-y-1 text-sm">
              <span className="text-muted-foreground">Save as</span>
              <input
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                placeholder="Chart name"
                value={chartName}
                onChange={(e) => setChartName(e.target.value)}
              />
            </label>
            <Button
              type="button"
              variant="accent"
              disabled={saveChart.isPending}
              onClick={() => saveChart.mutate()}
            >
              {saveChart.isPending ? "Saving…" : "Save chart"}
            </Button>
          </div>
          {saveChart.isError ? (
            <p className="text-sm text-muted-foreground">
              Could not save — check permissions or try again.
            </p>
          ) : null}
          {saveChart.isSuccess ? (
            <p className="text-sm text-success">Chart saved.</p>
          ) : null}
        </div>
      ) : null}

      <section className="space-y-3">
        <h2 className="text-sm font-semibold tracking-tight">Saved charts</h2>
        {savedQuery.isLoading ? (
          <p className="text-sm text-muted-foreground">Loading…</p>
        ) : null}
        {savedQuery.isError ? (
          <p className="text-sm text-muted-foreground">
            Could not load saved charts. Refresh to try again.
          </p>
        ) : null}
        {(savedQuery.data?.length ?? 0) > 0 ? (
          <ul className="divide-y divide-border surface-card overflow-hidden">
            {savedQuery.data?.map((chart) => (
              <li
                key={chart.id}
                className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm"
              >
                <div>
                  <span className="font-medium">{chart.title}</span>
                  <span className="mt-0.5 block text-xs text-muted-foreground">
                    {chart.definition.measure.replaceAll("_", " ")} ·{" "}
                    {chart.definition.chart_type}
                  </span>
                </div>
                <Button
                  variant="outline"
                  size="sm"
                  disabled={runQuery.isPending}
                  onClick={() => {
                    setMetricKey(chart.definition.measure);
                    setChartType(chart.definition.chart_type);
                    setDepartmentId(
                      String(chart.definition.filters?.department_id ?? ""),
                    );
                    setResult(null);
                    saveChart.reset();
                    window.scrollTo({ top: 0 });
                  }}
                >
                  Load settings
                </Button>
              </li>
            ))}
          </ul>
        ) : savedQuery.isSuccess ? (
          <p className="text-sm text-muted-foreground">No saved charts yet.</p>
        ) : null}
      </section>
    </div>
  );
}
