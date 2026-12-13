"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { TaskKanban } from "@/components/tasks/task-kanban";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { User } from "@/types/api";
import type { Goal, Task, TaskBucket, TaskEvent, TaskStatus } from "@/types/work";

type ListResponse<T> = { data: T[] };
type ViewMode = "board" | "table";

export default function TasksPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const canAssign = hasRole("hod", "admin");
  const [view, setView] = useState<ViewMode>("board");
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [extensionDate, setExtensionDate] = useState("");
  const [extensionReason, setExtensionReason] = useState("");
  const [form, setForm] = useState({
    title: "",
    goal_id: "",
    due_date: "",
    priority: "medium",
    description: "",
    bucket_id: "",
  });

  const goalsQuery = useQuery({
    queryKey: ["goals"],
    queryFn: () => apiFetch<ListResponse<Goal>>("/api/v1/goals"),
  });

  const tasksQuery = useQuery({
    queryKey: ["tasks"],
    queryFn: () =>
      apiFetch<ListResponse<Task>>("/api/v1/tasks?per_page=100"),
  });

  const bucketsQuery = useQuery({
    queryKey: ["task-buckets"],
    enabled: Boolean(user),
    queryFn: () => apiFetch<ListResponse<TaskBucket>>("/api/v1/task-buckets"),
  });

  const usersQuery = useQuery({
    queryKey: ["users-for-assign"],
    enabled: canAssign,
    queryFn: () => apiFetch<ListResponse<User>>("/api/v1/users"),
  });

  const eventsQuery = useQuery({
    queryKey: ["task-events", selectedId],
    enabled: selectedId !== null,
    queryFn: () =>
      apiFetch<ListResponse<TaskEvent>>(`/api/v1/tasks/${selectedId}/events`),
  });

  const createTask = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/tasks", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setForm({
        title: "",
        goal_id: "",
        due_date: "",
        priority: "medium",
        description: "",
        bucket_id: "",
      });
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
      void queryClient.invalidateQueries({ queryKey: ["schedule-items"] });
    },
  });

  const completeTask = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/tasks/${id}/complete`, { method: "POST" }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
      void queryClient.invalidateQueries({ queryKey: ["schedule-items"] });
    },
  });

  const updateStatus = useMutation({
    mutationFn: async ({ id, status }: { id: number; status: TaskStatus }) => {
      if (status === "done") {
        return apiFetch(`/api/v1/tasks/${id}/complete`, { method: "POST" });
      }
      return apiFetch(`/api/v1/tasks/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ status }),
      });
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
      void queryClient.invalidateQueries({ queryKey: ["schedule-items"] });
    },
  });

  const assignTask = useMutation({
    mutationFn: ({
      id,
      assignee_id,
      bucket_id,
    }: {
      id: number;
      assignee_id?: number | null;
      bucket_id?: number | null;
    }) =>
      apiFetch(`/api/v1/tasks/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ assignee_id, bucket_id }),
      }),
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
      void queryClient.invalidateQueries({ queryKey: ["schedule-items"] });
    },
  });

  const requestExtension = useMutation({
    mutationFn: ({
      id,
      new_due_date,
      reason,
    }: {
      id: number;
      new_due_date: string;
      reason: string;
    }) =>
      apiFetch(`/api/v1/tasks/${id}/extensions`, {
        method: "POST",
        body: JSON.stringify({ new_due_date, reason }),
      }),
    onSuccess: () => {
      setExtensionDate("");
      setExtensionReason("");
      queryClient.invalidateQueries({ queryKey: ["tasks"] });
      queryClient.invalidateQueries({ queryKey: ["approvals"] });
    },
  });

  const tasks = tasksQuery.data?.data ?? [];
  const goals = goalsQuery.data?.data ?? [];
  const buckets = bucketsQuery.data?.data ?? [];
  const assignableUsers = (usersQuery.data?.data ?? []).filter((candidate) => {
    if (hasRole("admin")) return true;
    return candidate.department_id === user?.department_id;
  });
  const selected = tasks.find((t) => t.id === selectedId) ?? null;

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    if (!user || !form.title || !form.goal_id || !form.due_date) return;
    createTask.mutate({
      title: form.title.trim(),
      goal_id: Number(form.goal_id),
      assignee_id: user.id,
      due_date: form.due_date,
      priority: form.priority,
      description: form.description || null,
      bucket_id: form.bucket_id ? Number(form.bucket_id) : null,
    });
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="page-title">Tasks</h1>
          <p className="page-subtitle">
            Staff only see and update their assigned tasks. Assignments are added
            to the staff daily schedule beside template blocks.
          </p>
        </div>
        <div className="flex gap-1 rounded-md border border-border bg-card p-1">
          <Button
            type="button"
            size="sm"
            variant={view === "board" ? "default" : "ghost"}
            onClick={() => setView("board")}
          >
            Board
          </Button>
          <Button
            type="button"
            size="sm"
            variant={view === "table" ? "default" : "ghost"}
            onClick={() => setView("table")}
          >
            Table
          </Button>
        </div>
      </div>

      <form
        onSubmit={onSubmit}
        className="surface-card grid gap-3 p-4 md:grid-cols-3"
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
          <span className="text-muted-foreground">Due date</span>
          <input
            type="date"
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.due_date}
            onChange={(e) => setForm((f) => ({ ...f, due_date: e.target.value }))}
            required
          />
        </label>
        <label className="space-y-1 text-sm md:col-span-2">
          <span className="text-muted-foreground">Goal</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.goal_id}
            onChange={(e) => setForm((f) => ({ ...f, goal_id: e.target.value }))}
            required
          >
            <option value="">Select…</option>
            {goals.map((g) => (
              <option key={g.id} value={g.id}>
                {g.title}
              </option>
            ))}
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Priority</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.priority}
            onChange={(e) => setForm((f) => ({ ...f, priority: e.target.value }))}
          >
            <option value="low">low</option>
            <option value="medium">medium</option>
            <option value="high">high</option>
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Bucket</span>
          <select
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.bucket_id}
            onChange={(e) =>
              setForm((f) => ({ ...f, bucket_id: e.target.value }))
            }
          >
            <option value="">None</option>
            {buckets.map((bucket) => (
              <option key={bucket.id} value={bucket.id}>
                {bucket.name}
              </option>
            ))}
          </select>
        </label>
        <div className="flex items-end md:col-span-3">
          <Button type="submit" disabled={createTask.isPending}>
            Create task
          </Button>
        </div>
      </form>

      {view === "board" ? (
        <div className="space-y-2">
          {tasksQuery.isLoading ? (
            <p className="text-sm text-muted-foreground">Loading board…</p>
          ) : null}
          {tasks.length === 0 && !tasksQuery.isLoading ? (
            <p className="surface-card px-4 py-6 text-sm text-muted-foreground">
              No tasks yet. Create one linked to a goal, then drag cards across
              columns.
            </p>
          ) : (
            <TaskKanban
              tasks={tasks}
              selectedId={selectedId}
              onSelect={setSelectedId}
              busy={updateStatus.isPending || completeTask.isPending}
              onMove={(taskId, status) =>
                updateStatus.mutate({ id: taskId, status })
              }
            />
          )}
        </div>
      ) : null}

      <div
        className={
          view === "table"
            ? "grid gap-4 lg:grid-cols-[1.4fr_1fr]"
            : "grid gap-4"
        }
      >
        {view === "table" ? (
          <div className="overflow-x-auto rounded-lg border border-border">
            <table className="min-w-full text-left text-sm">
              <thead className="bg-muted/60 text-muted-foreground">
                <tr>
                  <th className="px-3 py-2 font-medium">Title</th>
                  <th className="px-3 py-2 font-medium">Status</th>
                  <th className="px-3 py-2 font-medium">Due</th>
                  <th className="px-3 py-2 font-medium">Baseline</th>
                </tr>
              </thead>
              <tbody>
                {tasks.map((task) => (
                  <tr
                    key={task.id}
                    className={`cursor-pointer border-t border-border ${
                      selectedId === task.id ? "bg-muted/40" : ""
                    }`}
                    onClick={() => setSelectedId(task.id)}
                  >
                    <td className="px-3 py-2">{task.title}</td>
                    <td className="px-3 py-2">{task.status}</td>
                    <td className="px-3 py-2">{task.due_date}</td>
                    <td className="px-3 py-2">{task.baseline_due_date}</td>
                  </tr>
                ))}
              </tbody>
            </table>
            {tasks.length === 0 && (
              <p className="px-4 py-6 text-sm text-muted-foreground">
                No tasks yet. Create one linked to a goal.
              </p>
            )}
          </div>
        ) : null}

        <div
          className={`space-y-4 rounded-lg border border-border bg-card p-4 ${
            view === "board" ? "max-w-xl" : ""
          }`}
        >
          {!selected && (
            <p className="text-sm text-muted-foreground">
              Select a task to complete it, request an extension, or view events.
            </p>
          )}
          {selected && (
            <>
              <div>
                <h2 className="text-lg font-semibold">{selected.title}</h2>
                <p className="text-xs text-muted-foreground">
                  Due {selected.due_date} · baseline {selected.baseline_due_date}
                  {selected.lateness ? ` · ${selected.lateness}` : ""}
                </p>
                <Link
                  href={`/evidence?task_id=${selected.id}`}
                  className="mt-2 inline-block text-xs font-medium text-primary underline-offset-2 hover:underline"
                >
                  Attach evidence
                </Link>
              </div>
              {canAssign ? (
                <div className="space-y-2 border-t border-border pt-3">
                  <p className="text-sm font-medium">Assign / bucket</p>
                  <select
                    className="h-10 w-full rounded-md border border-border bg-background px-3 text-sm"
                    value={selected.assignee_id ?? ""}
                    onChange={(e) =>
                      assignTask.mutate({
                        id: selected.id,
                        assignee_id: e.target.value
                          ? Number(e.target.value)
                          : null,
                        bucket_id: selected.bucket_id,
                      })
                    }
                  >
                    <option value="">Unassigned</option>
                    {assignableUsers.map((candidate) => (
                      <option key={candidate.id} value={candidate.id}>
                        {candidate.name}
                      </option>
                    ))}
                  </select>
                  <select
                    className="h-10 w-full rounded-md border border-border bg-background px-3 text-sm"
                    value={selected.bucket_id ?? ""}
                    onChange={(e) =>
                      assignTask.mutate({
                        id: selected.id,
                        assignee_id: selected.assignee_id,
                        bucket_id: e.target.value
                          ? Number(e.target.value)
                          : null,
                      })
                    }
                  >
                    <option value="">No bucket</option>
                    {buckets.map((bucket) => (
                      <option key={bucket.id} value={bucket.id}>
                        {bucket.name}
                      </option>
                    ))}
                  </select>
                </div>
              ) : null}
              {selected.status !== "done" && (
                <div className="flex flex-wrap gap-2">
                  <Button
                    size="sm"
                    onClick={() => completeTask.mutate(selected.id)}
                    disabled={completeTask.isPending}
                  >
                    Complete
                  </Button>
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() =>
                      updateStatus.mutate({
                        id: selected.id,
                        status: "in_progress",
                      })
                    }
                  >
                    In progress
                  </Button>
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() =>
                      updateStatus.mutate({ id: selected.id, status: "blocked" })
                    }
                  >
                    Blocked
                  </Button>
                </div>
              )}
              {selected.status !== "done" && (
                <div className="space-y-2 border-t border-border pt-3">
                  <div className="text-sm font-medium">Request extension</div>
                  <input
                    type="date"
                    className="h-10 w-full rounded-md border border-border bg-background px-3 text-sm"
                    value={extensionDate}
                    onChange={(e) => setExtensionDate(e.target.value)}
                  />
                  <textarea
                    className="min-h-20 w-full rounded-md border border-border bg-background px-3 py-2 text-sm"
                    placeholder="Reason"
                    value={extensionReason}
                    onChange={(e) => setExtensionReason(e.target.value)}
                  />
                  <Button
                    size="sm"
                    variant="secondary"
                    disabled={
                      !extensionDate ||
                      !extensionReason.trim() ||
                      requestExtension.isPending
                    }
                    onClick={() =>
                      requestExtension.mutate({
                        id: selected.id,
                        new_due_date: extensionDate,
                        reason: extensionReason.trim(),
                      })
                    }
                  >
                    Submit extension
                  </Button>
                </div>
              )}
              <div className="border-t border-border pt-3">
                <div className="mb-2 text-sm font-medium">Events</div>
                <ul className="space-y-2 text-xs text-muted-foreground">
                  {(eventsQuery.data?.data ?? []).map((event) => (
                    <li key={event.id}>
                      {event.created_at
                        ? new Date(event.created_at).toLocaleString()
                        : "—"}{" "}
                      · {event.type}
                    </li>
                  ))}
                  {(eventsQuery.data?.data ?? []).length === 0 && (
                    <li>No events yet.</li>
                  )}
                </ul>
              </div>
            </>
          )}
        </div>
      </div>
    </div>
  );
}
