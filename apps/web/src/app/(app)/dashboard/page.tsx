"use client";

import { useQueries } from "@tanstack/react-query";
import Link from "next/link";
import {
  CheckSquare,
  FolderKanban,
  ListTodo,
  Target,
} from "lucide-react";
import { useAuth } from "@/components/auth-provider";
import { MetricChart } from "@/components/charts/metric-chart";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { apiFetch } from "@/lib/api";
import { unwrapOne } from "@/lib/performance-utils";
import type { ChartQueryResponse } from "@/types/dashboards";

const shortcuts = [
  {
    href: "/goals",
    label: "Goals",
    description: "Track org, department and individual progress",
    icon: Target,
  },
  {
    href: "/tasks",
    label: "Tasks",
    description: "Due dates, extensions and completion history",
    icon: ListTodo,
  },
  {
    href: "/programmes",
    label: "Programmes",
    description: "Checklist readiness and RAG status",
    icon: FolderKanban,
  },
  {
    href: "/routines",
    label: "Routines",
    description: "Today’s checks and completion history",
    icon: CheckSquare,
  },
];

async function fetchMetricChart(
  metricKey: string,
): Promise<ChartQueryResponse | null> {
  try {
    const res = await apiFetch<{ data: ChartQueryResponse } | ChartQueryResponse>(
      "/api/v1/charts/query",
      {
        method: "POST",
        body: JSON.stringify({ metric_key: metricKey, type: "bar" }),
      },
    );
    return unwrapOne(res);
  } catch {
    return null;
  }
}

function CompactMetricStrip({
  label,
  data,
  loading,
}: {
  label: string;
  data: ChartQueryResponse | null | undefined;
  loading: boolean;
}) {
  const series = data?.series ?? [];
  return (
    <div className="surface-card flex min-h-[9rem] flex-col p-3">
      <p className="section-label">{label}</p>
      {loading ? (
        <p className="mt-3 text-xs text-muted-foreground">Loading…</p>
      ) : series.length > 0 ? (
        <MetricChart series={series} type="bar" height={120} className="mt-1" />
      ) : (
        <p className="mt-3 text-xs text-muted-foreground">No data yet</p>
      )}
    </div>
  );
}

export default function DashboardPage() {
  const { user } = useAuth();

  const [tasksChart, evidenceChart] = useQueries({
    queries: [
      {
        queryKey: ["dashboard-strip", "tasks_by_status"],
        queryFn: () => fetchMetricChart("tasks_by_status"),
      },
      {
        queryKey: ["dashboard-strip", "evidence_by_status"],
        queryFn: () => fetchMetricChart("evidence_by_status"),
      },
    ],
  });

  return (
    <div className="space-y-6">
      <PageHeader
        title="My Dashboard"
        description="Your workspace for goals, tasks, programmes and routines."
        actions={
          <Link
            href="/tasks"
            className="inline-flex h-8 cursor-pointer items-center rounded-md bg-accent px-3 text-xs font-semibold text-accent-foreground transition-all duration-200 hover:-translate-y-px hover:bg-accent/90"
          >
            Open tasks
          </Link>
        }
      />

      <div className="stagger-in grid gap-3 md:grid-cols-3">
        <div className="surface-card p-4">
          <p className="section-label">Signed in as</p>
          <p className="mt-2 text-lg font-semibold">{user?.name}</p>
          <p className="text-sm text-muted-foreground">{user?.email}</p>
        </div>
        <div className="surface-card p-4">
          <p className="section-label">Role</p>
          <div className="mt-3 flex flex-wrap gap-1.5">
            {(user?.roles ?? []).map((role) => (
              <Badge key={role} variant="default">
                {role}
              </Badge>
            ))}
            {(user?.roles?.length ?? 0) === 0 ? (
              <Badge variant="secondary">Unassigned</Badge>
            ) : null}
          </div>
        </div>
        <div className="surface-card p-4">
          <p className="section-label">Department</p>
          <p className="mt-2 text-lg font-semibold">
            {user?.department?.name || "Not assigned yet"}
          </p>
          <p className="mt-1 text-xs text-muted-foreground">
            Admins can update department and role after first sign-in.
          </p>
        </div>
      </div>

      <section className="space-y-3">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <h2 className="text-sm font-semibold tracking-tight">At a glance</h2>
          <Link
            href="/dashboards"
            className="text-xs font-semibold text-primary hover:underline"
          >
            Full dashboards
          </Link>
        </div>
        <div className="grid gap-3 md:grid-cols-2">
          <CompactMetricStrip
            label="Tasks by status"
            data={tasksChart.data}
            loading={tasksChart.isLoading}
          />
          <CompactMetricStrip
            label="Evidence by status"
            data={evidenceChart.data}
            loading={evidenceChart.isLoading}
          />
        </div>
      </section>

      <section className="space-y-3">
        <div className="flex items-center justify-between">
          <h2 className="text-sm font-semibold tracking-tight">Quick links</h2>
          <Badge variant="outline">Phase 3</Badge>
        </div>
        <div className="stagger-in grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
          {shortcuts.map((item) => {
            const Icon = item.icon;
            return (
              <Link
                key={item.href}
                href={item.href}
                className="surface-card group cursor-pointer p-4 transition-colors duration-150 hover:border-primary/40 hover:bg-primary/[0.03]"
              >
                <div className="flex h-9 w-9 items-center justify-center rounded-md bg-primary/10 text-primary transition-colors group-hover:bg-primary group-hover:text-primary-foreground">
                  <Icon className="h-4 w-4" />
                </div>
                <p className="mt-3 text-sm font-semibold">{item.label}</p>
                <p className="mt-1 text-xs leading-relaxed text-muted-foreground">
                  {item.description}
                </p>
              </Link>
            );
          })}
        </div>
      </section>
    </div>
  );
}
