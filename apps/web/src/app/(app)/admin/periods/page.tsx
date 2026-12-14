"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch } from "@/lib/api";
import type { Period } from "@/types/api";


export default function AdminPeriodsPage() {
  const { hasRole } = useAuth();
  const queryClient = useQueryClient();
  const [form, setForm] = useState({
    name: "",
    type: "quarter" as Period["type"],
    starts_on: "",
    ends_on: "",
  });

  const periodsQuery = useQuery({
    queryKey: ["periods"],
    queryFn: () => allPages<Period>("/api/v1/periods"),
    enabled: hasRole("admin"),
  });

  const createPeriod = useMutation({
    mutationFn: (payload: typeof form) =>
      apiFetch("/api/v1/periods", {
        method: "POST",
        body: JSON.stringify({ ...payload, status: "open" }),
      }),
    onSuccess: () => {
      setForm({ name: "", type: "quarter", starts_on: "", ends_on: "" });
      queryClient.invalidateQueries({ queryKey: ["periods"] });
    },
  });

  const closePeriod = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/periods/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ status: "closed" }),
      }),
    onSuccess: () => Promise.all(["periods","goals","tasks","dashboard-strip","kpi-user","kpi-department","kpi-organization"].map(key =>
      queryClient.invalidateQueries({ queryKey: [key] }))),
  });

  if (!hasRole("admin")) {
    return (
      <div className="rounded-lg border border-border bg-card p-6">
        <h1 className="text-lg font-semibold">Permission denied</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          Only admins can manage periods.
        </p>
      </div>
    );
  }

  const periods = periodsQuery.data?.data ?? [];

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    createPeriod.mutate(form);
  }

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">Periods</h1>
        <p className="text-sm text-muted-foreground">
          Quarters and years. Closed periods stay readable for later modules.
        </p>
      </div>

      <form onSubmit={onSubmit} className="grid gap-3 md:grid-cols-5 md:items-end">
        <label className="space-y-1 text-sm md:col-span-2">
          <span className="text-muted-foreground">Name</span>
          <input
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.name}
            onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
            placeholder="FY2026 Q1"
            required
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Type</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.type}
            onChange={(e) =>
              setForm((f) => ({ ...f, type: e.target.value as Period["type"] }))
            }
          >
            <option value="quarter">quarter</option>
            <option value="year">year</option>
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Starts</span>
          <input
            type="date"
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.starts_on}
            onChange={(e) => setForm((f) => ({ ...f, starts_on: e.target.value }))}
            required
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Ends</span>
          <input
            type="date"
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.ends_on}
            onChange={(e) => setForm((f) => ({ ...f, ends_on: e.target.value }))}
            required
          />
        </label>
        <Button type="submit" disabled={createPeriod.isPending}>
          Create
        </Button>
      </form>

      {(closePeriod.error || createPeriod.error) && <p role="alert" className="text-sm text-destructive">{(closePeriod.error || createPeriod.error)?.message}</p>}
      <div className="overflow-x-auto rounded-lg border border-border">
        <table className="min-w-full text-left text-sm">
          <thead className="bg-muted/60 text-muted-foreground">
            <tr>
              <th className="px-3 py-2 font-medium">Name</th>
              <th className="px-3 py-2 font-medium">Type</th>
              <th className="px-3 py-2 font-medium">Range</th>
              <th className="px-3 py-2 font-medium">Status</th>
              <th className="px-3 py-2 font-medium" />
            </tr>
          </thead>
          <tbody>
            {periods.map((period) => (
              <tr key={period.id} className="border-t border-border">
                <td className="px-3 py-2">{period.name}</td>
                <td className="px-3 py-2">{period.type}</td>
                <td className="px-3 py-2">
                  {period.starts_on} → {period.ends_on}
                </td>
                <td className="px-3 py-2">{period.status}</td>
                <td className="px-3 py-2">
                  {period.status === "open" && (
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={closePeriod.isPending}
                      onClick={() => {
                        if (window.confirm(`Close ${period.name}? This saves KPI snapshots and locks linked goals and tasks.`)) closePeriod.mutate(period.id);
                      }}
                    >
                      Close
                    </Button>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
