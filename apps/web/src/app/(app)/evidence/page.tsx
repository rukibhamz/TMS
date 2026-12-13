"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useEffect, useMemo, useState } from "react";
import { useSearchParams } from "next/navigation";
import Link from "next/link";
import { useAuth } from "@/components/auth-provider";
import { EvidenceViewer } from "@/components/evidence/evidence-viewer";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { apiFetch, ensureCsrfCookie } from "@/lib/api";
import { evidencePreviewKind } from "@/lib/evidence-viewer";
import { evidenceStatusVariant, formatAttachableLabel } from "@/lib/performance-utils";
import type { Paginated } from "@/types/api";
import type { Evidence, EvidenceStatus } from "@/types/performance";

type DownloadUrlResponse = { url: string };

const STATUS_FILTERS: { value: string; label: string }[] = [
  { value: "", label: "All statuses" },
  { value: "pending", label: "Pending" },
  { value: "verified", label: "Verified" },
  { value: "returned", label: "Returned" },
];

export default function EvidencePage() {
  const { user, hasRole } = useAuth();
  const queryClient = useQueryClient();
  const searchParams = useSearchParams();
  const taskIdFromQuery = searchParams.get("task_id") ?? "";

  const isHod = hasRole("hod", "admin");

  const [statusFilter, setStatusFilter] = useState("");
  const [returningId, setReturningId] = useState<number | null>(null);
  const [returnReason, setReturnReason] = useState("");
  const [viewerEvidence, setViewerEvidence] = useState<Evidence | null>(null);
  const [upload, setUpload] = useState({
    attachable_type: "task" as const,
    attachable_id: taskIdFromQuery,
    note: "",
  });
  const [file, setFile] = useState<File | null>(null);

  useEffect(() => {
    if (taskIdFromQuery) {
      setUpload((u) => ({ ...u, attachable_id: taskIdFromQuery }));
    }
  }, [taskIdFromQuery]);

  const evidenceQuery = useQuery({
    queryKey: ["evidence", statusFilter, taskIdFromQuery],
    queryFn: () => {
      const params = new URLSearchParams();
      if (statusFilter) params.set("status", statusFilter);
      if (taskIdFromQuery) {
        params.set("attachable_type", "task");
        params.set("attachable_id", taskIdFromQuery);
      }
      const qs = params.toString();
      return apiFetch<Paginated<Evidence>>(
        `/api/v1/evidence${qs ? `?${qs}` : ""}`,
      );
    },
  });

  const items = useMemo(
    () => evidenceQuery.data?.data ?? [],
    [evidenceQuery.data?.data],
  );

  const uploadEvidence = useMutation({
    mutationFn: async () => {
      if (!file || !upload.attachable_id) {
        throw new Error("Missing file or attachable");
      }
      await ensureCsrfCookie();
      const body = new FormData();
      body.append("attachable_type", upload.attachable_type);
      body.append("attachable_id", upload.attachable_id);
      body.append("file", file);
      if (upload.note.trim()) {
        body.append("note", upload.note.trim());
      }
      return apiFetch<{ data: Evidence } | Evidence>("/api/v1/evidence", {
        method: "POST",
        body,
      });
    },
    onSuccess: () => {
      setFile(null);
      setUpload((u) => ({ ...u, note: "" }));
      queryClient.invalidateQueries({ queryKey: ["evidence"] });
    },
  });

  const verifyEvidence = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/evidence/${id}/verify`, { method: "POST" }),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ["evidence"] }),
  });

  const returnEvidence = useMutation({
    mutationFn: ({ id, return_reason }: { id: number; return_reason: string }) =>
      apiFetch(`/api/v1/evidence/${id}/return`, {
        method: "POST",
        body: JSON.stringify({ return_reason }),
      }),
    onSuccess: () => {
      setReturningId(null);
      setReturnReason("");
      queryClient.invalidateQueries({ queryKey: ["evidence"] });
    },
  });

  const downloadEvidence = useMutation({
    mutationFn: async (id: number) => {
      const res = await apiFetch<DownloadUrlResponse>(
        `/api/v1/evidence/${id}/download-url`,
      );
      window.open(res.url, "_blank", "noopener,noreferrer");
    },
  });

  function onUploadSubmit(event: FormEvent) {
    event.preventDefault();
    if (!file || !upload.attachable_id) return;
    uploadEvidence.mutate();
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Evidence"
        description="Upload proof for tasks, goals, or schedule items. HODs verify or return with feedback."
      />

      {taskIdFromQuery ? (
        <p className="text-sm text-muted-foreground">
          Prefilled for task #{taskIdFromQuery}.{" "}
          <Link href="/tasks" className="text-primary underline-offset-2 hover:underline">
            Back to tasks
          </Link>
        </p>
      ) : null}

      <form
        onSubmit={onUploadSubmit}
        className="surface-card grid gap-3 p-4 md:grid-cols-3"
      >
        <p className="section-label md:col-span-3">Upload evidence</p>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Attachable type</span>
          <select
            className="field-input"
            value={upload.attachable_type}
            onChange={(e) =>
              setUpload((u) => ({
                ...u,
                attachable_type: e.target.value as "task",
              }))
            }
          >
            <option value="task">Task</option>
          </select>
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Attachable ID</span>
          <input
            className="field-input"
            type="number"
            min={1}
            required
            value={upload.attachable_id}
            onChange={(e) =>
              setUpload((u) => ({ ...u, attachable_id: e.target.value }))
            }
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">File</span>
          <input
            className="field-input"
            type="file"
            required
            accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.xls,.xlsx"
            onChange={(e) => setFile(e.target.files?.[0] ?? null)}
          />
        </label>
        <label className="space-y-1 text-sm md:col-span-3">
          <span className="text-muted-foreground">Note (optional)</span>
          <textarea
            className="field-input min-h-20 py-2"
            value={upload.note}
            onChange={(e) => setUpload((u) => ({ ...u, note: e.target.value }))}
            maxLength={2000}
          />
        </label>
        <div className="md:col-span-3">
          <Button type="submit" disabled={uploadEvidence.isPending || !user}>
            {uploadEvidence.isPending ? "Uploading…" : "Upload"}
          </Button>
          {uploadEvidence.isError ? (
            <p className="mt-2 text-sm text-destructive">
              Upload failed. Check the file type and size, then try again.
            </p>
          ) : null}
        </div>
      </form>

      <div className="flex flex-wrap items-end gap-3">
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Filter by status</span>
          <select
            className="field-input"
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
          >
            {STATUS_FILTERS.map((opt) => (
              <option key={opt.value || "all"} value={opt.value}>
                {opt.label}
              </option>
            ))}
          </select>
        </label>
        {isHod && statusFilter !== "pending" ? (
          <Button
            type="button"
            variant="outline"
            size="sm"
            onClick={() => setStatusFilter("pending")}
          >
            Show pending queue
          </Button>
        ) : null}
      </div>

      {evidenceQuery.isLoading ? (
        <div className="surface-card p-6 text-sm text-muted-foreground">
          Loading evidence…
        </div>
      ) : null}
      {evidenceQuery.isError ? (
        <div className="surface-card border-destructive/30 p-6 text-sm text-destructive">
          Could not load evidence. The list API may still be starting up.
        </div>
      ) : null}

      {!evidenceQuery.isLoading && !evidenceQuery.isError ? (
        <ul className="divide-y divide-border surface-card overflow-hidden">
          {items.map((item) => {
            const previewKind = evidencePreviewKind(
              item.mime_type,
              item.file_name,
            );
            const canInlinePreview =
              previewKind === "image" ||
              previewKind === "pdf" ||
              previewKind === "text";

            return (
            <li
              key={item.id}
              className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-start sm:justify-between"
            >
              <div className="min-w-0 space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-medium">{item.file_name}</span>
                  <Badge variant={evidenceStatusVariant(item.status)}>
                    {item.status as EvidenceStatus}
                  </Badge>
                </div>
                <p className="text-sm text-muted-foreground">
                  {formatAttachableLabel(item.attachable_type)} #{item.attachable_id}
                  {item.note ? ` · ${item.note}` : ""}
                </p>
                {item.return_reason ? (
                  <p className="text-sm text-destructive">
                    Returned: {item.return_reason}
                  </p>
                ) : null}
                <p className="text-xs text-muted-foreground">
                  Uploaded{" "}
                  {item.created_at
                    ? new Date(item.created_at).toLocaleString()
                    : "—"}
                </p>
              </div>
              <div className="flex flex-wrap gap-2">
                <Button
                  size="sm"
                  variant="accent"
                  onClick={() => setViewerEvidence(item)}
                >
                  {canInlinePreview ? "View" : "Open"}
                </Button>
                <Button
                  size="sm"
                  variant="outline"
                  disabled={downloadEvidence.isPending}
                  onClick={() => downloadEvidence.mutate(item.id)}
                >
                  Download
                </Button>
                {isHod && item.status === "pending" ? (
                  <>
                    <Button
                      size="sm"
                      disabled={verifyEvidence.isPending}
                      onClick={() => verifyEvidence.mutate(item.id)}
                    >
                      Verify
                    </Button>
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() => {
                        setReturningId(item.id);
                        setReturnReason("");
                      }}
                    >
                      Return
                    </Button>
                  </>
                ) : null}
              </div>
              {returningId === item.id ? (
                <div className="w-full space-y-2 border-t border-border pt-3 sm:col-span-2">
                  <textarea
                    className="field-input min-h-20 py-2 text-sm"
                    placeholder="Reason for return (required)"
                    value={returnReason}
                    onChange={(e) => setReturnReason(e.target.value)}
                  />
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      variant="destructive"
                      disabled={
                        !returnReason.trim() || returnEvidence.isPending
                      }
                      onClick={() =>
                        returnEvidence.mutate({
                          id: item.id,
                          return_reason: returnReason.trim(),
                        })
                      }
                    >
                      Confirm return
                    </Button>
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={() => setReturningId(null)}
                    >
                      Cancel
                    </Button>
                  </div>
                </div>
              ) : null}
            </li>
            );
          })}
          {items.length === 0 ? (
            <li className="px-4 py-8 text-center text-sm text-muted-foreground">
              No evidence yet.
              {taskIdFromQuery
                ? " Upload a file for this task using the form above."
                : " Upload from a task or enter an attachable ID."}
            </li>
          ) : null}
        </ul>
      ) : null}

      <EvidenceViewer
        evidence={viewerEvidence}
        open={viewerEvidence !== null}
        onClose={() => setViewerEvidence(null)}
      />
    </div>
  );
}