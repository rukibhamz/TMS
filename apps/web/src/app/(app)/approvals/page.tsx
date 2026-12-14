"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { allPages, apiFetch } from "@/lib/api";
import type { ApprovalItem } from "@/types/work";


export default function ApprovalsPage() {
  const { hasRole } = useAuth();
  const queryClient = useQueryClient();
  const allowed = hasRole("hod", "admin");

  const approvalsQuery = useQuery({
    queryKey: ["approvals"],
    enabled: allowed,
    queryFn: ({ signal }) => allPages<ApprovalItem>("/api/v1/approvals", signal),
  });

  const act = useMutation({
    mutationFn: ({
      id,
      action,
    }: {
      id: number;
      action: "approve" | "reject";
    }) =>
      apiFetch(`/api/v1/approvals/${id}/act`, {
        method: "POST",
        body: JSON.stringify({ action }),
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["approvals"] });
      queryClient.invalidateQueries({ queryKey: ["tasks"] });
      queryClient.invalidateQueries({ queryKey: ["schedule-items"] });
      queryClient.invalidateQueries({ queryKey: ["task-events"] });
      queryClient.invalidateQueries({ queryKey: ["notifications"] });
    },
  });

  if (!allowed) {
    return (
      <div className="rounded-lg border border-border bg-card p-6">
        <h1 className="text-lg font-semibold">Permission denied</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          Only HODs and admins can decide extension requests.
        </p>
      </div>
    );
  }

  const items = approvalsQuery.data?.data ?? [];

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">Approvals</h1>
        <p className="text-sm text-muted-foreground">
          Pending due-date extension requests for your department.
        </p>
      </div>

      {act.error && <p role="alert" className="text-sm text-destructive">{act.error.message}</p>}
      {approvalsQuery.isLoading && (
        <p className="text-sm text-muted-foreground">Loading…</p>
      )}
      {approvalsQuery.isError && (
        <p className="text-sm text-destructive">Could not load approvals.</p>
      )}

      <ul className="divide-y divide-border rounded-lg border border-border bg-card">
        {items.map((item) => {
          const ext = item.extension_request;
          const task = item.task;
          return (
            <li
              key={ext.id}
              className="flex flex-wrap items-start justify-between gap-3 px-4 py-3"
            >
              <div>
                <div className="font-medium">{task.title}</div>
                <div className="text-sm text-muted-foreground">
                  {ext.old_due_date} → {ext.new_due_date}
                </div>
                <div className="mt-1 text-sm">{ext.reason}</div>
              </div>
              <div className="flex gap-2">
                <Button
                  size="sm"
                  disabled={act.isPending}
                  onClick={() => act.mutate({ id: ext.id, action: "approve" })}
                >
                  Approve
                </Button>
                <Button
                  size="sm"
                  variant="outline"
                  disabled={act.isPending}
                  onClick={() => act.mutate({ id: ext.id, action: "reject" })}
                >
                  Reject
                </Button>
              </div>
            </li>
          );
        })}
        {items.length === 0 && !approvalsQuery.isLoading && (
          <li className="px-4 py-6 text-sm text-muted-foreground">
            No pending extensions.
          </li>
        )}
      </ul>
    </div>
  );
}
