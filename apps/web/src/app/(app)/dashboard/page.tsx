"use client";

import { useQuery } from "@tanstack/react-query";
import {
  ArrowUpRight,
  CalendarDays,
  CheckCircle2,
  Circle,
  ListChecks,
} from "lucide-react";
import Link from "next/link";
import { useAuth } from "@/components/auth-provider";
import { MetricChart } from "@/components/charts/metric-chart";
import { buttonVariants } from "@/components/ui/button";
import { allPages, apiFetch } from "@/lib/api";
import {
  byDueDate,
  matchesDue,
  openTask,
  scheduleQuery,
  taskQuery,
} from "@/lib/tasks";
import { localDay, monday, shortDay } from "@/lib/work-dates";
import type { Goal, ApprovalItem } from "@/types/work";
import type { ChartQueryResponse } from "@/types/dashboards";

function useMetric(metric: string, userId?: number) {
  return useQuery({
    queryKey: ["dashboard-strip", metric, userId],
    queryFn: async () => {
      const res = await apiFetch<{ data: ChartQueryResponse }>(
        "/api/v1/charts/query",
        {
          method: "POST",
          body: JSON.stringify({
            metric_key: metric,
            filters: { user_id: userId },
          }),
        },
      );
      return res.data;
    },
  });
}

function PanelHeading({ title, href }: { title: string; href: string }) {
  return (
    <h2>
      <Link
        className="flex items-center justify-between gap-2 border-b px-4 py-3 font-semibold hover:text-primary"
        href={href}
      >
        {title}
        <ArrowUpRight size={16} aria-hidden />
      </Link>
    </h2>
  );
}

function QueryState({
  loading,
  error,
  empty,
}: {
  loading: boolean;
  error: Error | null;
  empty: string;
}) {
  return (
    <p className="p-4 text-sm text-muted-foreground" role="status">
      {loading ? "Loading…" : error ? error.message : empty}
    </p>
  );
}

