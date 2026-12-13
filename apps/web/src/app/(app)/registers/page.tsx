"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useState } from "react";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type {
  Commitment,
  Programme,
  Review,
  ReviewType,
  Risk,
  RiskRating,
} from "@/types/programmes";

type ListResponse<T> = { data: T[] };

type Tab = "risks" | "commitments" | "reviews";

const RATINGS: RiskRating[] = ["red", "amber", "green"];
const REVIEW_TYPES: ReviewType[] = [90, 180, 365];

export default function RegistersPage() {
  const queryClient = useQueryClient();
  const [tab, setTab] = useState<Tab>("risks");

  const programmesQuery = useQuery({
    queryKey: ["programmes"],
    queryFn: () => apiFetch<ListResponse<Programme>>("/api/v1/programmes"),
  });

  const risksQuery = useQuery({
    queryKey: ["risks"],
    queryFn: () => apiFetch<ListResponse<Risk>>("/api/v1/risks"),
  });

  const commitmentsQuery = useQuery({
    queryKey: ["commitments"],
    queryFn: () =>
      apiFetch<ListResponse<Commitment>>("/api/v1/commitments"),
  });

  const reviewsQuery = useQuery({
    queryKey: ["reviews"],
    queryFn: () => apiFetch<ListResponse<Review>>("/api/v1/reviews"),
  });

  const [riskForm, setRiskForm] = useState({
    programme_id: "",
    title: "",
    area_key: "",
    rating: "amber" as RiskRating,
  });

  const [commitmentForm, setCommitmentForm] = useState({
    programme_id: "",
    counterparty: "",
    next_action: "",
    deadline: "",
  });

  const [reviewForm, setReviewForm] = useState({
    programme_id: "",
    review_type: "90" as `${ReviewType}`,
    due_date: "",
  });

  const createRisk = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/risks", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setRiskForm((f) => ({ ...f, title: "", area_key: "" }));
      queryClient.invalidateQueries({ queryKey: ["risks"] });
    },
  });

  const createCommitment = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/commitments", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setCommitmentForm((f) => ({
        ...f,
        counterparty: "",
        next_action: "",
        deadline: "",
      }));
      queryClient.invalidateQueries({ queryKey: ["commitments"] });
    },
  });

  const createReview = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/reviews", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setReviewForm((f) => ({ ...f, due_date: "" }));
      queryClient.invalidateQueries({ queryKey: ["reviews"] });
    },
  });

  const programmes = programmesQuery.data?.data ?? [];
  const risks = risksQuery.data?.data ?? [];
  const commitments = commitmentsQuery.data?.data ?? [];
  const reviews = reviewsQuery.data?.data ?? [];

  const programmeName = (id: number) =>
    programmes.find((p) => p.id === id)?.name ?? `#${id}`;

  function onRiskSubmit(event: FormEvent) {
    event.preventDefault();
    if (!riskForm.programme_id || !riskForm.title.trim()) return;
    createRisk.mutate({
      programme_id: Number(riskForm.programme_id),
      title: riskForm.title.trim(),
      area_key: riskForm.area_key || null,
      rating: riskForm.rating,
    });
  }

  function onCommitmentSubmit(event: FormEvent) {
    event.preventDefault();
    if (!commitmentForm.programme_id) return;
    createCommitment.mutate({
      programme_id: Number(commitmentForm.programme_id),
      counterparty: commitmentForm.counterparty || null,
      next_action: commitmentForm.next_action || null,
      deadline: commitmentForm.deadline || null,
    });
  }

  function onReviewSubmit(event: FormEvent) {
    event.preventDefault();
    if (!reviewForm.programme_id || !reviewForm.due_date) return;
    createReview.mutate({
      programme_id: Number(reviewForm.programme_id),
      review_type: Number(reviewForm.review_type),
      due_date: reviewForm.due_date,
    });
  }

  const tabs: { id: Tab; label: string; badge?: number }[] = [
    {
      id: "risks",
      label: "Risks",
      badge: risks.filter((r) => r.incomplete).length || undefined,
    },
    { id: "commitments", label: "Commitments" },
    { id: "reviews", label: "Reviews" },
  ];

  return (
    <div className="space-y-6">
      <div>
        <h1 className="text-2xl font-semibold tracking-tight">Registers</h1>
        <p className="text-sm text-muted-foreground">
          Programme risks, commitments and reviews in one place.
        </p>
      </div>

      <div className="flex flex-wrap gap-2 border-b border-border pb-2">
        {tabs.map((t) => (
          <button
            key={t.id}
            type="button"
            onClick={() => setTab(t.id)}
            className={`rounded-md px-3 py-1.5 text-sm ${
              tab === t.id
                ? "bg-primary text-primary-foreground"
                : "text-muted-foreground hover:bg-muted"
            }`}
          >
            {t.label}
            {t.badge !== undefined && t.badge > 0 && (
              <span className="ml-2 rounded-full bg-red-100 px-1.5 text-xs text-red-800">
                {t.badge}
              </span>
            )}
          </button>
        ))}
      </div>

      {tab === "risks" && (
        <>
          <form
            onSubmit={onRiskSubmit}
            className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-3"
          >
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Programme</span>
              <select
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={riskForm.programme_id}
                onChange={(e) =>
                  setRiskForm((f) => ({ ...f, programme_id: e.target.value }))
                }
                required
              >
                <option value="">Select…</option>
                {programmes.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.name}
                  </option>
                ))}
              </select>
            </label>
            <label className="space-y-1 text-sm md:col-span-2">
              <span className="text-muted-foreground">Title</span>
              <input
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={riskForm.title}
                onChange={(e) =>
                  setRiskForm((f) => ({ ...f, title: e.target.value }))
                }
                required
              />
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Area</span>
              <input
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={riskForm.area_key}
                onChange={(e) =>
                  setRiskForm((f) => ({ ...f, area_key: e.target.value }))
                }
              />
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Rating</span>
              <select
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={riskForm.rating}
                onChange={(e) =>
                  setRiskForm((f) => ({
                    ...f,
                    rating: e.target.value as RiskRating,
                  }))
                }
              >
                {RATINGS.map((r) => (
                  <option key={r} value={r}>
                    {r}
                  </option>
                ))}
              </select>
            </label>
            <div className="flex items-end">
              <Button type="submit" disabled={createRisk.isPending}>
                Add risk
              </Button>
            </div>
          </form>

          <div className="overflow-x-auto rounded-lg border border-border">
            <table className="min-w-full text-left text-sm">
              <thead className="bg-muted/60 text-muted-foreground">
                <tr>
                  <th className="px-3 py-2 font-medium">Programme</th>
                  <th className="px-3 py-2 font-medium">Title</th>
                  <th className="px-3 py-2 font-medium">Rating</th>
                  <th className="px-3 py-2 font-medium">Status</th>
                </tr>
              </thead>
              <tbody>
                {risks.map((risk) => (
                  <tr key={risk.id} className="border-t border-border">
                    <td className="px-3 py-2">
                      {programmeName(risk.programme_id)}
                    </td>
                    <td className="px-3 py-2">
                      {risk.title}
                      {risk.incomplete && (
                        <span className="ml-2 rounded-md bg-amber-50 px-1.5 text-xs text-amber-800">
                          incomplete
                        </span>
                      )}
                    </td>
                    <td className="px-3 py-2">{risk.rating}</td>
                    <td className="px-3 py-2">{risk.status}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === "commitments" && (
        <>
          <form
            onSubmit={onCommitmentSubmit}
            className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-3"
          >
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Programme</span>
              <select
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={commitmentForm.programme_id}
                onChange={(e) =>
                  setCommitmentForm((f) => ({
                    ...f,
                    programme_id: e.target.value,
                  }))
                }
                required
              >
                <option value="">Select…</option>
                {programmes.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.name}
                  </option>
                ))}
              </select>
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Counterparty</span>
              <input
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={commitmentForm.counterparty}
                onChange={(e) =>
                  setCommitmentForm((f) => ({
                    ...f,
                    counterparty: e.target.value,
                  }))
                }
              />
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Deadline</span>
              <input
                type="date"
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={commitmentForm.deadline}
                onChange={(e) =>
                  setCommitmentForm((f) => ({ ...f, deadline: e.target.value }))
                }
              />
            </label>
            <label className="space-y-1 text-sm md:col-span-3">
              <span className="text-muted-foreground">Next action</span>
              <input
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={commitmentForm.next_action}
                onChange={(e) =>
                  setCommitmentForm((f) => ({
                    ...f,
                    next_action: e.target.value,
                  }))
                }
              />
            </label>
            <Button type="submit" disabled={createCommitment.isPending}>
              Add commitment
            </Button>
          </form>

          <div className="overflow-x-auto rounded-lg border border-border">
            <table className="min-w-full text-left text-sm">
              <thead className="bg-muted/60 text-muted-foreground">
                <tr>
                  <th className="px-3 py-2 font-medium">Programme</th>
                  <th className="px-3 py-2 font-medium">Counterparty</th>
                  <th className="px-3 py-2 font-medium">Next action</th>
                  <th className="px-3 py-2 font-medium">Status</th>
                </tr>
              </thead>
              <tbody>
                {commitments.map((c) => (
                  <tr key={c.id} className="border-t border-border">
                    <td className="px-3 py-2">
                      {programmeName(c.programme_id)}
                    </td>
                    <td className="px-3 py-2">{c.counterparty ?? "—"}</td>
                    <td className="px-3 py-2">{c.next_action ?? "—"}</td>
                    <td className="px-3 py-2">{c.status}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}

      {tab === "reviews" && (
        <>
          <form
            onSubmit={onReviewSubmit}
            className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-3"
          >
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Programme</span>
              <select
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={reviewForm.programme_id}
                onChange={(e) =>
                  setReviewForm((f) => ({
                    ...f,
                    programme_id: e.target.value,
                  }))
                }
                required
              >
                <option value="">Select…</option>
                {programmes.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.name}
                  </option>
                ))}
              </select>
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Review type (days)</span>
              <select
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={reviewForm.review_type}
                onChange={(e) =>
                  setReviewForm((f) => ({
                    ...f,
                    review_type: e.target.value as `${ReviewType}`,
                  }))
                }
              >
                {REVIEW_TYPES.map((t) => (
                  <option key={t} value={t}>
                    {t}
                  </option>
                ))}
              </select>
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Due date</span>
              <input
                type="date"
                className="block h-10 w-full rounded-md border border-border bg-background px-3"
                value={reviewForm.due_date}
                onChange={(e) =>
                  setReviewForm((f) => ({ ...f, due_date: e.target.value }))
                }
                required
              />
            </label>
            <Button type="submit" disabled={createReview.isPending}>
              Schedule review
            </Button>
          </form>

          <div className="overflow-x-auto rounded-lg border border-border">
            <table className="min-w-full text-left text-sm">
              <thead className="bg-muted/60 text-muted-foreground">
                <tr>
                  <th className="px-3 py-2 font-medium">Programme</th>
                  <th className="px-3 py-2 font-medium">Type</th>
                  <th className="px-3 py-2 font-medium">Due</th>
                  <th className="px-3 py-2 font-medium">Status</th>
                </tr>
              </thead>
              <tbody>
                {reviews.map((r) => (
                  <tr key={r.id} className="border-t border-border">
                    <td className="px-3 py-2">
                      {programmeName(r.programme_id)}
                    </td>
                    <td className="px-3 py-2">{r.review_type}</td>
                    <td className="px-3 py-2">{r.due_date}</td>
                    <td className="px-3 py-2">{r.status}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </>
      )}
    </div>
  );
}