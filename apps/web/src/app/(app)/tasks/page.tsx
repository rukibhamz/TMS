"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Columns3, List, Plus, Search, X } from "lucide-react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { FormEvent, useEffect, useRef, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { TaskKanban } from "@/components/tasks/task-kanban";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch } from "@/lib/api";
import {
  byDueDate,
  columns,
  dueOptions,
  matchesDue,
  openTask,
  taskQuery,
} from "@/lib/tasks";
import { shiftDay, shortDay } from "@/lib/work-dates";
import type { User } from "@/types/api";
import type { Goal, TaskBucket, TaskEvent } from "@/types/work";

const priorities = ["high", "medium", "low"];
const blank = {
  q: "",
  status: "",
  due: "",
  priority: "",
  goal: "",
  owner: "",
  bucket: "",
};
type Change = {
  path: string;
  method: "POST" | "PATCH";
  body?: object;
  message: string;
};

function eventLabel(event: TaskEvent) {
  const values = event.new_value ?? {};
  const field = Object.keys(values)[0];
  if (event.type === "completed")
    return (
      "Completed · " + String(values.lateness ?? "done").replaceAll("_", " ")
    );
  if (event.type === "updated" && field) {
    const display = (value: unknown) =>
      String(value ?? "None").replaceAll("_", " ");
    return `${display(field)} · ${display(event.old_value?.[field])} → ${display(values[field])}`;
  }
  if (event.type === "due_date_changed")
    return `Due date changed to ${String(values.due_date)}`;
  return event.type.replaceAll("_", " ");
}