export default function DashboardPage() {
  const { user, hasRole } = useAuth();
  const today = localDay();
  const tasks = useQuery(taskQuery);
  const schedule = useQuery(scheduleQuery(user?.id, monday(today)));
  const goals = useQuery({
    queryKey: ["goals", "options"],
    queryFn: ({ signal }) => allPages<Goal>("/api/v1/goals", signal),
  });
  const manager = hasRole("hod", "admin");
  const approvals = useQuery({
    queryKey: ["approvals"],
    enabled: manager,
    queryFn: ({ signal }) =>
      allPages<ApprovalItem>("/api/v1/approvals", signal),
  });
  const kpi = useMetric("kpi_user", user?.id);
  const status = useMetric("tasks_by_status");
  const evidence = useMetric("evidence_by_status");
  const open = tasks.data?.data.filter(openTask).sort(byDueDate);
  const upcoming = open?.filter(
    (t) => matchesDue(t, "overdue", today) || matchesDue(t, "week", today),
  );
  const blocks = schedule.data?.data.filter((item) => item.date === today);
  const active = goals.data?.data.filter(
    (goal) => goal.status !== "archived" && !goal.period_closed,
  );
  const overview = [
    {
      name: "Overdue",
      value: open?.filter((t) => matchesDue(t, "overdue", today)).length,
      href: "/tasks?due=overdue",
      color: "text-red-700",
    },
    {
      name: "Due today",
      value: open?.filter((t) => matchesDue(t, "today", today)).length,
      href: "/tasks?due=today",
    },
    {
      name: "Blocked",
      value: open?.filter((t) => t.status === "blocked").length,
      href: "/tasks?status=blocked",
      color: "text-amber-800",
    },
    ...(manager
      ? [
          {
            name: "Extensions to review",
            value: approvals.data?.data.length,
            href: "/approvals",
          },
        ]
      : []),
    { name: "My KPI", value: kpi.data?.value, href: "/kpi" },
  ];

  return (
    <div className="space-y-5">
      <header className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p className="mb-1 text-sm text-muted-foreground">
            {new Date().toLocaleDateString("en-GB", {
              weekday: "long",
              day: "numeric",
              month: "long",
              year: "numeric",
            })}
          </p>
          <h1 className="page-title">My dashboard</h1>
          <p className="page-subtitle">
            {hasRole("admin", "executive", "hr")
              ? "Organisation"
              : manager
                ? user?.department?.name || "Department"
                : "Personal"}{" "}
            tasks and your daily schedule
          </p>
        </div>
        <Link className={buttonVariants({ variant: "accent" })} href="/tasks">
          <ListChecks size={16} />
          Open tasks
        </Link>
      </header>
      <div
        className={`surface-card grid grid-cols-2 overflow-hidden sm:grid-cols-4 ${manager ? "sm:grid-cols-5" : ""}`}
      >
        {overview.map((item) => (
          <Link
            key={item.name}
            href={item.href}
            className={`group border-b border-r p-4 transition-colors last:border-r-0 hover:bg-muted/50 focus-visible:ring-inset sm:border-b-0 ${manager ? "last:col-span-2 sm:last:col-span-1" : ""}`}
          >
            <span className="flex items-center justify-between gap-1 text-xs font-medium text-muted-foreground">
              {item.name}
              <ArrowUpRight size={14} className="shrink-0" />
            </span>
            <span
              className={`mt-2 block text-2xl font-bold tabular-nums ${item.value ? (item.color ?? "") : ""}`}
            >
              {item.value ?? "—"}
            </span>
          </Link>
        ))}
      </div>
      {approvals.error && (
        <p role="alert" className="text-sm text-destructive">
          Approvals could not load. {approvals.error.message}
        </p>
      )}
      <div className="grid gap-4 xl:grid-cols-[1.3fr_1fr]">
        <section className="surface-card min-w-0">
          <PanelHeading title="Overdue and due this week" href="/tasks" />
          {upcoming?.length ? (
            <ul className="divide-y">
              {upcoming.slice(0, 6).map((t) => (
                <li key={t.id}>
                  <Link
                    href={`/tasks?task=${t.id}`}
                    className="flex items-center gap-3 px-4 py-3 text-sm hover:bg-muted/40"
                  >
                    <Circle
                      className="shrink-0 text-muted-foreground"
                      size={15}
                    />
                    <div className="min-w-0 flex-1">
                      <p className="truncate font-semibold">{t.title}</p>
                      <p className="truncate text-xs text-muted-foreground">
                        {t.assignee_name || "Unassigned"} ·{" "}
                        {t.status.replaceAll("_", " ")}
                      </p>
                    </div>
                    <span
                      className={
                        matchesDue(t, "overdue", today)
                          ? "text-xs font-semibold text-red-700"
                          : "text-xs font-medium"
                      }
                    >
                      {t.due_date < today ? "Overdue · " : ""}
                      {t.due_date === today ? "Today" : shortDay(t.due_date)}
                    </span>
                  </Link>
                </li>
              ))}
            </ul>
          ) : (
            <QueryState
              loading={tasks.isLoading}
              error={tasks.error}
              empty="No outstanding tasks due through Sunday."
            />
          )}
          {upcoming && upcoming.length > 6 && (
            <Link
              href="/tasks"
              className="block border-t p-3 text-center text-sm text-primary"
            >
              See all tasks
            </Link>
          )}
        </section>
        <section className="surface-card min-w-0">
          <PanelHeading title="Today’s schedule" href="/schedule" />
          {blocks?.length ? (
            <ul className="divide-y">
              {blocks.map((block) => (
                <li
                  key={block.id}
                  className="flex items-start gap-3 px-4 py-3 text-sm"
                >
                  {block.status === "done" ? (
                    <CheckCircle2
                      aria-label="Done"
                      size={16}
                      className="mt-0.5 shrink-0 text-primary"
                    />
                  ) : (
                    <CalendarDays size={16} className="mt-0.5 shrink-0" />
                  )}
                  <time className="tabular-nums text-muted-foreground">
                    {block.start_time.slice(0, 5)}
                  </time>
                  <Link
                    className={`min-w-0 break-words hover:underline ${block.status === "done" ? "line-through" : ""}`}
                    href={
                      block.task_id
                        ? `/tasks?task=${block.task_id}`
                        : "/schedule"
                    }
                  >
                    {block.description || "Work block"}
                  </Link>
                </li>
              ))}
            </ul>
          ) : (
            <QueryState
              loading={schedule.isLoading}
              error={schedule.error}
              empty="No blocks scheduled today."
            />
          )}
        </section>
      </div>
      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        <section className="surface-card min-w-0">
          <PanelHeading title="Active goals" href="/goals" />
          {active?.length ? (
            active.slice(0, 4).map((g) => (
              <Link
                href={`/tasks?goal=${g.id}`}
                key={g.id}
                className="block px-4 py-2 text-sm hover:bg-muted/40"
              >
                <span className="flex justify-between gap-2">
                  <span className="truncate">{g.title}</span>
                  <span>
                    {g.progress == null
                      ? "—"
                      : Math.round(Number(g.progress) * 100) + "%"}
                  </span>
                </span>
                <progress
                  aria-label={g.title}
                  className="h-2 w-full accent-primary"
                  max={1}
                  value={Number(g.progress ?? 0)}
                />
              </Link>
            ))
          ) : (
            <QueryState
              loading={goals.isLoading}
              error={goals.error}
              empty="No goals in an open period."
            />
          )}
        </section>
        {[status, evidence].map((result, index) => (
          <section key={index} className="surface-card min-w-0">
            <PanelHeading
              title={index ? "Evidence by status" : "Tasks by status"}
              href={index ? "/evidence" : "/tasks"}
            />
            {result.data?.series?.some((p) => Number(p.value)) ? (
              <MetricChart
                series={result.data.series}
                type="bar"
                height={190}
                className="pt-3"
              />
            ) : (
              <QueryState
                loading={result.isLoading}
                error={result.error}
                empty={index ? "No evidence uploaded yet." : "No tasks yet."}
              />
            )}
          </section>
        ))}
      </div>
      <nav
        aria-label="More tools"
        className="flex flex-wrap gap-5 text-sm font-semibold text-primary"
      >
        <Link href="/dashboards">Team dashboards</Link>
        <Link href="/programmes">Programmes</Link>
        <Link href="/routines">Routines</Link>
        <Link href="/reports">Activity reports</Link>
      </nav>
    </div>
  );
}
