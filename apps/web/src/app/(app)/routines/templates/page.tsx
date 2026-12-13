"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { Department } from "@/types/api";
import type { RoutineFrequency, RoutineTemplate } from "@/types/routines";

type ListResponse<T> = { data: T[] };

const FREQUENCIES: RoutineFrequency[] = ["daily", "weekly", "monthly"];
const ROLES = ["staff", "hod", "executive", "hr", "admin"];

export default function RoutineTemplatesPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const allowed = hasRole("admin") || hasRole("hod");

  const [form, setForm] = useState({
    department_id: "",
    check_text: "",
    when_text: "",
    frequency: "daily" as RoutineFrequency,
    owner_role: "staff",
  });

  const templatesQuery = useQuery({
    queryKey: ["routine-templates"],
    queryFn: () =>
      apiFetch<ListResponse<RoutineTemplate>>("/api/v1/routine-templates"),
    enabled: allowed,
  });

  const departmentsQuery = useQuery({
    queryKey: ["departments"],
    queryFn: () => apiFetch<ListResponse<Department>>("/api/v1/departments"),
    enabled: allowed,
  });

  const create = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/routine-templates", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setForm((f) => ({ ...f, check_text: "", when_text: "" }));
      queryClient.invalidateQueries({ queryKey: ["routine-templates"] });
    },
  });

  const deactivate = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/routine-templates/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ active: false }),
      }),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["routine-templates"] }),
  });

  if (!allowed) {
    return (
      <div className="rounded-lg border border-border bg-card p-6">
        <h1 className="text-lg font-semibold">Permission denied</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          Only admins and HODs can manage routine templates.
        </p>
      </div>
    );
  }

  const templates = templatesQuery.data?.data ?? [];
  const departments = departmentsQuery.data?.data ?? [];

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    const departmentId =
      form.department_id ||
      (hasRole("hod") && user?.department_id
        ? String(user.department_id)
        : "");
    if (!departmentId || !form.check_text.trim()) return;
    create.mutate({
      department_id: Number(departmentId),
      check_text: form.check_text.trim(),
      when_text: form.when_text.trim() || null,
      frequency: form.frequency,
      owner_role: form.owner_role,
      active: true,
    });
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold tracking-tight">
            Routine templates
          </h1>
          <p className="text-sm text-muted-foreground">
            Definitions only. Each working day creates per-person occurrence
            rows that keep history.
          </p>
        </div>
        <Link href="/routines">
          <Button variant="outline" size="sm">
            Today
          </Button>
        </Link>
      </div>

      <form
        onSubmit={onSubmit}
        className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-2"
      >
        {hasRole("admin") && (
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Department</span>
            <select
              className="block h-10 w-full rounded-md border border-border bg-background px-3"
              value={form.department_id}
              onChange={(e) =>
                setForm((f) => ({ ...f, department_id: e.target.value }))
              }
              required
            >
              <option value="">Select…</option>
              {departments.map((d) => (
                <option key={d.id} value={d.id}>
                  {d.name}
                </option>
              ))}
            </select>
          </label>
        )}
        <label className="space-y-1 text-sm md:col-span-2">
          <span className="text-muted-foreground">Check text</span>
          <input
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.check_text}
            onChange={(e) =>
              setForm((f) => ({ ...f, check_text: e.target.value }))
            }
            placeholder="Confirm overnight backup completed"
            required
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">When</span>
          <input
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.when_text}
            onChange={(e) =>
              setForm((f) => ({ ...f, when_text: e.target.value }))
            }
            placeholder="By 09:00"
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Frequency</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.frequency}
            onChange={(e) =>
              setForm((f) => ({
                ...f,
                frequency: e.target.value as RoutineFrequency,
              }))
            }
          >
            {FREQUENCIES.map((f) => (
              <option key={f} value={f}>
                {f === "daily" ? "daily (Mon–Fri)" : f}
              </option>
            ))}
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Owner role</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.owner_role}
            onChange={(e) =>
              setForm((f) => ({ ...f, owner_role: e.target.value }))
            }
          >
            {ROLES.map((role) => (
              <option key={role} value={role}>
                {role}
              </option>
            ))}
          </select>
        </label>
        <div className="flex items-end">
          <Button type="submit" disabled={create.isPending}>
            Add template
          </Button>
        </div>
      </form>

      <ul className="divide-y divide-border rounded-lg border border-border bg-card">
        {templates.map((t) => (
          <li
            key={t.id}
            className="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm"
          >
            <div>
              <div className="font-medium">{t.check_text}</div>
              <div className="text-xs text-muted-foreground">
                {t.frequency}
                {t.when_text ? ` · ${t.when_text}` : ""} · role {t.owner_role}
                {!t.active ? " · inactive" : ""}
              </div>
            </div>
            {t.active && (
              <Button
                size="sm"
                variant="outline"
                onClick={() => deactivate.mutate(t.id)}
              >
                Deactivate
              </Button>
            )}
          </li>
        ))}
        {templates.length === 0 && (
          <li className="px-4 py-6 text-sm text-muted-foreground">
            No templates yet. Add the first daily check above.
          </li>
        )}
      </ul>
    </div>
  );
}
