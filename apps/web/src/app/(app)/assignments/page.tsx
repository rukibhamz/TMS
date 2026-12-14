"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch, ensureCsrfCookie } from "@/lib/api";
import type { User } from "@/types/api";
import type { Task, TaskBucket } from "@/types/work";

type Drafts = Record<number, { assigneeId: string; bucketId: string }>;

export default function AssignmentsPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const canManage = hasRole("hod", "admin");
  const [bucketFilter, setBucketFilter] = useState("");
  const [drafts, setDrafts] = useState<Drafts>({});
  const [error, setError] = useState<string | null>(null);

  const queueQuery = useQuery({
    queryKey: ["assignment-queue", bucketFilter],
    enabled: canManage,
    queryFn: ({ signal }) => {
      const params = new URLSearchParams({
        unassigned: "1",
        per_page: "100",
      });
      if (bucketFilter) params.set("bucket_id", bucketFilter);
      return allPages<Task>(`/api/v1/tasks?${params}`, signal);
    },
  });

  const bucketsQuery = useQuery({
    queryKey: ["task-buckets"],
    enabled: canManage,
    queryFn: ({ signal }) => allPages<TaskBucket>("/api/v1/task-buckets", signal),
  });

  const usersQuery = useQuery({
    queryKey: ["users-for-assign"],
    enabled: canManage,
    queryFn: ({ signal }) => allPages<User>("/api/v1/users", signal),
  });

  const assign = useMutation({
    mutationFn: async ({
      taskId,
      assigneeId,
      bucketId,
    }: {
      taskId: number;
      assigneeId: number;
      bucketId?: number | null;
    }) => {
      await ensureCsrfCookie();
      return apiFetch(`/api/v1/tasks/${taskId}`, {
        method: "PATCH",
        body: JSON.stringify({
          assignee_id: assigneeId,
          bucket_id: bucketId ?? null,
        }),
      });
    },
    onSuccess: (_data, variables) => {
      setError(null);
      setDrafts((current) => {
        const next = { ...current };
        delete next[variables.taskId];
        return next;
      });
      void queryClient.invalidateQueries({ queryKey: ["assignment-queue"] });
      void queryClient.invalidateQueries({ queryKey: ["tasks"] });
      void queryClient.invalidateQueries({ queryKey: ["schedule-items"] });
    },
    onError: () => setError("Could not assign that task."),
  });

  const tasks = queueQuery.data?.data ?? [];
  const buckets = bucketsQuery.data?.data ?? [];
  const staff = useMemo(
    () =>
      (usersQuery.data?.data ?? []).filter((candidate) => {
        if (hasRole("admin")) return true;
        return candidate.department_id === user?.department_id;
      }),
    [usersQuery.data?.data, hasRole, user?.department_id],
  );

  function draftFor(task: Task) {
    return (
      drafts[task.id] ?? {
        assigneeId: "",
        bucketId: task.bucket_id ? String(task.bucket_id) : "",
      }
    );
  }

  if (!canManage) {
    return (
      <div className="space-y-4">
        <PageHeader
          title="Assignment queue"
          description="Unassigned departmental tasks waiting for a named owner."
        />
        <div className="surface-card p-6 text-sm text-muted-foreground">
          Only HOD and admin can assign tasks. Staff work from their own Tasks
          board once assigned.
        </div>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      <PageHeader
        title="Assignment queue"
        description="Unassigned tasks for your department. Assigning someone adds the work to their daily schedule."
        actions={
          <Link
            href="/buckets"
            className="text-sm font-medium text-primary underline-offset-2 hover:underline"
          >
            Manage buckets
          </Link>
        }
      />

      <div className="flex flex-wrap items-end gap-3">
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Bucket filter</span>
          <select
            className="field-input"
            value={bucketFilter}
            onChange={(e) => setBucketFilter(e.target.value)}
          >
            <option value="">All buckets</option>
            {buckets.map((bucket) => (
              <option key={bucket.id} value={bucket.id}>
                {bucket.name}
              </option>
            ))}
          </select>
        </label>
        <Badge variant="secondary">{tasks.length} waiting</Badge>
      </div>

      {error ? <p className="text-sm text-destructive">{error}</p> : null}
      {(queueQuery.isError || usersQuery.isError || bucketsQuery.isError) && (
        <p role="alert" className="text-sm text-destructive">Could not load all assignments, people or buckets. Refresh to retry.</p>
      )}

      {queueQuery.isLoading ? (
        <p className="text-sm text-muted-foreground">Loading queue…</p>
      ) : null}

      <ul className="divide-y divide-border surface-card overflow-hidden">
        {tasks.map((task) => {
          const draft = draftFor(task);
          return (
            <li
              key={task.id}
              className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
            >
              <div className="min-w-0 space-y-1">
                <p className="font-medium">{task.title}</p>
                <p className="text-xs text-muted-foreground">
                  Due {task.due_date}
                  {task.programme_id ? ` · programme #${task.programme_id}` : ""}
                  {task.goal_id ? ` · goal #${task.goal_id}` : ""}
                  {task.bucket_id
                    ? ` · ${buckets.find((b) => b.id === task.bucket_id)?.name ?? `bucket #${task.bucket_id}`}`
                    : ""}
                </p>
              </div>
              <div className="flex flex-wrap items-center gap-2">
                <select
                  className="field-input min-w-[10rem]"
                  aria-label={`Assign ${task.title} to`}
                  value={draft.assigneeId}
                  disabled={assign.isPending || staff.length === 0}
                  onChange={(e) =>
                    setDrafts((current) => ({
                      ...current,
                      [task.id]: {
                        ...draft,
                        assigneeId: e.target.value,
                      },
                    }))
                  }
                >
                  <option value="">Assign to…</option>
                  {staff.map((candidate) => (
                    <option key={candidate.id} value={candidate.id}>
                      {candidate.name}
                    </option>
                  ))}
                </select>
                <select
                  className="field-input min-w-[8rem]"
                  aria-label={`Bucket for ${task.title}`}
                  value={draft.bucketId}
                  disabled={assign.isPending}
                  onChange={(e) =>
                    setDrafts((current) => ({
                      ...current,
                      [task.id]: {
                        ...draft,
                        bucketId: e.target.value,
                      },
                    }))
                  }
                >
                  <option value="">No bucket</option>
                  {buckets.map((bucket) => (
                    <option key={bucket.id} value={bucket.id}>
                      {bucket.name}
                    </option>
                  ))}
                </select>
                <Button
                  size="sm"
                  disabled={assign.isPending}
                  onClick={() => {
                    const assigneeId = Number(draft.assigneeId || 0);
                    if (!assigneeId) {
                      setError("Choose a staff member before assigning.");
                      return;
                    }
                    assign.mutate({
                      taskId: task.id,
                      assigneeId,
                      bucketId: draft.bucketId ? Number(draft.bucketId) : null,
                    });
                  }}
                >
                  Assign
                </Button>
              </div>
            </li>
          );
        })}
        {queueQuery.isSuccess && tasks.length === 0 ? (
          <li className="px-4 py-8 text-center text-sm text-muted-foreground">
            Assignment queue is empty.
          </li>
        ) : null}
      </ul>
    </div>
  );
}
