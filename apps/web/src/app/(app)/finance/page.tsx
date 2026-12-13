"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useMemo, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { apiFetch, ensureCsrfCookie } from "@/lib/api";
import type { Paginated } from "@/types/api";

type FinanceStep = {
  id: number;
  step_key: string;
  status: string;
  comment?: string | null;
};

type FinanceEvidence = {
  id: number;
  file_name: string;
  mime_type: string | null;
  status: string;
};

type FinanceRequestItem = {
  id: number;
  title: string;
  description: string | null;
  amount: string;
  currency: string;
  category: string | null;
  status: string;
  department_id: number;
  requester_id: number;
  requester?: { id: number; name: string } | null;
  evidence?: FinanceEvidence[];
  workflow_instance?: {
    id: number;
    status: string;
    steps?: FinanceStep[];
  } | null;
};

export default function FinancePage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const canCreate = hasRole("staff", "hod", "admin");
  const canAct = hasRole("hod", "finance", "admin");
  const [statusFilter, setStatusFilter] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [attachTargetId, setAttachTargetId] = useState<number | null>(null);
  const [attachFile, setAttachFile] = useState<File | null>(null);
  const [form, setForm] = useState({
    title: "",
    description: "",
    amount: "",
    category: "supplies",
  });

  const listQuery = useQuery({
    queryKey: ["finance-requests", statusFilter],
    enabled: Boolean(user),
    queryFn: () => {
      const params = new URLSearchParams();
      if (statusFilter) params.set("status", statusFilter);
      const qs = params.toString();
      return apiFetch<Paginated<FinanceRequestItem>>(
        `/api/v1/finance-requests${qs ? `?${qs}` : ""}`,
      );
    },
  });

  const createRequest = useMutation({
    mutationFn: async (submit: boolean) => {
      await ensureCsrfCookie();
      return apiFetch("/api/v1/finance-requests", {
        method: "POST",
        body: JSON.stringify({
          title: form.title.trim(),
          description: form.description.trim() || null,
          amount: form.amount,
          category: form.category,
          currency: "NGN",
          submit,
        }),
      });
    },
    onSuccess: () => {
      setForm({ title: "", description: "", amount: "", category: "supplies" });
      setError(null);
      void queryClient.invalidateQueries({ queryKey: ["finance-requests"] });
    },
    onError: () => setError("Could not create finance request."),
  });

  const act = useMutation({
    mutationFn: async ({
      id,
      action,
    }: {
      id: number;
      action: "approve" | "reject";
    }) => {
      await ensureCsrfCookie();
      return apiFetch(`/api/v1/finance-requests/${id}/act`, {
        method: "POST",
        body: JSON.stringify({ action }),
      });
    },
    onSuccess: () => {
      setError(null);
      void queryClient.invalidateQueries({ queryKey: ["finance-requests"] });
    },
    onError: () => setError("Could not act on this request."),
  });

  const uploadAttachment = useMutation({
    mutationFn: async ({ id, file }: { id: number; file: File }) => {
      await ensureCsrfCookie();
      const body = new FormData();
      body.append("attachable_type", "finance_request");
      body.append("attachable_id", String(id));
      body.append("file", file);
      return apiFetch("/api/v1/evidence", {
        method: "POST",
        body,
      });
    },
    onSuccess: () => {
      setAttachFile(null);
      setAttachTargetId(null);
      setError(null);
      void queryClient.invalidateQueries({ queryKey: ["finance-requests"] });
    },
    onError: () => setError("Could not upload attachment."),
  });

  const items = listQuery.data?.data ?? [];

  const pendingForMe = useMemo(() => {
    if (!canAct) return [];
    return items.filter((item) => {
      if (item.status !== "pending") return false;
      const step = item.workflow_instance?.steps?.find(
        (s) => s.status === "pending",
      );
      if (!step) return false;
      if (hasRole("admin")) return true;
      if (step.step_key === "hod") return hasRole("hod");
      if (step.step_key === "finance") return hasRole("finance");
      return false;
    });
  }, [items, canAct, hasRole]);

  function onSubmit(event: FormEvent, submit: boolean) {
    event.preventDefault();
    if (!form.title.trim() || !form.amount) return;
    createRequest.mutate(submit);
  }

  function canAttach(item: FinanceRequestItem): boolean {
    if (item.status !== "draft" && item.status !== "pending") return false;
    if (hasRole("admin")) return true;
    return user?.id === item.requester_id;
  }

  return (
    <div className="space-y-4">
      <PageHeader
        title="Finance requests"
        description="Request spend with decimal amounts and attachments. HOD approves first; Finance approves when amount is ₦1,000 or more."
      />

      {error ? <p className="text-sm text-destructive">{error}</p> : null}

      {canCreate ? (
        <form
          className="surface-card grid gap-3 p-4 md:grid-cols-2"
          onSubmit={(e) => onSubmit(e, true)}
        >
          <label className="space-y-1 text-sm md:col-span-2">
            <span className="text-muted-foreground">Title</span>
            <input
              className="field-input"
              value={form.title}
              onChange={(e) => setForm((f) => ({ ...f, title: e.target.value }))}
              required
            />
          </label>
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Amount (NGN)</span>
            <input
              className="field-input"
              inputMode="decimal"
              value={form.amount}
              onChange={(e) =>
                setForm((f) => ({ ...f, amount: e.target.value }))
              }
              placeholder="1500.00"
              required
            />
          </label>
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Category</span>
            <select
              className="field-input"
              value={form.category}
              onChange={(e) =>
                setForm((f) => ({ ...f, category: e.target.value }))
              }
            >
              <option value="travel">Travel</option>
              <option value="supplies">Supplies</option>
              <option value="events">Events</option>
              <option value="other">Other</option>
            </select>
          </label>
          <label className="space-y-1 text-sm md:col-span-2">
            <span className="text-muted-foreground">Description</span>
            <textarea
              className="field-input min-h-20 py-2"
              value={form.description}
              onChange={(e) =>
                setForm((f) => ({ ...f, description: e.target.value }))
              }
            />
          </label>
          <div className="flex flex-wrap gap-2 md:col-span-2">
            <Button type="submit" disabled={createRequest.isPending}>
              Submit request
            </Button>
            <Button
              type="button"
              variant="outline"
              disabled={createRequest.isPending}
              onClick={(e) => onSubmit(e as unknown as FormEvent, false)}
            >
              Save draft
            </Button>
          </div>
        </form>
      ) : null}

      {pendingForMe.length > 0 ? (
        <div className="surface-card space-y-3 p-4">
          <h2 className="text-sm font-semibold">Needs your action</h2>
          <ul className="space-y-3">
            {pendingForMe.map((item) => {
              const step = item.workflow_instance?.steps?.find(
                (s) => s.status === "pending",
              );
              return (
                <li
                  key={item.id}
                  className="flex flex-col gap-2 border-b border-border pb-3 last:border-0 sm:flex-row sm:items-center sm:justify-between"
                >
                  <div>
                    <p className="font-medium">{item.title}</p>
                    <p className="text-xs text-muted-foreground">
                      {item.currency} {item.amount} · step {step?.step_key} ·{" "}
                      {item.requester?.name ?? "Requester"}
                      {item.evidence?.length
                        ? ` · ${item.evidence.length} file(s)`
                        : ""}
                    </p>
                  </div>
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      disabled={act.isPending}
                      onClick={() =>
                        act.mutate({ id: item.id, action: "approve" })
                      }
                    >
                      Approve
                    </Button>
                    <Button
                      size="sm"
                      variant="destructive"
                      disabled={act.isPending}
                      onClick={() =>
                        act.mutate({ id: item.id, action: "reject" })
                      }
                    >
                      Reject
                    </Button>
                  </div>
                </li>
              );
            })}
          </ul>
        </div>
      ) : null}

      <div className="flex flex-wrap items-end gap-3">
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Filter</span>
          <select
            className="field-input"
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
          >
            <option value="">All</option>
            <option value="draft">Draft</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
          </select>
        </label>
      </div>

      <ul className="divide-y divide-border surface-card overflow-hidden">
        {items.map((item) => (
          <li key={item.id} className="space-y-3 px-4 py-3">
            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p className="font-medium">{item.title}</p>
                <p className="text-xs text-muted-foreground">
                  {item.currency} {item.amount}
                  {item.category ? ` · ${item.category}` : ""}
                  {item.requester?.name ? ` · ${item.requester.name}` : ""}
                </p>
              </div>
              <Badge variant="secondary">{item.status}</Badge>
            </div>

            {(item.evidence?.length ?? 0) > 0 ? (
              <ul className="space-y-1 text-xs text-muted-foreground">
                {item.evidence!.map((file) => (
                  <li key={file.id}>
                    {file.file_name}{" "}
                    <span className="text-foreground/70">({file.status})</span>
                  </li>
                ))}
              </ul>
            ) : null}

            {canAttach(item) ? (
              <div className="flex flex-wrap items-center gap-2">
                {attachTargetId === item.id ? (
                  <>
                    <input
                      className="field-input max-w-xs text-sm"
                      type="file"
                      accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx"
                      onChange={(e) =>
                        setAttachFile(e.target.files?.[0] ?? null)
                      }
                    />
                    <Button
                      size="sm"
                      disabled={!attachFile || uploadAttachment.isPending}
                      onClick={() => {
                        if (!attachFile) return;
                        uploadAttachment.mutate({
                          id: item.id,
                          file: attachFile,
                        });
                      }}
                    >
                      Upload
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => {
                        setAttachTargetId(null);
                        setAttachFile(null);
                      }}
                    >
                      Cancel
                    </Button>
                  </>
                ) : (
                  <Button
                    size="sm"
                    variant="outline"
                    onClick={() => setAttachTargetId(item.id)}
                  >
                    Add attachment
                  </Button>
                )}
              </div>
            ) : null}
          </li>
        ))}
        {!listQuery.isLoading && items.length === 0 ? (
          <li className="px-4 py-8 text-center text-sm text-muted-foreground">
            No finance requests yet.
          </li>
        ) : null}
      </ul>
    </div>
  );
}
