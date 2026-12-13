"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useEffect, useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import { unwrapList } from "@/lib/performance-utils";
import type {
  Appraisal,
  AppraisalCriterion,
  AppraisalCycle,
} from "@/types/performance";

type ListResponse<T> = { data: T[] };

function requiresComment(score: number): boolean {
  return score === 1 || score === 2 || score === 5;
}

export default function AppraisalsPage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const isHod = hasRole("hod", "admin");
  const isHr = hasRole("hr", "admin");
  const canFinalize = hasRole("hr", "admin");

  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [scoreDraft, setScoreDraft] = useState<
    Record<number, { score: string; comment: string }>
  >({});
  const [summary, setSummary] = useState("");
  const [disputeReason, setDisputeReason] = useState("");

  const cyclesQuery = useQuery({
    queryKey: ["appraisal-cycles"],
    enabled: isHr,
    queryFn: async () => {
      const res = await apiFetch<ListResponse<AppraisalCycle> | AppraisalCycle[]>(
        "/api/v1/appraisal-cycles",
      );
      return unwrapList(res);
    },
  });

  const appraisalsQuery = useQuery({
    queryKey: ["appraisals"],
    queryFn: async () => {
      const res = await apiFetch<ListResponse<Appraisal> | Appraisal[]>(
        "/api/v1/appraisals",
      );
      return unwrapList(res);
    },
  });

  const appraisals = useMemo(
    () => appraisalsQuery.data ?? [],
    [appraisalsQuery.data],
  );
  const selected = useMemo(
    () => appraisals.find((a) => a.id === selectedId) ?? null,
    [appraisals, selectedId],
  );

  const criteria = useMemo((): AppraisalCriterion[] => {
    if (selected?.cycle?.criteria?.length) return selected.cycle.criteria;
    if (selected?.scores?.length) {
      return selected.scores
        .map((s) => s.criterion)
        .filter((c): c is AppraisalCriterion => !!c);
    }
    return [];
  }, [selected]);

  useEffect(() => {
    if (!selected) {
      setScoreDraft({});
      setSummary("");
      setDisputeReason("");
      return;
    }
    const next: Record<number, { score: string; comment: string }> = {};
    for (const c of criteria) {
      const existing = selected.scores?.find((s) => s.criterion_id === c.id);
      next[c.id] = {
        score: existing?.score != null ? String(existing.score) : "",
        comment: existing?.comment ?? "",
      };
    }
    setScoreDraft(next);
    setSummary(selected.summary ?? "");
    setDisputeReason("");
  }, [selected, criteria]);

  const invalidate = () => {
    queryClient.invalidateQueries({ queryKey: ["appraisals"] });
  };

  const saveScores = useMutation({
    mutationFn: async () => {
      if (!selected) return;
      const scores = criteria.map((c) => ({
        criterion_id: c.id,
        score: Number(scoreDraft[c.id]?.score ?? 0),
        comment: scoreDraft[c.id]?.comment?.trim() || null,
      }));
      return apiFetch(`/api/v1/appraisals/${selected.id}`, {
        method: "PATCH",
        body: JSON.stringify({ scores, summary: summary.trim() || null }),
      });
    },
    onSuccess: invalidate,
  });

  const submitAppraisal = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/appraisals/${id}/submit`, { method: "POST" }),
    onSuccess: invalidate,
  });

  const acknowledgeAppraisal = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/appraisals/${id}/acknowledge`, { method: "POST" }),
    onSuccess: invalidate,
  });

  const disputeAppraisal = useMutation({
    mutationFn: ({ id, dispute_reason }: { id: number; dispute_reason: string }) =>
      apiFetch(`/api/v1/appraisals/${id}/dispute`, {
        method: "POST",
        body: JSON.stringify({ dispute_reason }),
      }),
    onSuccess: invalidate,
  });

  const finalizeAppraisal = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/appraisals/${id}/finalize`, { method: "POST" }),
    onSuccess: invalidate,
  });

  function onSaveScores(event: FormEvent) {
    event.preventDefault();
    if (!selected || !isHod) return;
    for (const c of criteria) {
      const row = scoreDraft[c.id];
      const score = Number(row?.score);
      if (Number.isNaN(score) || score < 1 || score > 5) return;
      if (requiresComment(score) && !row?.comment?.trim()) return;
    }
    saveScores.mutate();
  }

  const isAppraiser =
    !!user && !!selected && selected.appraiser_id === user.id && isHod;
  const isSubject =
    !!user && !!selected && selected.user_id === user.id;

  return (
    <div className="space-y-6">
      <PageHeader
        title="Appraisals"
        description="HODs score and submit; staff acknowledge or dispute; HR finalizes cycles."
      />

      {isHr && cyclesQuery.data && cyclesQuery.data.length > 0 ? (
        <div className="surface-card p-4 text-sm text-muted-foreground">
          <p className="section-label mb-2">Active cycles (HR)</p>
          <ul className="flex flex-wrap gap-2">
            {cyclesQuery.data.map((cycle) => (
              <li key={cycle.id}>
                <Badge variant="outline">
                  {cycle.name} · {cycle.status}
                </Badge>
              </li>
            ))}
          </ul>
        </div>
      ) : null}

      {appraisalsQuery.isLoading ? (
        <p className="text-sm text-muted-foreground">Loading appraisals…</p>
      ) : null}
      {appraisalsQuery.isError ? (
        <div className="surface-card p-4 text-sm text-muted-foreground">
          Appraisals API not reachable yet. The list will appear when Phase 4 endpoints ship.
        </div>
      ) : null}

      <div className="grid gap-4 lg:grid-cols-[1.2fr_1fr]">
        <ul className="divide-y divide-border surface-card overflow-hidden">
          {appraisals.map((item) => (
            <li key={item.id}>
              <button
                type="button"
                className={`flex w-full cursor-pointer flex-col gap-1 px-4 py-3 text-left text-sm transition-colors hover:bg-muted/40 ${
                  selectedId === item.id ? "bg-muted/50" : ""
                }`}
                onClick={() => setSelectedId(item.id)}
              >
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-medium">
                    {item.user?.name ?? `User #${item.user_id}`}
                  </span>
                  <Badge variant="secondary">{item.status}</Badge>
                </div>
                <span className="text-xs text-muted-foreground">
                  Cycle {item.cycle_id}
                  {item.total_score != null ? ` · score ${item.total_score}` : ""}
                </span>
              </button>
            </li>
          ))}
          {appraisals.length === 0 && !appraisalsQuery.isLoading ? (
            <li className="px-4 py-8 text-sm text-muted-foreground">
              No appraisals assigned yet.
            </li>
          ) : null}
        </ul>

        <div className="surface-card space-y-4 p-4">
          {!selected ? (
            <p className="text-sm text-muted-foreground">
              Select an appraisal to review scores and workflow actions.
            </p>
          ) : (
            <>
              <div>
                <h2 className="text-lg font-semibold">
                  {selected.user?.name ?? `User #${selected.user_id}`}
                </h2>
                <p className="text-sm text-muted-foreground">
                  Status {selected.status}
                  {selected.total_score != null ? ` · ${selected.total_score}` : ""}
                </p>
              </div>

              {isAppraiser && criteria.length > 0 ? (
                <form onSubmit={onSaveScores} className="space-y-3 border-t border-border pt-3">
                  <p className="text-sm font-medium">HOD scoring</p>
                  {criteria.map((c) => (
                    <div key={c.id} className="space-y-1 rounded-md border border-border p-3">
                      <p className="text-sm font-medium">
                        {c.name}
                        <span className="text-muted-foreground"> (w {c.weight})</span>
                      </p>
                      {c.description ? (
                        <p className="text-xs text-muted-foreground">{c.description}</p>
                      ) : null}
                      <label className="block text-xs text-muted-foreground">
                        Score (1–5)
                        <input
                          className="field-input mt-1"
                          type="number"
                          min={1}
                          max={5}
                          step={0.1}
                          value={scoreDraft[c.id]?.score ?? ""}
                          onChange={(e) =>
                            setScoreDraft((d) => ({
                              ...d,
                              [c.id]: { ...d[c.id], score: e.target.value, comment: d[c.id]?.comment ?? "" },
                            }))
                          }
                        />
                      </label>
                      <label className="block text-xs text-muted-foreground">
                        Comment
                        <textarea
                          className="field-input mt-1 min-h-16 py-2"
                          value={scoreDraft[c.id]?.comment ?? ""}
                          onChange={(e) =>
                            setScoreDraft((d) => ({
                              ...d,
                              [c.id]: { ...d[c.id], comment: e.target.value, score: d[c.id]?.score ?? "" },
                            }))
                          }
                        />
                      </label>
                    </div>
                  ))}
                  <label className="block text-sm">
                    <span className="text-muted-foreground">Summary</span>
                    <textarea
                      className="field-input mt-1 min-h-20 py-2"
                      value={summary}
                      onChange={(e) => setSummary(e.target.value)}
                    />
                  </label>
                  <div className="flex flex-wrap gap-2">
                    <Button type="submit" size="sm" disabled={saveScores.isPending}>
                      Save draft
                    </Button>
                    <Button
                      type="button"
                      size="sm"
                      variant="secondary"
                      disabled={submitAppraisal.isPending}
                      onClick={() => submitAppraisal.mutate(selected.id)}
                    >
                      Submit to staff
                    </Button>
                  </div>
                </form>
              ) : null}

              {isSubject ? (
                <div className="space-y-3 border-t border-border pt-3">
                  <p className="text-sm font-medium">Staff response</p>
                  {selected.scores?.map((s) => (
                    <div key={s.criterion_id} className="text-sm">
                      <span className="font-medium">
                        {s.criterion?.name ?? `Criterion ${s.criterion_id}`}
                      </span>
                      : {s.score}
                      {s.comment ? (
                        <p className="text-muted-foreground">{s.comment}</p>
                      ) : null}
                    </div>
                  ))}
                  {selected.summary ? (
                    <p className="text-sm text-muted-foreground">{selected.summary}</p>
                  ) : null}
                  <div className="flex flex-wrap gap-2">
                    <Button
                      size="sm"
                      disabled={acknowledgeAppraisal.isPending}
                      onClick={() => acknowledgeAppraisal.mutate(selected.id)}
                    >
                      Acknowledge
                    </Button>
                  </div>
                  <div className="space-y-2">
                    <textarea
                      className="field-input min-h-20 py-2 text-sm"
                      placeholder="Dispute reason (required to dispute)"
                      value={disputeReason}
                      onChange={(e) => setDisputeReason(e.target.value)}
                    />
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={
                        !disputeReason.trim() || disputeAppraisal.isPending
                      }
                      onClick={() =>
                        disputeAppraisal.mutate({
                          id: selected.id,
                          dispute_reason: disputeReason.trim(),
                        })
                      }
                    >
                      Dispute
                    </Button>
                  </div>
                </div>
              ) : null}

              {canFinalize ? (
                <div className="border-t border-border pt-3">
                  <Button
                    size="sm"
                    disabled={finalizeAppraisal.isPending}
                    onClick={() => finalizeAppraisal.mutate(selected.id)}
                  >
                    Finalize (HR)
                  </Button>
                </div>
              ) : null}
            </>
          )}
        </div>
      </div>
    </div>
  );
}