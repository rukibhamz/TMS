"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { RoutineCheck, RoutineTemplate } from "@/types/routines";

type ListResponse<T> = { data: T[] };

export default function RoutinesHistoryPage() {
  const { hasRole } = useAuth();
  const [templateId, setTemplateId] = useState<string>("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");

  const templatesQuery = useQuery({
    queryKey: ["routine-templates"],
    queryFn: () =>
      apiFetch<ListResponse<RoutineTemplate>>("/api/v1/routine-templates"),
  });

  const templates = templatesQuery.data?.data ?? [];

  const historyQuery = useQuery({
    queryKey: ["routine-history", templateId, from, to],
    enabled: !!templateId,
    queryFn: () => {
      const params = new URLSearchParams({ template_id: templateId });
      if (from) params.set("from", from);
      if (to) params.set("to", to);
      return apiFetch<ListResponse<RoutineCheck>>(
        `/api/v1/routine-checks/history?${params.toString()}`,
      );
    },
  });

  const rows = useMemo(
    () => historyQuery.data?.data ?? [],
    [historyQuery.data?.data],
  );
  const summary = useMemo(() => {
    const counts = { done: 0, skipped: 0, missed: 0, pending: 0 };
    for (const row of rows) {
      if (row.status in counts) {
        counts[row.status as keyof typeof counts] += 1;
      }
    }
    return counts;
  }, [rows]);

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold tracking-tight">
            Routine history
          </h1>
          <p className="text-sm text-muted-foreground">
            Past occurrences for a template. Completing a day never deletes
            history.
          </p>
        </div>
        <Link href="/routines">
          <Button variant="outline" size="sm">
            Back to today
          </Button>
        </Link>
      </div>

      <div className="flex flex-wrap items-end gap-3">
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Template</span>
          <select
            className="block h-10 min-w-[16rem] rounded-md border border-border bg-background px-3"
            value={templateId}
            onChange={(e) => setTemplateId(e.target.value)}
          >
            <option value="">Select…</option>
            {templates.map((t) => (
              <option key={t.id} value={t.id}>
                {t.check_text}
              </option>
            ))}
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">From</span>
          <input
            type="date"
            className="block h-10 rounded-md border border-border bg-background px-3"
            value={from}
            onChange={(e) => setFrom(e.target.value)}
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">To</span>
          <input
            type="date"
            className="block h-10 rounded-md border border-border bg-background px-3"
            value={to}
            onChange={(e) => setTo(e.target.value)}
          />
        </label>
      </div>

      {!templateId && (
        <p className="text-sm text-muted-foreground">
          Choose a template to see completion history.
          {!hasRole("admin") &&
            !hasRole("hod") &&
            templates.length === 0 &&
            " Ask an admin or HOD to create routine templates first."}
        </p>
      )}

      {templateId && historyQuery.isLoading && (
        <p className="text-sm text-muted-foreground">Loading history…</p>
      )}
      {templateId && historyQuery.isError && (
        <p className="text-sm text-destructive">Could not load history.</p>
      )}

      {templateId && rows.length > 0 && (
        <div className="flex flex-wrap gap-3 text-sm">
          <SummaryPill label="Done" value={summary.done} />
          <SummaryPill label="Skipped" value={summary.skipped} />
          <SummaryPill label="Missed" value={summary.missed} />
          <SummaryPill label="Pending" value={summary.pending} />
        </div>
      )}

      {templateId && (
        <div className="overflow-x-auto rounded-lg border border-border">
          <table className="min-w-full text-left text-sm">
            <thead className="bg-muted/60 text-muted-foreground">
              <tr>
                <th className="px-3 py-2 font-medium">Date</th>
                <th className="px-3 py-2 font-medium">Person</th>
                <th className="px-3 py-2 font-medium">Status</th>
                <th className="px-3 py-2 font-medium">Completed at</th>
                <th className="px-3 py-2 font-medium">Note</th>
              </tr>
            </thead>
            <tbody>
              {rows.map((row) => (
                <tr key={row.id} className="border-t border-border">
                  <td className="px-3 py-2 whitespace-nowrap">
                    {row.occurrence_on}
                  </td>
                  <td className="px-3 py-2">{row.user?.name ?? row.user_id}</td>
                  <td className="px-3 py-2">{row.status}</td>
                  <td className="px-3 py-2 whitespace-nowrap">
                    {row.done_at
                      ? new Date(row.done_at).toLocaleString()
                      : "—"}
                  </td>
                  <td className="px-3 py-2">{row.note || "—"}</td>
                </tr>
              ))}
            </tbody>
          </table>
          {rows.length === 0 && !historyQuery.isLoading && (
            <p className="px-4 py-6 text-sm text-muted-foreground">
              No occurrences in this range yet.
            </p>
          )}
        </div>
      )}
    </div>
  );
}

function SummaryPill({ label, value }: { label: string; value: number }) {
  return (
    <div className="rounded-md border border-border bg-card px-3 py-2">
      <div className="text-xs text-muted-foreground">{label}</div>
      <div className="text-lg font-semibold">{value}</div>
    </div>
  );
}
