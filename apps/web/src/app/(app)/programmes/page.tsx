"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch } from "@/lib/api";
import type { Department } from "@/types/api";
import type { Programme, ProgrammeTemplate, ProgrammeType } from "@/types/programmes";


const TYPES: ProgrammeType[] = ["event", "campaign", "project", "cycle"];

export default function ProgrammesPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const canCreate = hasRole("hod", "admin");

  const [form, setForm] = useState({
    name: "",
    type: "event" as ProgrammeType,
    template_id: "",
    start_date: "",
    department_id: "",
  });

  const programmesQuery = useQuery({
    queryKey: ["programmes"],
    queryFn: () => allPages<Programme>("/api/v1/programmes"),
  });

  const templatesQuery = useQuery({
    queryKey: ["programme-templates"],
    queryFn: () =>
      allPages<ProgrammeTemplate>("/api/v1/programme-templates"),
    enabled: canCreate,
  });

  const departmentsQuery = useQuery({
    queryKey: ["departments"],
    queryFn: () => allPages<Department>("/api/v1/departments"),
    enabled: canCreate && hasRole("admin"),
  });

  const create = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch<Programme>("/api/v1/programmes", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setForm({
        name: "",
        type: "event",
        template_id: "",
        start_date: "",
        department_id: "",
      });
      queryClient.invalidateQueries({ queryKey: ["programmes"] });
      queryClient.invalidateQueries({ queryKey: ["tasks"] });
      queryClient.invalidateQueries({ queryKey: ["assignment-queue"] });
    },
  });

  const programmes = programmesQuery.data?.data ?? [];
  const templates = templatesQuery.data?.data ?? [];
  const departments = departmentsQuery.data?.data ?? [];

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    if (!user || !form.name.trim()) return;
    const departmentId =
      form.department_id ||
      (user.department_id ? String(user.department_id) : "");
    if (!departmentId) return;

    create.mutate({
      department_id: Number(departmentId),
      name: form.name.trim(),
      type: form.type,
      template_id: form.template_id ? Number(form.template_id) : null,
      start_date: form.start_date || null,
    });
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Programmes"
        description="Event and project programmes with readiness tracking and generated checklist tasks."
      />

      {canCreate && (
        <form
          onSubmit={onSubmit}
          className="surface-card grid gap-3 p-4 md:grid-cols-3"
        >
          <label className="md:col-span-2">
            <span className="field-label">Name</span>
            <input
              className="field-input"
              value={form.name}
              onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
              required
            />
          </label>
          <label>
            <span className="field-label">Type</span>
            <select
              className="field-input"
              value={form.type}
              onChange={(e) =>
                setForm((f) => ({
                  ...f,
                  type: e.target.value as ProgrammeType,
                }))
              }
            >
              {TYPES.map((t) => (
                <option key={t} value={t}>
                  {t}
                </option>
              ))}
            </select>
          </label>
          <label className="md:col-span-2">
            <span className="field-label">Template</span>
            <select
              className="field-input"
              value={form.template_id}
              onChange={(e) =>
                setForm((f) => ({ ...f, template_id: e.target.value }))
              }
            >
              <option value="">None</option>
              {templates.filter(t => t.department_id === Number(form.department_id || user?.department_id)).map((t) => (
                <option key={t.id} value={t.id}>
                  {t.name} ({t.type})
                </option>
              ))}
            </select>
          </label>
          <label>
            <span className="field-label">Start date</span>
            <input
              type="date"
              className="field-input"
              value={form.start_date}
              onChange={(e) =>
                setForm((f) => ({ ...f, start_date: e.target.value }))
              }
            />
          </label>
          {hasRole("admin") && (
            <label className="md:col-span-2">
              <span className="field-label">Department</span>
              <select
                className="field-input"
                value={form.department_id}
                onChange={(e) =>
                  setForm((f) => ({ ...f, department_id: e.target.value, template_id: "" }))
                }
              >
                <option value="">
                  {user?.department_id
                    ? `My department (${user.department_id})`
                    : "Select…"}
                </option>
                {departments.map((d) => (
                  <option key={d.id} value={d.id}>
                    {d.name}
                  </option>
                ))}
              </select>
            </label>
          )}
          <div className="flex items-end">
            <Button type="submit" variant="accent" disabled={create.isPending}>
              Create programme
            </Button>
          </div>
        </form>
      )}

      {create.error && <p role="alert" className="text-sm text-destructive">{create.error.message}</p>}
      {programmesQuery.isLoading && (
        <p className="text-sm text-muted-foreground">Loading programmes…</p>
      )}
      {programmesQuery.isError && (
        <p className="text-sm text-destructive">Could not load programmes.</p>
      )}

      <div className="surface-card overflow-x-auto">
        <table className="data-table min-w-full">
          <thead>
            <tr>
              <th>Name</th>
              <th>Status</th>
              <th>Date status</th>
              <th>Start</th>
            </tr>
          </thead>
          <tbody>
            {programmes.map((p) => (
              <tr key={p.id}>
                <td>
                  <Link
                    href={`/programmes/${p.id}`}
                    className="font-semibold text-primary hover:underline"
                  >
                    {p.name}
                  </Link>
                  <span className="ml-2 text-xs text-muted-foreground">
                    {p.type}
                  </span>
                </td>
                <td>
                  <Badge variant="secondary">{p.status}</Badge>
                </td>
                <td>
                  <Badge
                    variant={
                      p.date_status === "date_set" ? "success" : "warning"
                    }
                  >
                    {p.date_status ?? "—"}
                  </Badge>
                </td>
                <td>{p.start_date ?? "—"}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {programmes.length === 0 && !programmesQuery.isLoading && (
          <p className="px-4 py-6 text-sm text-muted-foreground">
            No programmes yet.
            {canCreate ? " Create one above to get started." : ""}
          </p>
        )}
      </div>
    </div>
  );
}
