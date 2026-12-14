"use client";

import { localDay } from "@/lib/work-dates";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { RoutineCheck } from "@/types/routines";

type ListResponse<T> = { data: T[] };

function todayIso(): string {
  return localDay();
}

export default function RoutinesTodayPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const [date, setDate] = useState(todayIso());
  const [scope, setScope] = useState<"mine" | "department">("mine");
  const canDept = hasRole("hod", "admin", "hr", "executive");

  const checksQuery = useQuery({
    queryKey: ["routine-checks", date, scope],
    queryFn: () => {
      const params = new URLSearchParams({ date });
      if (scope === "department") params.set("scope", "department");
      return apiFetch<ListResponse<RoutineCheck>>(
        `/api/v1/routine-checks?${params.toString()}`,
      );
    },
  });

  const complete = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/routine-checks/${id}/complete`, {
        method: "POST",
        body: JSON.stringify({}),
      }),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["routine-checks"] }),
  });

  const skip = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/routine-checks/${id}/skip`, {
        method: "POST",
        body: JSON.stringify({}),
      }),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["routine-checks"] }),
  });

  const checks = checksQuery.data?.data ?? [];
  const pending = checks.filter((c) => c.status === "pending");
  const closed = checks.filter((c) => c.status !== "pending");

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold tracking-tight">Routines</h1>
          <p className="text-sm text-muted-foreground">
            Tick today&apos;s checks. Completions are saved; the same routines
            return on the next working day.
          </p>
        </div>
        <div className="flex flex-wrap gap-2">
          <Link href="/routines/history">
            <Button variant="outline" size="sm">
              History
            </Button>
          </Link>
          {(hasRole("admin") || hasRole("hod")) && (
            <Link href="/routines/templates">
              <Button variant="secondary" size="sm">
                Templates
              </Button>
            </Link>
          )}
        </div>
      </div>

      <div className="flex flex-wrap items-end gap-3">
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Date</span>
          <input
            type="date"
            className="block h-10 rounded-md border border-border bg-background px-3"
            value={date}
            onChange={(e) => setDate(e.target.value)}
          />
        </label>
        {canDept && (
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Scope</span>
            <select
              className="block h-10 rounded-md border border-border bg-background px-3"
              value={scope}
              onChange={(e) =>
                setScope(e.target.value as "mine" | "department")
              }
            >
              <option value="mine">My checks</option>
              <option value="department">Department</option>
            </select>
          </label>
        )}
      </div>

      {checksQuery.isLoading && (
        <p className="text-sm text-muted-foreground">Loading routines…</p>
      )}
      {checksQuery.isError && (
        <p className="text-sm text-destructive">Could not load routines.</p>
      )}

      {!checksQuery.isLoading && checks.length === 0 && (
        <div className="rounded-lg border border-border bg-card p-6 text-sm text-muted-foreground">
          No routine checks for this date. Daily routines only appear on working
          days (Mon–Fri). An admin or HOD can add templates under Templates.
        </div>
      )}

      {pending.length > 0 && (
        <section className="space-y-2">
          <h2 className="text-sm font-medium uppercase tracking-wide text-muted-foreground">
            Pending
          </h2>
          <ul className="divide-y divide-border rounded-lg border border-border bg-card">
            {pending.map((check) => (
              <li
                key={check.id}
                className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
              >
                <div>
                  <div className="font-medium">
                    {check.template?.check_text ?? `Check #${check.id}`}
                  </div>
                  <div className="text-xs text-muted-foreground">
                    {check.template?.when_text || check.template?.frequency}
                    {scope === "department" && check.user
                      ? ` · ${check.user.name}`
                      : ""}
                  </div>
                </div>
                {user && check.user_id === user.id ? (
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      disabled={complete.isPending || skip.isPending}
                      onClick={() => complete.mutate(check.id)}
                    >
                      Done
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={complete.isPending || skip.isPending}
                      onClick={() => skip.mutate(check.id)}
                    >
                      Skip
                    </Button>
                  </div>
                ) : (
                  <span className="text-xs text-muted-foreground">Pending</span>
                )}
              </li>
            ))}
          </ul>
        </section>
      )}

      {closed.length > 0 && (
        <section className="space-y-2">
          <h2 className="text-sm font-medium uppercase tracking-wide text-muted-foreground">
            Completed today
          </h2>
          <ul className="divide-y divide-border rounded-lg border border-border bg-card">
            {closed.map((check) => (
              <li
                key={check.id}
                className="flex items-center justify-between px-4 py-3 text-sm"
              >
                <span>{check.template?.check_text ?? `Check #${check.id}`}</span>
                <StatusChip status={check.status} />
              </li>
            ))}
          </ul>
        </section>
      )}
    </div>
  );
}

function StatusChip({ status }: { status: string }) {
  const styles: Record<string, string> = {
    done: "bg-emerald-50 text-emerald-800",
    skipped: "bg-amber-50 text-amber-800",
    missed: "bg-red-50 text-red-800",
    pending: "bg-muted text-muted-foreground",
  };
  return (
    <span
      className={`rounded-md px-2 py-0.5 text-xs font-medium ${styles[status] ?? styles.pending}`}
    >
      {status}
    </span>
  );
}
