"use client";

import { useQuery } from "@tanstack/react-query";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { apiFetch } from "@/lib/api";
import { unwrapOne } from "@/lib/performance-utils";
import type { KpiSnapshot } from "@/types/performance";

type KpiResponse = { data: KpiSnapshot } | KpiSnapshot;

function formatScore(score: string | number): string {
  const n = Number(score);
  if (Number.isNaN(n)) return String(score);
  return n.toFixed(2);
}

function MetricsBreakdown({ metrics }: { metrics: Record<string, unknown> }) {
  const entries = Object.entries(metrics ?? {});
  if (entries.length === 0) {
    return (
      <p className="text-sm text-muted-foreground">
        No metric breakdown in this snapshot.
      </p>
    );
  }
  return (
    <dl className="grid gap-2 sm:grid-cols-2">
      {entries.map(([key, value]) => (
        <div
          key={key}
          className="rounded-md border border-border bg-muted/30 px-3 py-2 text-sm"
        >
          <dt className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
            {key.replace(/_/g, " ")}
          </dt>
          <dd className="mt-1 space-y-1 font-medium">
            {Array.isArray(value)
              ? value.length
                ? value.map((entry, index) => (
                    <div
                      key={index}
                      className="flex flex-wrap justify-between gap-2"
                    >
                      <span>
                        {entry.department_id
                          ? "Department #" + entry.department_id
                          : "Staff #" + entry.user_id}
                      </span>
                      <span>{formatScore(entry.score)}</span>
                    </div>
                  ))
                : "No entries"
              : typeof value === "object" && value !== null
                ? Object.entries(value).map(([label, number]) => (
                    <p key={label} className="capitalize">
                      {label.replaceAll("_", " ")} · {String(number)}
                    </p>
                  ))
                : String(value ?? "—")}
          </dd>
        </div>
      ))}
    </dl>
  );
}

function KpiCard({
  title,
  snapshot,
  loading,
  error,
  emptyHint,
}: {
  title: string;
  snapshot: KpiSnapshot | null | undefined;
  loading: boolean;
  error: boolean;
  emptyHint: string;
}) {
  return (
    <section className="surface-card space-y-4 p-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="text-lg font-semibold">{title}</h2>
        {snapshot?.period?.name ? (
          <Badge variant="outline">{snapshot.period.name}</Badge>
        ) : null}
      </div>
      {loading ? (
        <p className="text-sm text-muted-foreground">Loading…</p>
      ) : null}
      {error ? (
        <p className="text-sm text-muted-foreground">
          Could not load the KPI. Check that a reporting period exists and try
          again.
        </p>
      ) : null}
      {!loading && !error && !snapshot ? (
        <p className="text-sm text-muted-foreground">{emptyHint}</p>
      ) : null}
      {snapshot ? (
        <>
          <div className="flex flex-wrap items-baseline gap-3">
            <span className="text-3xl font-bold tracking-tight text-primary">
              {formatScore(snapshot.score)}
            </span>
            <span className="text-xs text-muted-foreground">
              {snapshot.source === "live"
                ? "Live calculation"
                : "Saved snapshot"}{" "}
              ·{" "}
              {snapshot.computed_at
                ? new Date(snapshot.computed_at).toLocaleString()
                : "—"}
            </span>
          </div>
          <MetricsBreakdown metrics={snapshot.metrics} />
        </>
      ) : null}
    </section>
  );
}

export default function KpiPage() {
  const { user, hasRole } = useAuth();
  const isHod = hasRole("hod", "admin");
  const showOrg = hasRole("executive", "hr", "admin");

  const userKpiQuery = useQuery({
    queryKey: ["kpi-user", user?.id],
    enabled: !!user?.id,
    queryFn: async () => {
      const res = await apiFetch<KpiResponse>(`/api/v1/kpi/users/${user!.id}`);
      return unwrapOne(res);
    },
  });

  const deptKpiQuery = useQuery({
    queryKey: ["kpi-department", user?.department_id],
    enabled: isHod && user?.department_id != null,
    queryFn: async () => {
      const res = await apiFetch<KpiResponse>(
        `/api/v1/kpi/departments/${user!.department_id}`,
      );
      return unwrapOne(res);
    },
  });

  const orgKpiQuery = useQuery({
    queryKey: ["kpi-organization"],
    enabled: showOrg,
    queryFn: async () => {
      const res = await apiFetch<KpiResponse>("/api/v1/kpi/organization");
      return unwrapOne(res);
    },
  });

  return (
    <div className="space-y-6">
      <PageHeader
        title="KPI"
        description="View scorecard and appraisal results for the latest reporting period."
      />

      <div className="grid gap-4 lg:grid-cols-2">
        <KpiCard
          title="My KPI"
          snapshot={userKpiQuery.data}
          loading={userKpiQuery.isLoading}
          error={userKpiQuery.isError}
          emptyHint="No personal KPI snapshot for the current period yet."
        />

        {isHod ? (
          <KpiCard
            title="Department KPI"
            snapshot={deptKpiQuery.data}
            loading={deptKpiQuery.isLoading}
            error={deptKpiQuery.isError}
            emptyHint="No department snapshot yet for your team."
          />
        ) : null}

        {showOrg ? (
          <KpiCard
            title="Organization KPI"
            snapshot={orgKpiQuery.data}
            loading={orgKpiQuery.isLoading}
            error={orgKpiQuery.isError}
            emptyHint="Organization-wide KPI has not been computed for this period."
          />
        ) : null}
      </div>

      {!showOrg && !isHod ? (
        <p className="text-sm text-muted-foreground">
          Your score is private to you and authorised reviewers.
        </p>
      ) : null}
    </div>
  );
}
