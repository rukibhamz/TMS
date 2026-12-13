"use client";

import { useQuery } from "@tanstack/react-query";
import { useAuth } from "@/components/auth-provider";
import { apiFetch } from "@/lib/api";
import type { AuditLog } from "@/types/api";

type ListResponse<T> = { data: T[] };

export default function AdminAuditLogPage() {
  const { hasRole } = useAuth();

  const logsQuery = useQuery({
    queryKey: ["audit-logs"],
    queryFn: () => apiFetch<ListResponse<AuditLog>>("/api/v1/audit-logs"),
    enabled: hasRole("admin"),
  });

  if (!hasRole("admin")) {
    return (
      <div className="rounded-lg border border-border bg-card p-6">
        <h1 className="text-lg font-semibold">Permission denied</h1>
        <p className="mt-1 text-sm text-muted-foreground">
          Only admins can view the audit log.
        </p>
      </div>
    );
  }

  const logs = logsQuery.data?.data ?? [];

  return (
    <div className="space-y-4">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">Audit log</h1>
        <p className="text-sm text-muted-foreground">
          Append-only security and access events.
        </p>
      </div>

      {logsQuery.isLoading && (
        <p className="text-sm text-muted-foreground">Loading…</p>
      )}
      {logsQuery.isError && (
        <p className="text-sm text-destructive">Could not load audit logs.</p>
      )}

      <div className="overflow-x-auto rounded-lg border border-border">
        <table className="min-w-full text-left text-sm">
          <thead className="bg-muted/60 text-muted-foreground">
            <tr>
              <th className="px-3 py-2 font-medium">When</th>
              <th className="px-3 py-2 font-medium">Action</th>
              <th className="px-3 py-2 font-medium">Actor</th>
              <th className="px-3 py-2 font-medium">Entity</th>
              <th className="px-3 py-2 font-medium">IP</th>
            </tr>
          </thead>
          <tbody>
            {logs.map((log) => (
              <tr key={log.id} className="border-t border-border">
                <td className="px-3 py-2 whitespace-nowrap">{log.created_at}</td>
                <td className="px-3 py-2">{log.action}</td>
                <td className="px-3 py-2">{log.actor_id ?? "—"}</td>
                <td className="px-3 py-2">
                  {log.entity_type
                    ? `${log.entity_type}#${log.entity_id}`
                    : "—"}
                </td>
                <td className="px-3 py-2">{log.ip ?? "—"}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      {logs.length === 0 && !logsQuery.isLoading && (
        <p className="text-sm text-muted-foreground">No audit events yet.</p>
      )}
    </div>
  );
}
