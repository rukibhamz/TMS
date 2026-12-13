"use client";

import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { buttonVariants } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import { unwrapDashboardList } from "@/lib/dashboard-utils";
import type { Dashboard } from "@/types/dashboards";

export default function DashboardsListPage() {
  const dashboardsQuery = useQuery({
    queryKey: ["dashboards"],
    queryFn: async () => {
      const res = await apiFetch<{ data: Dashboard[] } | Dashboard[]>(
        "/api/v1/dashboards",
      );
      return unwrapDashboardList(res);
    },
  });

  const dashboards = dashboardsQuery.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Dashboards"
        description="Operational workbook-style views and saved chart dashboards for your department and organization."
        actions={
          <Link
            href="/dashboards/charts"
            className={buttonVariants({ variant: "default", size: "sm" })}
          >
            Chart builder
          </Link>
        }
      />

      {dashboardsQuery.isLoading ? (
        <div className="surface-card p-4 text-sm text-muted-foreground">
          Loading dashboards…
        </div>
      ) : null}

      {dashboardsQuery.isError ? (
        <div className="surface-card space-y-2 p-4 text-sm text-muted-foreground">
          <p>Dashboard list is not available yet — the API may still be deploying.</p>
          <Link
            href="/dashboards/charts"
            className={buttonVariants({ variant: "outline", size: "sm" })}
          >
            Open chart builder
          </Link>
        </div>
      ) : null}

      {!dashboardsQuery.isLoading &&
      !dashboardsQuery.isError &&
      dashboards.length === 0 ? (
        <div className="surface-card space-y-2 p-6 text-sm text-muted-foreground">
          <p>No dashboards configured yet.</p>
          <p className="text-xs">
            HOD and admin users can seed an operational dashboard from the API when
            Phase 5 backends are enabled.
          </p>
        </div>
      ) : null}

      {dashboards.length > 0 ? (
        <ul className="divide-y divide-border surface-card overflow-hidden">
          {dashboards.map((d) => (
            <li key={d.id}>
              <Link
                href={`/dashboards/${d.id}`}
                className="flex cursor-pointer items-center justify-between gap-3 px-4 py-3 transition-colors hover:bg-muted/40"
              >
                <div>
                  <p className="font-semibold">{d.name}</p>
                  {d.department_id != null ? (
                    <p className="text-xs text-muted-foreground">
                      Department #{d.department_id}
                    </p>
                  ) : (
                    <p className="text-xs text-muted-foreground">Organization</p>
                  )}
                </div>
                <Badge variant="outline">Open</Badge>
              </Link>
            </li>
          ))}
        </ul>
      ) : null}
    </div>
  );
}