"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch } from "@/lib/api";
import type { Programme, Readiness } from "@/types/programmes";
import type { Task } from "@/types/work";

type Wrapped<T> = { data: T };

function ragStyles(rag: string): string {
  const map: Record<string, string> = {
    green: "bg-emerald-50 text-emerald-800",
    amber: "bg-amber-50 text-amber-800",
    red: "bg-red-50 text-red-800",
    to_verify: "bg-violet-50 text-violet-800",
  };
  return map[rag] ?? "bg-muted text-muted-foreground";
}

export default function ProgrammeDetailPage() {
  const params = useParams();
  const id = Number(params.id);
  const { hasRole } = useAuth();
  const queryClient = useQueryClient();
  const canManage = hasRole("hod", "admin");

  const programmeQuery = useQuery({
    queryKey: ["programme", id],
    enabled: Number.isFinite(id),
    queryFn: async () => {
      const res = await apiFetch<Wrapped<Programme> | Programme>(
        `/api/v1/programmes/${id}`,
      );
      return "data" in res ? res.data : res;
    },
  });

  const readinessQuery = useQuery({
    queryKey: ["programme-readiness", id],
    enabled: Number.isFinite(id),
    queryFn: () => apiFetch<Readiness>(`/api/v1/programmes/${id}/readiness`),
  });

  const tasksQuery = useQuery({
    queryKey: ["tasks", { programme_id: id }],
    enabled: Number.isFinite(id),
    queryFn: ({ signal }) =>
      allPages<Task>(`/api/v1/tasks?programme_id=${id}`, signal),
  });

  const generateTasks = useMutation({
    mutationFn: () =>
      apiFetch<{ created: number }>(`/api/v1/programmes/${id}/generate-tasks`, {
        method: "POST",
        body: JSON.stringify({}),
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["tasks"] });
      queryClient.invalidateQueries({ queryKey: ["programme-readiness", id] });
    },
  });

  const confirmTask = useMutation({
    mutationFn: (taskId: number) =>
      apiFetch(`/api/v1/tasks/${taskId}/complete`, {
        method: "POST",
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["tasks"] });
      queryClient.invalidateQueries({ queryKey: ["programme-readiness", id] });
    },
  });

  const changeStart = useMutation({
    mutationFn: (date: string) =>
      apiFetch(`/api/v1/programmes/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ start_date: date }),
      }),
    onSuccess: () =>
      Promise.all(
        [
          "programmes",
          "programme",
          "programme-readiness",
          "assignment-queue",
          "tasks",
          "task-events",
          "schedule-items",
        ].map((key) => queryClient.invalidateQueries({ queryKey: [key] })),
      ),
  });
  const programme = programmeQuery.data;
  const readiness = readinessQuery.data;
  const tasks = tasksQuery.data?.data ?? [];

  if (programmeQuery.isLoading) {
    return <p className="text-sm text-muted-foreground">Loading programme…</p>;
  }

  if (programmeQuery.isError || !programme) {
    return (
      <div className="rounded-lg border border-border bg-card p-6">
        <h1 className="text-lg font-semibold">Programme not found</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          This programme may not exist or you may not have access.
        </p>
        <Link
          href="/programmes"
          className="mt-3 inline-block text-sm text-primary"
        >
          Back to programmes
        </Link>
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <Link
            href="/programmes"
            className="text-xs text-muted-foreground hover:text-foreground"
          >
            ← Programmes
          </Link>
          <h1 className="text-2xl font-semibold tracking-tight">
            {programme.name}
          </h1>
          <p className="text-sm text-muted-foreground">
            {programme.type} · {programme.status}
            {programme.date_status ? ` · ${programme.date_status}` : ""}
            {programme.start_date ? ` · starts ${programme.start_date}` : ""}
          </p>
        </div>
        {canManage && (
          <Button
            disabled={
              generateTasks.isPending ||
              !programme.template_id ||
              !programme.start_date
            }
            onClick={() => generateTasks.mutate()}
          >
            Generate tasks
          </Button>
        )}
      </div>

      {canManage && (
        <form
          key={programme.start_date}
          className="surface-card flex flex-wrap items-end gap-3 p-4"
          onSubmit={(e) => {
            e.preventDefault();
            changeStart.mutate(
              String(new FormData(e.currentTarget).get("date")),
            );
          }}
        >
          <label>
            <span className="field-label">Programme start date</span>
            <input
              name="date"
              type="date"
              required
              className="field-input"
              defaultValue={programme.start_date ?? ""}
            />
          </label>
          <Button type="submit" disabled={changeStart.isPending}>
            Save date
          </Button>
          <p className="w-full text-xs text-muted-foreground">
            Changing this date recalculates due dates for open template tasks
            without approved extensions.
          </p>
          {changeStart.isSuccess && (
            <p role="status" className="text-sm text-primary">
              Programme date saved.
            </p>
          )}
        </form>
      )}
      {[
        changeStart,
        generateTasks,
        confirmTask,
        tasksQuery,
        readinessQuery,
      ].map(
        (request, index) =>
          request.error && (
            <p key={index} role="alert" className="text-sm text-destructive">
              {request.error.message}
            </p>
          ),
      )}
      {!programme.template_id && canManage && (
        <p className="text-sm text-amber-800 bg-amber-50 rounded-md px-3 py-2">
          Attach a template to the programme before generating checklist tasks.
        </p>
      )}

      {readinessQuery.isLoading && (
        <p className="text-sm text-muted-foreground">Loading readiness…</p>
      )}
      {readiness && (
        <div className="grid gap-3 rounded-lg border border-border bg-card p-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <div className="text-xs text-muted-foreground">Readiness</div>
            <div className="text-lg font-semibold">
              {readiness.readiness_pct}%
              <span className="text-sm font-normal text-muted-foreground">
                {" "}
                / target {readiness.target_pct}%
              </span>
            </div>
          </div>
          <div>
            <div className="text-xs text-muted-foreground">RAG</div>
            <span
              className={`mt-1 inline-block rounded-md px-2 py-0.5 text-xs font-medium ${ragStyles(readiness.rag)}`}
            >
              {readiness.rag}
            </span>
          </div>
          <div>
            <div className="text-xs text-muted-foreground">Due to date</div>
            <div className="text-lg font-semibold">
              {readiness.done} / {readiness.due_to_date}
            </div>
          </div>
          <div>
            <div className="text-xs text-muted-foreground">Days to go</div>
            <div className="text-lg font-semibold">
              {readiness.days_to_go ?? "—"}
            </div>
            <div className="text-xs text-muted-foreground">
              Overdue {readiness.overdue} · To verify {readiness.to_verify}
            </div>
          </div>
          {readiness.phase_today && (
            <div className="sm:col-span-2 lg:col-span-4 border-t border-border pt-3 text-sm">
              Phase today:{" "}
              <span className="font-medium">
                {readiness.phase_today.phase_no}. {readiness.phase_today.name}
              </span>
            </div>
          )}
        </div>
      )}

      <section className="space-y-2">
        <h2 className="text-sm font-medium uppercase tracking-wide text-muted-foreground">
          Checklist tasks
        </h2>
        <div className="overflow-x-auto rounded-lg border border-border">
          <table className="min-w-full text-left text-sm">
            <thead className="bg-muted/60 text-muted-foreground">
              <tr>
                <th className="px-3 py-2 font-medium">Ref</th>
                <th className="px-3 py-2 font-medium">Title</th>
                <th className="px-3 py-2 font-medium">Area</th>
                <th className="px-3 py-2 font-medium">Status</th>
                <th className="px-3 py-2 font-medium">Due</th>
                <th className="px-3 py-2 font-medium" />
              </tr>
            </thead>
            <tbody>
              {tasks.map((task) => (
                <tr key={task.id} className="border-t border-border">
                  <td className="px-3 py-2 font-mono text-xs">
                    {task.ref ?? "—"}
                  </td>
                  <td className="px-3 py-2">
                    <Link
                      className="text-primary hover:underline"
                      href={`/tasks?task=${task.id}`}
                    >
                      {task.title}
                    </Link>
                  </td>
                  <td className="px-3 py-2">{task.area_key ?? "—"}</td>
                  <td className="px-3 py-2">{task.status}</td>
                  <td className="px-3 py-2">{task.due_date}</td>
                  <td className="px-3 py-2 text-right">
                    {canManage && task.status === "to_verify" && (
                      <Button
                        size="sm"
                        variant="secondary"
                        disabled={confirmTask.isPending}
                        onClick={() => confirmTask.mutate(task.id)}
                      >
                        Confirm done
                      </Button>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
          {tasks.length === 0 && !tasksQuery.isLoading && (
            <p className="px-4 py-6 text-sm text-muted-foreground">
              No tasks for this programme yet. Generate tasks from the template.
            </p>
          )}
        </div>
      </section>
    </div>
  );
}
