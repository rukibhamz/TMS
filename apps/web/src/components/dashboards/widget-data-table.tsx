"use client";

import { Badge } from "@/components/ui/badge";
import type { TableColumn } from "@/types/dashboards";

function ragVariant(cell: string): "success" | "warning" | "destructive" | "secondary" {
  const s = cell.toLowerCase();
  if (s === "green" || s === "g") return "success";
  if (s === "amber" || s === "yellow" || s === "a") return "warning";
  if (s === "red" || s === "r") return "destructive";
  return "secondary";
}

function formatColumnLabel(key: string): string {
  return key.replace(/_/g, " ");
}

export function WidgetDataTable({
  rows,
  columns,
}: {
  rows: Record<string, string | number | null>[];
  columns?: TableColumn[];
}) {
  if (!rows.length) {
    return (
      <p className="text-sm text-muted-foreground">No rows in this table yet.</p>
    );
  }

  const normalized = columns?.map((column: TableColumn | string) =>
    typeof column === "string" ? { key: column, label: formatColumnLabel(column) } : column);
  const keys =
    normalized?.map((c) => c.key) ??
    Array.from(
      rows.reduce((set, row) => {
        Object.keys(row).forEach((k) => set.add(k));
        return set;
      }, new Set<string>()),
    );

  const labels = new Map(
    (normalized ?? []).map((c) => [c.key, c.label] as const),
  );

  return (
    <div className="overflow-x-auto rounded-md border border-border">
      <table className="w-full min-w-[32rem] text-left text-sm">
        <thead className="border-b border-border bg-muted/40">
          <tr>
            {keys.map((key) => (
              <th
                key={key}
                className="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground"
              >
                {labels.get(key) ?? formatColumnLabel(key)}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-border">
          {rows.map((row, i) => (
            <tr key={i} className="bg-card">
              {keys.map((key) => {
                const raw = row[key];
                const text =
                  raw === null || raw === undefined ? "—" : String(raw);
                const isRag =
                  key === "rag" || key === "status" || key.endsWith("_rag");
                return (
                  <td key={key} className="px-3 py-2">
                    {isRag && raw !== null && raw !== undefined ? (
                      <Badge variant={ragVariant(text)}>{text}</Badge>
                    ) : (
                      <span className="text-foreground">{text}</span>
                    )}
                  </td>
                );
              })}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