export default function TasksPage() {
  const { user, hasRole } = useAuth();
  const client = useQueryClient();
  const params = useSearchParams();
  const manager = hasRole("hod", "admin");
  const canCreate = hasRole("staff", "hod", "admin");
  const [view, setView] = useState<"board" | "table">("board");
  const [sort, setSort] = useState("due");
  const [filters, setFilters] = useState({
    ...blank,
    due: params.get("due") || "",
    goal: params.get("goal") || "",
    owner: params.get("owner") || "",
    status: params.get("status") || "",
  });
  const [creating, setCreating] = useState(false);
  const [feedback, setFeedback] = useState("");
  const dialog = useRef<HTMLDialogElement>(null);
  const selectedId = Number(params.get("task")) || null;
  const tasks = useQuery(taskQuery);
  const goals = useQuery({
    queryKey: ["goals", "options"],
    queryFn: ({ signal }) => allPages<Goal>("/api/v1/goals", signal),
  });
  const buckets = useQuery({
    queryKey: ["task-buckets"],
    queryFn: ({ signal }) =>
      allPages<TaskBucket>("/api/v1/task-buckets", signal),
  });
  const users = useQuery({
    queryKey: ["users-for-assign"],
    enabled: manager,
    queryFn: ({ signal }) => allPages<User>("/api/v1/users", signal),
  });
  const events = useQuery({
    queryKey: ["task-events", selectedId],
    enabled: !!selectedId,
    queryFn: ({ signal }) =>
      allPages<TaskEvent>(`/api/v1/tasks/${selectedId}/events`, signal),
  });
  const all = tasks.data?.data ?? [];
  const selected = all.find((t) => t.id === selectedId);
  const people =
    users.data?.data.filter((person) => person.status !== "deactivated") ?? [];
  const goalList = goals.data?.data ?? [];
  const bucketList = buckets.data?.data ?? [];
  const visible = all
    .filter(
      (t) =>
        (!filters.q.trim() ||
          [t.title, t.ref, t.description, t.assignee_name, "#" + t.id]
            .join(" ")
            .toLowerCase()
            .includes(filters.q.trim().toLowerCase())) &&
        (!filters.status || t.status === filters.status) &&
        (!filters.priority || t.priority === filters.priority) &&
        (!filters.goal || String(t.goal_id) === filters.goal) &&
        (!filters.bucket || String(t.bucket_id) === filters.bucket) &&
        (!filters.owner || String(t.assignee_id) === filters.owner) &&
        matchesDue(t, filters.due),
    )
    .sort((a, b) =>
      sort === "new"
        ? b.id - a.id
        : sort === "priority"
          ? priorities.indexOf(a.priority) - priorities.indexOf(b.priority) ||
            byDueDate(a, b)
          : byDueDate(a, b),
    );

  useEffect(() => {
    const panel = dialog.current;
    if (selectedId && panel && !panel.open) panel.showModal();
    if (!selectedId && panel?.open) panel.close();
  }, [selectedId]);

  const save = useMutation({
    mutationFn: ({ path, method, body }: Change) =>
      apiFetch("/api/v1/tasks" + path, { method, body: JSON.stringify(body) }),
    onMutate: () => setFeedback(""),
    onSuccess: async (_, change) => {
      if (!change.path) {
        setCreating(false);
        setFilters(blank);
      }
      await Promise.all(
        [
          "tasks",
          "task-events",
          "schedule-items",
          "assignment-queue",
          "approvals",
          "programme-readiness",
          "dashboard-strip",
          "notifications",
        ].map((key) => client.invalidateQueries({ queryKey: [key] })),
      );
      setFeedback(change.message);
    },
  });
  function select(id: number | null) {
    const url = new URL(window.location.href);
    if (id) url.searchParams.set("task", String(id));
    else url.searchParams.delete("task");
    window.history.replaceState(null, "", url);
    setFeedback("");
    if (!save.isPending) save.reset();
  }
  function patch(id: number, body: object) {
    save.mutate({
      path: "/" + id,
      method: "PATCH",
      body,
      message: "Task updated.",
    });
  }
  function move(id: number, status: string) {
    if (status === "done")
      save.mutate({
        path: "/" + id + "/complete",
        method: "POST",
        message: "Task completed.",
      });
    else patch(id, { status });
  }
  function create(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(event.currentTarget));
    save.mutate({
      path: "",
      method: "POST",
      message: "Task created.",
      body: {
        ...values,
        assignee_id: Number(values.assignee_id || user?.id),
        goal_id: Number(values.goal_id),
        bucket_id: Number(values.bucket_id) || null,
      },
    });
  }
  const notice = save.error ? (
    <p role="alert" className="text-sm text-destructive">
      {save.error.message}
    </p>
  ) : feedback ? (
    <p role="status" className="text-sm font-medium text-primary">
      {feedback}
    </p>
  ) : null;
  const field = (key: keyof typeof blank) => ({
    value: filters[key],
    onChange: (e: React.ChangeEvent<HTMLSelectElement | HTMLInputElement>) =>
      setFilters((current) => ({ ...current, [key]: e.target.value })),
  });
  const peopleOptions = people.map((person) => (
    <option key={person.id} value={person.id}>
      {person.name}
    </option>
  ));
  const bucketOptions = bucketList.map((b) => (
    <option key={b.id} value={b.id}>
      {b.name}
    </option>
  ));
  const statusOptions = columns.map((c) => (
    <option key={c.status} value={c.status}>
      {c.label}
    </option>
  ));
  const priorityOptions = priorities.map((p) => (
    <option key={p} value={p}>
      {p[0].toUpperCase() + p.slice(1)}
    </option>
  ));

  return (
    <div className="space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="page-title">Tasks</h1>
          <p className="page-subtitle">
            {tasks.isSuccess
              ? `${visible.length} of ${all.length} tasks · ${visible.filter(openTask).length} open`
              : "Work by status and due date"}
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <div className="surface-card flex p-1">
            {(["board", "table"] as const).map((mode) => (
              <Button
                key={mode}
                variant={view === mode ? "secondary" : "ghost"}
                aria-pressed={view === mode}
                size="sm"
                onClick={() => setView(mode)}
              >
                {mode === "board" ? (
                  <>
                    <Columns3 size={15} />
                    Board
                  </>
                ) : (
                  <>
                    <List size={15} />
                    Table
                  </>
                )}
              </Button>
            ))}
          </div>
          {canCreate && (
            <Button
              variant="accent"
              aria-expanded={creating}
              onClick={() => {
                setCreating(!creating);
                setFeedback("");
              }}
            >
              {creating ? (
                "Cancel"
              ) : (
                <>
                  <Plus size={16} />
                  New task
                </>
              )}
            </Button>
          )}
        </div>
      </header>
      {creating && (
        <form
          onSubmit={create}
          className="surface-card grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3"
        >
          <label className="sm:col-span-2">
            <span className="field-label">Title</span>
            <input
              autoFocus
              className="field-input"
              name="title"
              required
              maxLength={255}
            />
          </label>
          <label>
            <span className="field-label">Due date</span>
            <input
              name="due_date"
              type="date"
              className="field-input"
              required
            />
          </label>
          <label className="min-w-0">
            <span className="field-label">Goal</span>
            <select
              className="field-input"
              name="goal_id"
              defaultValue={filters.goal}
              required
            >
              <option value="">Choose a goal</option>
              {goalList
                .filter((g) => g.status !== "archived" && !g.period_closed)
                .map((g) => (
                  <option key={g.id} value={g.id}>
                    {g.title}
                  </option>
                ))}
            </select>
            {goals.isSuccess &&
              !goalList.some(
                (g) => g.status !== "archived" && !g.period_closed,
              ) && (
                <span className="text-xs">
                  An active goal in an open period is required.{" "}
                  <Link className="underline" href="/goals">
                    View goals
                  </Link>
                </span>
              )}
          </label>
          <label>
            <span className="field-label">Priority</span>
            <select
              className="field-input"
              name="priority"
              defaultValue="medium"
            >
              {priorityOptions}
            </select>
          </label>
          {manager && (
            <>
              <label>
                <span className="field-label">Assignee</span>
                <select
                  className="field-input"
                  name="assignee_id"
                  defaultValue={user?.id}
                  required
                >
                  {peopleOptions}
                </select>
              </label>
              <label>
                <span className="field-label">Bucket</span>
                <select className="field-input" name="bucket_id">
                  <option value="">No bucket</option>
                  {bucketOptions}
                </select>
              </label>
            </>
          )}
          <label className="sm:col-span-2">
            <span className="field-label">Description</span>
            <textarea className="field-input h-16 py-2" name="description" />
          </label>
          <Button
            className="self-end justify-self-start"
            type="submit"
            disabled={save.isPending}
          >
            Create task
          </Button>
        </form>
      )}
      {!selectedId && notice}
      {(goals.isError || buckets.isError || users.isError) && (
        <p role="alert" className="text-sm text-destructive">
          Some goals, people or buckets could not load. Refresh to try again.
        </p>
      )}
      <div className="surface-card grid grid-cols-2 gap-2 p-3 md:grid-cols-4 xl:grid-cols-5">
        <label className="relative col-span-2">
          <Search
            size={16}
            className="absolute left-3 top-2.5 text-muted-foreground"
          />
          <input
            aria-label="Search tasks"
            type="search"
            className="field-input pl-9"
            placeholder="Search tasks, names or references"
            {...field("q")}
          />
        </label>
        <select
          className="field-input"
          aria-label="Status"
          {...field("status")}
        >
          <option value="">All statuses</option>
          {statusOptions}
        </select>
        <select
          className="field-input"
          aria-label="Priority"
          {...field("priority")}
        >
          <option value="">All priorities</option>
          {priorityOptions}
        </select>
        <select className="field-input" aria-label="Due date" {...field("due")}>
          <option value="">All due dates</option>
          {Object.entries(dueOptions).map(([v, label]) => (
            <option key={v} value={v}>
              {label}
            </option>
          ))}
        </select>
        <select className="field-input" aria-label="Goal" {...field("goal")}>
          <option value="">All goals</option>
          {goalList.map((g) => (
            <option key={g.id} value={g.id}>
              {g.title}
            </option>
          ))}
        </select>
        <select
          className="field-input"
          aria-label="Bucket"
          {...field("bucket")}
        >
          <option value="">All buckets</option>
          {bucketOptions}
        </select>
        <select
          className="field-input"
          aria-label="Assignee"
          {...field("owner")}
        >
          <option value="">All assignees</option>
          <option value={user?.id}>Assigned to me</option>
          {manager && <option value="null">Unassigned</option>}
          {Array.from(
            new Map(
              all
                .filter((t) => t.assignee_id && t.assignee_id !== user?.id)
                .map((t) => [t.assignee_id, t.assignee_name]),
            ),
          ).map(([id, name]) => (
            <option key={id} value={String(id)}>
              {name}
            </option>
          ))}
        </select>
        <select
          className="field-input"
          aria-label="Sort tasks"
          value={sort}
          onChange={(e) => setSort(e.target.value)}
        >
          <option value="due">Due date first</option>
          <option value="priority">Priority first</option>
          <option value="new">Newest first</option>
        </select>
        <Button
          variant="ghost"
          size="sm"
          disabled={!Object.values(filters).some(Boolean)}
          onClick={() => setFilters(blank)}
        >
          Clear filters
        </Button>
      </div>
      {tasks.isLoading ? (
        <p role="status">Loading tasks…</p>
      ) : tasks.isError ? (
        <div role="alert">
          {tasks.error.message}{" "}
          <Button variant="outline" onClick={() => tasks.refetch()}>
            Retry
          </Button>
        </div>
      ) : !visible.length ? (
        <p className="surface-card p-8 text-center text-sm">
          {all.length
            ? "No tasks match these filters."
            : "No tasks yet. Assigned work will appear here."}
        </p>
      ) : view === "board" ? (
        <TaskKanban
          tasks={visible}
          selectedId={selectedId}
          onSelect={select}
          onMove={move}
          busy={save.isPending}
        />
      ) : (
        <div className="surface-card overflow-x-auto">
          <table className="data-table">
            <thead>
              <tr>
                {[
                  "Task",
                  "Assignee",
                  "Status",
                  "Priority",
                  "Bucket",
                  "Due date",
                ].map((label) => (
                  <th key={label} scope="col">
                    {label}
                  </th>
                ))}
              </tr>
            </thead>
            <tbody>
              {visible.map((t) => (
                <tr key={t.id}>
                  <td>
                    <button
                      className="min-w-36 text-left font-semibold text-primary hover:underline [overflow-wrap:anywhere]"
                      onClick={() => select(t.id)}
                    >
                      {t.title}
                    </button>
                  </td>
                  <td>{t.assignee_name || "Unassigned"}</td>
                  <td className="whitespace-nowrap">
                    {columns.find((c) => c.status === t.status)?.label}
                  </td>
                  <td className="capitalize">{t.priority}</td>
                  <td>
                    {bucketList.find((b) => b.id === t.bucket_id)?.name ?? "—"}
                  </td>
                  <td
                    className={
                      matchesDue(t, "overdue")
                        ? "font-semibold text-red-700"
                        : ""
                    }
                  >
                    {matchesDue(t, "overdue") && "Overdue · "}
                    {shortDay(t.due_date)}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
      <dialog
        ref={dialog}
        onCancel={(e) => {
          e.preventDefault();
          select(null);
        }}
        aria-labelledby="task-title"
        className="fixed inset-y-0 left-auto right-0 m-0 h-dvh max-h-none w-full max-w-lg overflow-y-auto bg-card p-5 text-foreground shadow-xl backdrop:bg-black/30 sm:p-6"
      >
        <div className="mb-5 flex items-start justify-between gap-4">
          <h2
            className="text-xl font-bold [overflow-wrap:anywhere]"
            id="task-title"
          >
            {selected?.title || "Task details"}
          </h2>
          <Button
            className="shrink-0"
            size="icon"
            variant="outline"
            aria-label="Close task"
            onClick={() => select(null)}
          >
            <X size={18} />
          </Button>
        </div>
        {selected ? (
          <div key={selected.id} className="space-y-5 text-sm">
            {selected.description && (
              <p className="whitespace-pre-wrap [overflow-wrap:anywhere]">
                {selected.description}
              </p>
            )}
            <div className="grid grid-cols-2 gap-3 rounded-lg bg-muted/50 p-3">
              <p>
                <span className="field-label">Original due date</span>
                {selected.baseline_due_date}
              </p>
              <p>
                <span className="field-label">Current due date</span>
                {selected.due_date}
              </p>
              <p>
                <span className="field-label">Priority</span>
                <span className="capitalize">{selected.priority}</span>
              </p>
              <p>
                <span className="field-label">Assigned to</span>
                {selected.assignee_name ?? "Unassigned"}
              </p>
            </div>
            {selected.goal_id && (
              <p>
                Goal ·{" "}
                {goalList.find((g) => g.id === selected.goal_id)?.title ||
                  "#" + selected.goal_id}
              </p>
            )}
            {selected.programme_id && (
              <Link
                className="block text-primary underline"
                href={`/programmes/${selected.programme_id}`}
              >
                View programme
              </Link>
            )}
            <fieldset
              disabled={!selected.can_update || save.isPending}
              className="grid min-w-0 grid-cols-2 gap-3"
            >
              <label>
                <span className="field-label">Change status</span>
                <select
                  className="field-input"
                  value={selected.status}
                  onChange={(e) => move(selected.id, e.target.value)}
                >
                  {statusOptions}
                </select>
              </label>
              {openTask(selected) && (
                <Button
                  className="self-end"
                  onClick={() => move(selected.id, "done")}
                >
                  Mark done
                </Button>
              )}
              {manager && (
                <>
                  <label>
                    <span className="field-label">Assign to</span>
                    <select
                      className="field-input"
                      value={selected.assignee_id ?? ""}
                      onChange={(e) =>
                        patch(selected.id, {
                          assignee_id: Number(e.target.value) || null,
                        })
                      }
                    >
                      <option value="">Unassigned</option>
                      {peopleOptions}
                    </select>
                  </label>
                  <label>
                    <span className="field-label">Bucket</span>
                    <select
                      className="field-input"
                      value={selected.bucket_id ?? ""}
                      onChange={(e) =>
                        patch(selected.id, {
                          bucket_id: Number(e.target.value) || null,
                        })
                      }
                    >
                      <option value="">No bucket</option>
                      {bucketOptions}
                    </select>
                  </label>
                </>
              )}
            </fieldset>
            {!selected.can_update && (
              <p className="text-muted-foreground">This task is read-only.</p>
            )}
            <Link
              href={`/evidence?task_id=${selected.id}`}
              className="block font-semibold text-primary underline"
            >
              View or attach evidence
            </Link>
            {openTask(selected) &&
              selected.can_extend &&
              selected.assignee_id && (
                <details>
                  <summary className="cursor-pointer font-semibold">
                    Request an extension
                  </summary>
                  <form
                    className="mt-3 space-y-3"
                    onSubmit={(e) => {
                      e.preventDefault();
                      const form = e.currentTarget;
                      save.mutate(
                        {
                          path: "/" + selected.id + "/extensions",
                          method: "POST",
                          body: Object.fromEntries(new FormData(form)),
                          message: "Extension sent for approval.",
                        },
                        { onSuccess: () => form.reset() },
                      );
                    }}
                  >
                    <label className="block">
                      <span className="field-label">New due date</span>
                      <input
                        name="new_due_date"
                        type="date"
                        className="field-input"
                        min={shiftDay(selected.due_date, 1)}
                        required
                      />
                    </label>
                    <label className="block">
                      <span className="field-label">Reason</span>
                      <textarea
                        className="field-input h-20 py-2"
                        name="reason"
                        maxLength={2000}
                        required
                      />
                    </label>
                    <Button type="submit" disabled={save.isPending}>
                      Send request
                    </Button>
                  </form>
                </details>
              )}
            {notice}
            <section className="border-t pt-4">
              <h3 className="font-semibold">Activity</h3>
              {events.isLoading && <p>Loading history…</p>}
              {events.error && <p role="alert">{events.error.message}</p>}
              {events.data?.data.length === 0 && <p>No activity recorded.</p>}
              <ol className="mt-3 space-y-3">
                {events.data?.data.map((event) => (
                  <li
                    key={event.id}
                    className="border-l-2 border-primary/40 pl-3 [overflow-wrap:anywhere]"
                  >
                    <p className="first-letter:uppercase">
                      {eventLabel(event)}
                    </p>
                    <span className="text-xs text-muted-foreground">
                      {event.created_at &&
                        new Date(event.created_at).toLocaleString()}
                    </span>
                  </li>
                ))}
              </ol>
            </section>
          </div>
        ) : (
          <p>{tasks.isLoading ? "Loading…" : "This task is unavailable."}</p>
        )}
      </dialog>
    </div>
  );
}
