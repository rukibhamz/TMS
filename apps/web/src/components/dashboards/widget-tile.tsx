"use client";

import { Badge } from "@/components/ui/badge";
import { cn } from "@/lib/utils";

function statusVariant(
  status: string | undefined,
): "success" | "warning" | "destructive" | "secondary" {
  if (!status) return "secondary";
  const s = status.toLowerCase();
  if (s === "ok" || s === "green" || s === "on_track") return "success";
  if (s === "warning" || s === "amber" || s === "at_risk") return "warning";
  if (s === "danger" || s === "red" || s === "critical") return "destructive";
  return "secondary";
}

export function WidgetTile({
  title,
  value,
  subtitle,
  status,
  className,
}: {
  title: string;
  value: number | string;
  subtitle?: string;
  status?: string;
  className?: string;
}) {
  return (
    <div className={cn("surface-card flex flex-col justify-between p-4", className)}>
      <div className="flex items-start justify-between gap-2">
        <p className="section-label">{title}</p>
        {status ? (
          <Badge variant={statusVariant(status)} className="shrink-0">
            {status}
          </Badge>
        ) : null}
      </div>
      <p className="mt-3 text-3xl font-bold tracking-tight text-primary">{value}</p>
      {subtitle ? (
        <p className="mt-1 text-xs text-muted-foreground">{subtitle}</p>
      ) : null}
    </div>
  );
}