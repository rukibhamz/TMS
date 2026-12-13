"use client";

import { useEffect, useState } from "react";
import { X } from "lucide-react";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import { evidencePreviewKind } from "@/lib/evidence-viewer";
import type { Evidence } from "@/types/performance";

type PreviewPayload = {
  url: string;
  mime_type?: string | null;
  file_name?: string;
};

export function EvidenceViewer({
  evidence,
  open,
  onClose,
}: {
  evidence: Evidence | null;
  open: boolean;
  onClose: () => void;
}) {
  const [url, setUrl] = useState<string | null>(null);
  const [textContent, setTextContent] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!open || !evidence) {
      setUrl(null);
      setTextContent(null);
      setError(null);
      return;
    }

    let cancelled = false;

    async function load() {
      setLoading(true);
      setError(null);
      setTextContent(null);
      setUrl(null);

      try {
        const payload = await apiFetch<PreviewPayload>(
          `/api/v1/evidence/${evidence!.id}/download-url?inline=1`,
        );
        if (cancelled) return;

        const kind = evidencePreviewKind(
          payload.mime_type ?? evidence!.mime_type,
          payload.file_name ?? evidence!.file_name,
        );

        setUrl(payload.url);

        if (kind === "text") {
          const res = await fetch(payload.url, { credentials: "include" });
          if (!res.ok) {
            throw new Error("Could not load text preview.");
          }
          const text = await res.text();
          if (!cancelled) {
            setTextContent(text);
          }
        }
      } catch {
        if (!cancelled) {
          setError("Could not open a preview for this file.");
        }
      } finally {
        if (!cancelled) {
          setLoading(false);
        }
      }
    }

    void load();

    return () => {
      cancelled = true;
    };
  }, [open, evidence]);

  useEffect(() => {
    if (!open) return;

    function onKey(event: KeyboardEvent) {
      if (event.key === "Escape") {
        onClose();
      }
    }

    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [open, onClose]);

  if (!open || !evidence) {
    return null;
  }

  const kind = evidencePreviewKind(evidence.mime_type, evidence.file_name);

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-foreground/40 p-3 backdrop-blur-[1px] sm:p-6"
      role="dialog"
      aria-modal="true"
      aria-label={`Preview ${evidence.file_name}`}
      onClick={onClose}
    >
      <div
        className="surface-card flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden shadow-lg"
        onClick={(event) => event.stopPropagation()}
      >
        <div className="flex items-start justify-between gap-3 border-b border-border px-4 py-3">
          <div className="min-w-0">
            <p className="truncate text-sm font-semibold">{evidence.file_name}</p>
            <p className="truncate text-xs text-muted-foreground">
              {evidence.mime_type || "Unknown type"} · {kind} preview
            </p>
          </div>
          <div className="flex shrink-0 items-center gap-2">
            {url ? (
              <Button
                size="sm"
                variant="outline"
                onClick={() =>
                  window.open(url, "_blank", "noopener,noreferrer")
                }
              >
                Open file
              </Button>
            ) : null}
            <Button
              size="icon"
              variant="ghost"
              aria-label="Close preview"
              onClick={onClose}
            >
              <X className="h-4 w-4" />
            </Button>
          </div>
        </div>

        <div className="min-h-[50vh] flex-1 overflow-auto bg-muted/30 p-3 sm:p-4">
          {loading ? (
            <p className="p-6 text-sm text-muted-foreground">Loading preview…</p>
          ) : null}

          {error ? (
            <p className="p-6 text-sm text-destructive">{error}</p>
          ) : null}

          {!loading && !error && kind === "image" && url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img
              src={url}
              alt={evidence.file_name}
              className="mx-auto max-h-[75vh] max-w-full rounded-md object-contain"
            />
          ) : null}

          {!loading && !error && kind === "pdf" && url ? (
            <iframe
              title={evidence.file_name}
              src={url}
              className="h-[75vh] w-full rounded-md border border-border bg-card"
            />
          ) : null}

          {!loading && !error && kind === "text" && textContent !== null ? (
            <pre className="overflow-auto rounded-md border border-border bg-card p-4 text-xs leading-relaxed text-foreground">
              {textContent}
            </pre>
          ) : null}

          {!loading && !error && (kind === "office" || kind === "unsupported") ? (
            <div className="flex h-full min-h-[40vh] flex-col items-center justify-center gap-3 rounded-md border border-dashed border-border bg-card p-8 text-center">
              <p className="text-sm font-medium text-foreground">
                In-browser preview is not available for this file type.
              </p>
              <p className="max-w-md text-sm text-muted-foreground">
                PDFs and images open here. Office documents (Word, Excel,
                PowerPoint) can be downloaded and opened in their desktop apps.
              </p>
              {url ? (
                <Button
                  variant="accent"
                  onClick={() =>
                    window.open(url, "_blank", "noopener,noreferrer")
                  }
                >
                  Download / open file
                </Button>
              ) : null}
            </div>
          ) : null}
        </div>
      </div>
    </div>
  );
}
