"use client";

import { localDay } from "@/lib/work-dates";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiFetch, apiUrl, ensureCsrfCookie } from "@/lib/api";
import type { ActivityRange, ActivityReportData, SavedActivityReport } from "@/types/reports";

type ListResponse<T> = { data: T[] };

function todayIso(): string {
  return localDay();
}

export default function ReportsPage() {
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const [range, setRange] = useState<ActivityRange>("daily");
  const [date, setDate] = useState(todayIso());
  const [report, setReport] = useState<ActivityReportData | null>(null);

  const savedQuery = useQuery({
    queryKey: ["activity-reports-saved"],
    queryFn: () =>
      apiFetch<ListResponse<SavedActivityReport>>(
        "/api/v1/reports/activity/saved",
      ),
  });

  const generate = useMutation({
    mutationFn: async (save: boolean) => {
      const params = new URLSearchParams({
        range,
        date,
        save: save ? "1" : "0",
      });
      return apiFetch<{ data: ActivityReportData; saved?: SavedActivityReport }>(
        `/api/v1/reports/activity?${params.toString()}`,
      );
    },
    onSuccess: (payload) => {
      setReport(payload.data);
      if (payload.saved) {
        queryClient.invalidateQueries({ queryKey: ["activity-reports-saved"] });
      }
    },
  });

  const periodLabel = useMemo(() => {
    if (!report) return "";
    if (report.period_start === report.period_end) return report.period_start;
    return `${report.period_start} → ${report.period_end}`;
  }, [report]);

  async function downloadCsv() {
    await ensureCsrfCookie();
    const params = new URLSearchParams({ range, date });
    window.open(apiUrl(`/api/v1/reports/activity.csv?${params.toString()}`), "_blank");
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">My reports</h1>
        <p className="text-sm text-muted-foreground">
          Auto-build a daily, weekly, or monthly summary from completed tasks,
          schedule blocks, and routines. Save a snapshot or export CSV.
        </p>
      </div>

      <div className="flex flex-wrap items-end gap-3 rounded-lg border border-border bg-card p-4">
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Range</span>
          <select
            className="block h-10 rounded-md border border-border bg-background px-3"
            value={range}
            onChange={(e) => setRange(e.target.value as ActivityRange)}
          >
            <option value="daily">Daily</option>
            <option value="weekly">Weekly (Mon–Sun)</option>
            <option value="monthly">Monthly</option>
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Anchor date</span>
          <input
            type="date"
            className="block h-10 rounded-md border border-border bg-background px-3"
            value={date}
            onChange={(e) => setDate(e.target.value)}
          />
        </label>
        <Button
          onClick={() => generate.mutate(false)}
          disabled={generate.isPending}
        >
          Generate
        </Button>
        <Button
          variant="secondary"
          onClick={() => generate.mutate(true)}
          disabled={generate.isPending}
        >
          Generate & save
        </Button>
        <Button variant="outline" onClick={() => void downloadCsv()}>
          Export CSV
        </Button>
      </div>

      {generate.isError && (
        <p className="text-sm text-destructive">Could not generate the report.</p>
      )}

      {report && (
        <div className="space-y-4">
          <div className="rounded-lg border border-border bg-card p-4">
            <div className="text-xs uppercase tracking-wide text-muted-foreground">
              {report.range_type} · {periodLabel}
            </div>
            <p className="mt-2 text-sm leading-relaxed">{report.narrative}</p>
            <div className="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
              <Stat label="Tasks completed" value={report.totals.tasks_completed} />
              <Stat label="Late vs baseline" value={report.totals.tasks_late} />
              <Stat label="Schedule done" value={report.totals.schedule_items_done} />
              <Stat label="Routines done" value={report.totals.routines_done} />
            </div>
          </div>

          <ReportSection title="Tasks">
            {report.tasks.length === 0 && <Empty />}
            {report.tasks.map((task) => (
              <li key={task.id} className="px-4 py-2 text-sm">
                <span className="font-medium">{task.title}</span>
                <span className="text-muted-foreground">
                  {" "}
                  · {task.completed_at
                    ? new Date(task.completed_at).toLocaleString()
                    : "—"}
                  {task.late ? " · late" : ""}
                </span>
              </li>
            ))}
          </ReportSection>

          <ReportSection title="Schedule">
            {report.schedule_items.length === 0 && <Empty />}
            {report.schedule_items.map((item) => (
              <li key={item.id} className="px-4 py-2 text-sm">
                {item.date} {String(item.start_time).slice(0, 5)}–
                {String(item.end_time).slice(0, 5)}
                {item.description ? ` · ${item.description}` : ""}
              </li>
            ))}
          </ReportSection>

          <ReportSection title="Routines">
            {report.routines.length === 0 && <Empty />}
            {report.routines.map((routine) => (
              <li key={routine.id} className="px-4 py-2 text-sm">
                {routine.occurrence_on} · {routine.check_text || "Routine"}
              </li>
            ))}
          </ReportSection>
        </div>
      )}

      <section className="space-y-2">
        <h2 className="text-sm font-medium uppercase tracking-wide text-muted-foreground">
          Saved reports {user ? `for ${user.name}` : ""}
        </h2>
        <ul className="divide-y divide-border rounded-lg border border-border bg-card">
          {(savedQuery.data?.data ?? []).map((saved) => (
            <li key={saved.id} className="px-4 py-3 text-sm">
              <button
                className="text-left hover:underline"
                onClick={() => setReport(saved.summary)}
              >
                <span className="font-medium capitalize">{saved.range_type}</span>
                <span className="text-muted-foreground">
                  {" "}
                  · {saved.period_start}
                  {saved.period_end !== saved.period_start
                    ? ` → ${saved.period_end}`
                    : ""}
                  {saved.generated_at
                    ? ` · saved ${new Date(saved.generated_at).toLocaleString()}`
                    : ""}
                </span>
              </button>
            </li>
          ))}
          {(savedQuery.data?.data ?? []).length === 0 && (
            <li className="px-4 py-6 text-sm text-muted-foreground">
              No saved reports yet. Use Generate & save, or wait for the nightly
              auto-run.
            </li>
          )}
        </ul>
      </section>
    </div>
  );
}

function Stat({ label, value }: { label: string; value: number }) {
  return (
    <div className="rounded-md border border-border px-3 py-2">
      <div className="text-xs text-muted-foreground">{label}</div>
      <div className="text-xl font-semibold">{value}</div>
    </div>
  );
}

function ReportSection({
  title,
  children,
}: {
  title: string;
  children: React.ReactNode;
}) {
  return (
    <section>
      <h2 className="mb-2 text-sm font-medium uppercase tracking-wide text-muted-foreground">
        {title}
      </h2>
      <ul className="divide-y divide-border rounded-lg border border-border bg-card">
        {children}
      </ul>
    </section>
  );
}

function Empty() {
  return (
    <li className="px-4 py-4 text-sm text-muted-foreground">Nothing in this period.</li>
  );
}
