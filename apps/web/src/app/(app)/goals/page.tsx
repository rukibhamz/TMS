"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { Period } from "@/types/api";
import type { Goal, GoalLevel } from "@/types/work";

type ListResponse<T> = { data: T[] };

function progressLabel(goal: Goal): string {
  const raw = goal.progress ?? goal.progress_override;
  if (raw === null || raw === undefined || raw === "") return "—";
  const n = Number(raw);
  if (Number.isNaN(n)) return String(raw);
  return `${Math.round(n * 100)}%`;
}

export default function GoalsPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const [periodId, setPeriodId] = useState("");
  const [form, setForm] = useState({
    title: "",
    level: "individual" as GoalLevel,
    period_id: "",
    parent_goal_id: "",
    target_value: "",
    unit: "",
    weight: "1",
  });

  const periodsQuery = useQuery({
    queryKey: ["periods"],
    queryFn: () => apiFetch<ListResponse<Period>>("/api/v1/periods"),
  });

  const goalsQuery = useQuery({
    queryKey: ["goals", periodId],
    queryFn: () => {
      const params = new URLSearchParams();
      if (periodId) params.set("period_id", periodId);
      const qs = params.toString();
      return apiFetch<ListResponse<Goal>>(`/api/v1/goals${qs ? `?${qs}` : ""}`);
    },
  });

  const createGoal = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/goals", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setForm((f) => ({ ...f, title: "", target_value: "" }));
      queryClient.invalidateQueries({ queryKey: ["goals"] });
    },
  });

  const goals = useMemo(
    () => goalsQuery.data?.data ?? [],
    [goalsQuery.data?.data],
  );
  const periods = periodsQuery.data?.data ?? [];
  const canCreate = !!user && (hasRole("admin", "hod", "hr", "executive", "staff"));

  const grouped = useMemo(() => {
    const order: GoalLevel[] = ["organization", "department", "individual"];
    return order.map((level) => ({
      level,
      items: goals.filter((g) => g.level === level),
    }));
  }, [goals]);

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    if (!user || !form.title.trim() || !form.period_id) return;
    createGoal.mutate({
      title: form.title.trim(),
      level: form.level,
      period_id: Number(form.period_id),
      parent_goal_id: form.parent_goal_id ? Number(form.parent_goal_id) : null,
      owner_user_id: user.id,
      department_id: user.department_id,
      target_value: form.target_value ? Number(form.target_value) : null,
      unit: form.unit || null,
      weight: Number(form.weight || 1),
    });
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">Goals</h1>
        <p className="text-sm text-muted-foreground">
          Organization → department → individual. Progress rolls up by weight.
        </p>
      </div>

      <label className="inline-flex flex-col gap-1 text-sm">
        <span className="text-muted-foreground">Filter by period</span>
        <select
          className="h-10 rounded-md border border-border bg-background px-3"
          value={periodId}
          onChange={(e) => setPeriodId(e.target.value)}
        >
          <option value="">All periods</option>
          {periods.map((p) => (
            <option key={p.id} value={p.id}>
              {p.name} ({p.status})
            </option>
          ))}
        </select>
      </label>

      {canCreate && (
        <form
          onSubmit={onSubmit}
          className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-3"
        >
          <label className="space-y-1 text-sm md:col-span-2">
            <span className="text-muted-foreground">Title</span>
            <input
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={form.title}
              onChange={(e) => setForm((f) => ({ ...f, title: e.target.value }))}
              required
            />
          </label>
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Level</span>
            <select
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={form.level}
              onChange={(e) =>
                setForm((f) => ({ ...f, level: e.target.value as GoalLevel }))
              }
            >
              <option value="organization">organization</option>
              <option value="department">department</option>
              <option value="individual">individual</option>
            </select>
          </label>
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Period</span>
            <select
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={form.period_id}
              onChange={(e) => setForm((f) => ({ ...f, period_id: e.target.value }))}
              required
            >
              <option value="">Select…</option>
              {periods
                .filter((p) => p.status === "open")
                .map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.name}
                  </option>
                ))}
            </select>
          </label>
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Parent goal</span>
            <select
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={form.parent_goal_id}
              onChange={(e) =>
                setForm((f) => ({ ...f, parent_goal_id: e.target.value }))
              }
            >
              <option value="">None</option>
              {goals.map((g) => (
                <option key={g.id} value={g.id}>
                  [{g.level}] {g.title}
                </option>
              ))}
            </select>
          </label>
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Target</span>
            <input
              type="number"
              step="0.01"
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={form.target_value}
              onChange={(e) =>
                setForm((f) => ({ ...f, target_value: e.target.value }))
              }
            />
          </label>
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Unit</span>
            <input
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={form.unit}
              onChange={(e) => setForm((f) => ({ ...f, unit: e.target.value }))}
            />
          </label>
          <div className="flex items-end">
            <Button type="submit" disabled={createGoal.isPending}>
              Add goal
            </Button>
          </div>
          {createGoal.isError && (
            <p className="text-sm text-destructive md:col-span-3">
              Could not create goal. Check period is open and fields are valid.
            </p>
          )}
        </form>
      )}

      {goalsQuery.isLoading && (
        <p className="text-sm text-muted-foreground">Loading goals…</p>
      )}
      {goalsQuery.isError && (
        <p className="text-sm text-destructive">Could not load goals.</p>
      )}

      {grouped.map((group) => (
        <section key={group.level} className="space-y-2">
          <h2 className="text-sm font-medium uppercase tracking-wide text-muted-foreground">
            {group.level}
          </h2>
          <ul className="divide-y divide-border rounded-lg border border-border bg-card">
            {group.items.map((goal) => (
              <li
                key={goal.id}
                className="flex flex-wrap items-center justify-between gap-3 px-4 py-3"
              >
                <div>
                  <div className="font-medium">{goal.title}</div>
                  <div className="text-xs text-muted-foreground">
                    weight {goal.weight}
                    {goal.parent_goal_id ? ` · parent #${goal.parent_goal_id}` : ""}
                    {goal.unit ? ` · ${goal.unit}` : ""}
                  </div>
                </div>
                <div className="text-sm font-medium">{progressLabel(goal)}</div>
              </li>
            ))}
            {group.items.length === 0 && (
              <li className="px-4 py-4 text-sm text-muted-foreground">
                No {group.level} goals.
              </li>
            )}
          </ul>
        </section>
      ))}
    </div>
  );
}
