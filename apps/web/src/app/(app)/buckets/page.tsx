"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Button } from "@/components/ui/button";
import { apiFetch, ensureCsrfCookie } from "@/lib/api";
import type { Paginated } from "@/types/api";
import type { TaskBucket } from "@/types/work";

export default function BucketsPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const canManage = hasRole("hod", "admin");
  const [name, setName] = useState("");
  const [description, setDescription] = useState("");
  const [error, setError] = useState<string | null>(null);

  const bucketsQuery = useQuery({
    queryKey: ["task-buckets", user?.department_id],
    enabled: Boolean(user),
    queryFn: () => {
      const params = new URLSearchParams();
      if (user?.department_id && !hasRole("admin")) {
        params.set("department_id", String(user.department_id));
      }
      const qs = params.toString();
      return apiFetch<Paginated<TaskBucket>>(
        `/api/v1/task-buckets${qs ? `?${qs}` : ""}`,
      );
    },
  });

  const createBucket = useMutation({
    mutationFn: async () => {
      if (!user?.department_id && !hasRole("admin")) {
        throw new Error("No department");
      }
      await ensureCsrfCookie();
      return apiFetch("/api/v1/task-buckets", {
        method: "POST",
        body: JSON.stringify({
          department_id: user?.department_id,
          name: name.trim(),
          description: description.trim() || null,
        }),
      });
    },
    onSuccess: () => {
      setName("");
      setDescription("");
      setError(null);
      void queryClient.invalidateQueries({ queryKey: ["task-buckets"] });
    },
    onError: () => setError("Could not create bucket."),
  });

  const deleteBucket = useMutation({
    mutationFn: async (id: number) => {
      await ensureCsrfCookie();
      return apiFetch(`/api/v1/task-buckets/${id}`, { method: "DELETE" });
    },
    onSuccess: () =>
      void queryClient.invalidateQueries({ queryKey: ["task-buckets"] }),
  });

  const buckets = bucketsQuery.data?.data ?? [];

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    if (!name.trim()) return;
    createBucket.mutate();
  }

  return (
    <div className="space-y-4">
      <PageHeader
        title="Task buckets"
        description="Group departmental tasks into buckets. Staff only work on tasks assigned to them; buckets help HODs organise the queue."
      />

      {canManage && user?.department_id ? (
        <form
          onSubmit={onSubmit}
          className="surface-card grid gap-3 p-4 md:grid-cols-3"
        >
          <label className="space-y-1 text-sm md:col-span-1">
            <span className="text-muted-foreground">Name</span>
            <input
              className="field-input"
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Q1 campaigns"
              required
            />
          </label>
          <label className="space-y-1 text-sm md:col-span-2">
            <span className="text-muted-foreground">Description</span>
            <input
              className="field-input"
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              placeholder="Optional"
            />
          </label>
          <div className="md:col-span-3">
            <Button type="submit" disabled={createBucket.isPending}>
              Create bucket
            </Button>
            {error ? (
              <p className="mt-2 text-sm text-destructive">{error}</p>
            ) : null}
          </div>
        </form>
      ) : null}

      {!canManage ? (
        <p className="text-sm text-muted-foreground">
          You can view department buckets. HOD or admin can create and edit them.
        </p>
      ) : null}

      <ul className="divide-y divide-border surface-card overflow-hidden">
        {buckets.map((bucket) => (
          <li
            key={bucket.id}
            className="flex items-center justify-between gap-3 px-4 py-3 text-sm"
          >
            <div>
              <p className="font-medium">{bucket.name}</p>
              <p className="text-xs text-muted-foreground">
                {bucket.description || "No description"} · #{bucket.id}
              </p>
            </div>
            {canManage ? (
              <Button
                size="sm"
                variant="destructive"
                disabled={deleteBucket.isPending}
                onClick={() => deleteBucket.mutate(bucket.id)}
              >
                Delete
              </Button>
            ) : null}
          </li>
        ))}
        {buckets.length === 0 && !bucketsQuery.isLoading ? (
          <li className="px-4 py-8 text-center text-sm text-muted-foreground">
            No buckets yet.
          </li>
        ) : null}
      </ul>
    </div>
  );
}
