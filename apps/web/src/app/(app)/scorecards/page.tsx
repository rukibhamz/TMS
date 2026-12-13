"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useEffect, useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import { unwrapList, unwrapOne, weekEndingFriday } from "@/lib/performance-utils";
import type {
  ScorecardDefinition,
  ScorecardEntry,
  ScorecardMeasure,
} from "@/types/performance";

type ListResponse<T> = { data: T[] };

function measureFieldKey(measure: ScorecardMeasure): string {
  return measure.metric_key ?? String(measure.id);
}

export default function ScorecardsPage() {
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const [weekEnding, setWeekEnding] = useState(() => weekEndingFriday());
  const [seriousFailure, setSeriousFailure] = useState(false);
  const [valueDraft, setValueDraft] = useState<Record<string, string>>({});

  const definitionsQuery = useQuery({
    queryKey: ["scorecard-definitions"],
    queryFn: async () => {
      const res = await apiFetch<ListResponse<ScorecardDefinition> | ScorecardDefinition[]>(
        "/api/v1/scorecard-definitions",
      );
      return unwrapList(res);
    },
  });

  const definition = useMemo(() => {
    const defs = definitionsQuery.data ?? [];
    if (!user) return defs[0] ?? null;
    const role = user.roles?.[0];
    const forRole = role ? defs.find((d) => d.role === role && d.active !== false) : null;
    return forRole ?? defs.find((d) => d.active !== false) ?? defs[0] ?? null;
  }, [definitionsQuery.data, user]);

  const measures = useMemo(
    () =>
      [...(definition?.measures ?? [])].sort(
        (a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0),
      ),
    [definition?.measures],
  );

  const entriesQuery = useQuery({
    queryKey: ["scorecard-entries", definition?.id, weekEnding],
    enabled: !!definition?.id,
    queryFn: async () => {
      const params = new URLSearchParams({
        definition_id: String(definition!.id),
        week_ending: weekEnding,
      });
      const res = await apiFetch<ListResponse<ScorecardEntry> | ScorecardEntry[]>(
        `/api/v1/scorecard-entries?${params.toString()}`,
      );
      return unwrapList(res);
    },
  });

  const recentQuery = useQuery({
    queryKey: ["scorecard-entries-recent"],
    queryFn: async () => {
      const res = await apiFetch<ListResponse<ScorecardEntry> | ScorecardEntry[]>(
        "/api/v1/scorecard-entries",
      );
      return unwrapList(res).slice(0, 12);
    },
  });

  const currentEntry = entriesQuery.data?.[0] ?? null;

  const saveEntry = useMutation({
    mutationFn: async (payload: Record<string, unknown>) => {
      if (currentEntry?.id) {
        return unwrapOne(
          await apiFetch<{ data: ScorecardEntry } | ScorecardEntry>(
            `/api/v1/scorecard-entries/${currentEntry.id}`,
            {
              method: "PATCH",
              body: JSON.stringify(payload),
            },
          ),
        );
      }
      return unwrapOne(
        await apiFetch<{ data: ScorecardEntry } | ScorecardEntry>(
          "/api/v1/scorecard-entries",
          {
            method: "POST",
            body: JSON.stringify(payload),
          },
        ),
      );
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["scorecard-entries"] });
      queryClient.invalidateQueries({ queryKey: ["scorecard-entries-recent"] });
    },
  });

  useEffect(() => {
    const entry = currentEntry;
    if (!entry?.values) {
      setValueDraft({});
      setSeriousFailure(!!entry?.serious_failure);
      return;
    }
    const next: Record<string, string> = {};
    for (const [key, val] of Object.entries(entry.values)) {
      next[key] = val === null || val === undefined ? "" : String(val);
    }
    setValueDraft(next);
    setSeriousFailure(!!entry.serious_failure);
  }, [currentEntry, weekEnding]);

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    if (!user || !definition) return;

    const values: Record<string, unknown> = {};
    for (const m of measures) {
      const key = measureFieldKey(m);
      const raw = valueDraft[key];
      if (raw === undefined || raw === "") continue;
      const num = Number(raw);
      values[key] = Number.isNaN(num) ? raw : num;
    }

    saveEntry.mutate({
      user_id: user.id,
      definition_id: definition.id,
      week_ending: weekEnding,
      values,
      serious_failure: seriousFailure,
    });
  }

  const recent = recentQuery.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Scorecards"
        description="Weekly performance entry for your role. Auto measures may pre-fill when the API provides them."
      />

      {definitionsQuery.isLoading ? (
        <p className="text-sm text-muted-foreground">Loading definitions…</p>
      ) : null}
      {definitionsQuery.isError ? (
        <div className="surface-card p-4 text-sm text-muted-foreground">
          Scorecard definitions are not available yet. You can still save entries once the API is
          live.
        </div>
      ) : null}

      {definition ? (
        <form onSubmit={onSubmit} className="surface-card space-y-4 p-4">
          <div className="flex flex-wrap items-end justify-between gap-3">
            <div>
              <p className="section-label">Current definition</p>
              <p className="text-lg font-semibold">{definition.name}</p>
              <p className="text-sm text-muted-foreground">
                {definition.role} · {definition.scoring_style}
              </p>
            </div>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Week ending</span>
              <input
                type="date"
                className="field-input"
                value={weekEnding}
                onChange={(e) => setWeekEnding(e.target.value)}
                required
              />
            </label>
          </div>

          {measures.length === 0 ? (
            <p className="text-sm text-muted-foreground">
              No measures on this definition. Enter JSON values via API or ask HR to configure
              measures.
            </p>
          ) : (
            <div className="grid gap-3 md:grid-cols-2">
              {measures.map((measure) => {
                const key = measureFieldKey(measure);
                const isAuto = measure.source_type === "auto";
                return (
                  <label key={measure.id} className="space-y-1 text-sm">
                    <span className="text-muted-foreground">
                      {measure.name}
                      {measure.weight != null ? ` (w ${measure.weight})` : ""}
                      {measure.target != null ? ` · target ${measure.target}` : ""}
                    </span>
                    <input
                      className="field-input"
                      type="text"
                      inputMode="decimal"
                      disabled={isAuto}
                      placeholder={isAuto ? "Auto from system" : "Enter value"}
                      value={valueDraft[key] ?? ""}
                      onChange={(e) =>
                        setValueDraft((v) => ({ ...v, [key]: e.target.value }))
                      }
                    />
                    <span className="text-xs text-muted-foreground">{measure.source_type}</span>
                  </label>
                );
              })}
            </div>
          )}

          <label className="flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              className="h-4 w-4 rounded border-border"
              checked={seriousFailure}
              onChange={(e) => setSeriousFailure(e.target.checked)}
            />
            <span>Serious failure this week</span>
          </label>

          {currentEntry ? (
            <div className="flex flex-wrap items-center gap-2 text-sm">
              <span className="text-muted-foreground">Saved score:</span>
              <span className="font-semibold">{currentEntry.score}</span>
              {currentEntry.rag ? (
                <Badge variant="accent">{currentEntry.rag}</Badge>
              ) : null}
            </div>
          ) : null}

          <Button type="submit" disabled={saveEntry.isPending || !user}>
            {currentEntry ? "Update entry" : "Save entry"}
          </Button>
          {saveEntry.isError ? (
            <p className="text-sm text-destructive">
              Could not save entry. Confirm the scorecard API is enabled.
            </p>
          ) : null}
        </form>
      ) : !definitionsQuery.isLoading && !definitionsQuery.isError ? (
        <div className="surface-card p-6 text-sm text-muted-foreground">
          No scorecard definition found for your role. Contact HR or admin.
        </div>
      ) : null}

      <section className="space-y-3">
        <h2 className="text-sm font-semibold">Recent entries</h2>
        {recentQuery.isLoading ? (
          <p className="text-sm text-muted-foreground">Loading…</p>
        ) : null}
        {recentQuery.isError ? (
          <p className="text-sm text-muted-foreground">Recent entries unavailable.</p>
        ) : null}
        <ul className="divide-y divide-border surface-card overflow-hidden">
          {recent.map((entry) => (
            <li
              key={entry.id}
              className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm"
            >
              <div>
                <span className="font-medium">Week {entry.week_ending}</span>
                {entry.user?.name ? (
                  <span className="text-muted-foreground"> · {entry.user.name}</span>
                ) : null}
              </div>
              <div className="flex items-center gap-2">
                <span>{entry.score}</span>
                {entry.rag ? <Badge variant="secondary">{entry.rag}</Badge> : null}
              </div>
            </li>
          ))}
          {recent.length === 0 && !recentQuery.isLoading ? (
            <li className="px-4 py-6 text-sm text-muted-foreground">No entries yet.</li>
          ) : null}
        </ul>
      </section>
    </div>
  );
}