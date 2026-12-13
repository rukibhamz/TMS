"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useEffect, useState } from "react";
import { Loader2, Plug2, RefreshCw, Trash2 } from "lucide-react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { apiFetch, ensureCsrfCookie } from "@/lib/api";
import type { Paginated } from "@/types/api";

type MicrosoftSettings = {
  enabled: boolean;
  client_id: string | null;
  client_secret: string | null;
  client_secret_configured: boolean;
  tenant_id: string | null;
  redirect_uri: string | null;
  ready: boolean;
};

type LlmSettings = {
  provider: string;
  api_key: string | null;
  api_key_configured: boolean;
  base_url: string | null;
  model: string | null;
  embedding_model: string | null;
  azure_api_version: string | null;
  ready: boolean;
};

type RagSettings = {
  enabled: boolean;
  auto_inject: boolean;
  top_k: number;
};

type KnowledgeDocument = {
  id: number;
  title: string;
  source_type: string;
  body?: string;
  status: string;
  chunk_count: number;
  indexed_at: string | null;
  updated_at: string | null;
};

type Tab = "microsoft" | "llm" | "knowledge";

function PermissionDenied() {
  return (
    <div className="surface-card p-6 text-sm text-muted-foreground">
      Admin access is required to manage integrations.
    </div>
  );
}

export default function AdminIntegrationsPage() {
  const { hasRole } = useAuth();
  const queryClient = useQueryClient();
  const [tab, setTab] = useState<Tab>("microsoft");

  const microsoftQuery = useQuery({
    queryKey: ["integrations-microsoft"],
    enabled: hasRole("admin"),
    queryFn: async () => {
      const res = await apiFetch<{ data: MicrosoftSettings }>(
        "/api/v1/integrations/microsoft",
      );
      return res.data;
    },
  });

  const llmQuery = useQuery({
    queryKey: ["integrations-llm"],
    enabled: hasRole("admin"),
    queryFn: async () => {
      const res = await apiFetch<{ data: LlmSettings }>(
        "/api/v1/integrations/llm",
      );
      return res.data;
    },
  });

  const ragQuery = useQuery({
    queryKey: ["integrations-rag"],
    enabled: hasRole("admin"),
    queryFn: async () => {
      const res = await apiFetch<{ data: RagSettings }>(
        "/api/v1/integrations/rag",
      );
      return res.data;
    },
  });

  const knowledgeQuery = useQuery({
    queryKey: ["knowledge-documents"],
    enabled: hasRole("admin") && tab === "knowledge",
    queryFn: () =>
      apiFetch<Paginated<KnowledgeDocument>>("/api/v1/knowledge-documents"),
  });

  const [microsoftForm, setMicrosoftForm] = useState({
    enabled: true,
    client_id: "",
    client_secret: "",
    tenant_id: "",
    redirect_uri: "",
  });

  const [llmForm, setLlmForm] = useState({
    provider: "none",
    api_key: "",
    base_url: "",
    model: "",
    embedding_model: "text-embedding-3-small",
    azure_api_version: "2024-08-01-preview",
  });

  const [ragForm, setRagForm] = useState({
    enabled: true,
    auto_inject: true,
    top_k: 5,
  });

  const [docForm, setDocForm] = useState({ title: "", body: "" });
  const [saveMessage, setSaveMessage] = useState<string | null>(null);

  useEffect(() => {
    if (!microsoftQuery.data) return;
    setMicrosoftForm({
      enabled: Boolean(microsoftQuery.data.enabled),
      client_id: microsoftQuery.data.client_id ?? "",
      client_secret: "",
      tenant_id: microsoftQuery.data.tenant_id ?? "",
      redirect_uri: microsoftQuery.data.redirect_uri ?? "",
    });
  }, [microsoftQuery.data]);

  useEffect(() => {
    if (!llmQuery.data) return;
    setLlmForm({
      provider: llmQuery.data.provider || "none",
      api_key: "",
      base_url: llmQuery.data.base_url ?? "",
      model: llmQuery.data.model ?? "",
      embedding_model:
        llmQuery.data.embedding_model ?? "text-embedding-3-small",
      azure_api_version:
        llmQuery.data.azure_api_version ?? "2024-08-01-preview",
    });
  }, [llmQuery.data]);

  useEffect(() => {
    if (!ragQuery.data) return;
    setRagForm({
      enabled: Boolean(ragQuery.data.enabled),
      auto_inject: Boolean(ragQuery.data.auto_inject),
      top_k: ragQuery.data.top_k ?? 5,
    });
  }, [ragQuery.data]);

  const saveMicrosoft = useMutation({
    mutationFn: async () => {
      await ensureCsrfCookie();
      const body: Record<string, unknown> = {
        enabled: microsoftForm.enabled,
        client_id: microsoftForm.client_id || null,
        tenant_id: microsoftForm.tenant_id || null,
        redirect_uri: microsoftForm.redirect_uri || null,
      };
      if (microsoftForm.client_secret.trim()) {
        body.client_secret = microsoftForm.client_secret.trim();
      }
      return apiFetch<{ data: MicrosoftSettings }>(
        "/api/v1/integrations/microsoft",
        { method: "PUT", body: JSON.stringify(body) },
      );
    },
    onSuccess: () => {
      setSaveMessage("Microsoft SSO settings saved.");
      void queryClient.invalidateQueries({
        queryKey: ["integrations-microsoft"],
      });
    },
  });

  const saveLlm = useMutation({
    mutationFn: async () => {
      await ensureCsrfCookie();
      const body: Record<string, unknown> = {
        provider: llmForm.provider,
        base_url: llmForm.base_url || null,
        model: llmForm.model || null,
        embedding_model: llmForm.embedding_model || null,
        azure_api_version: llmForm.azure_api_version || null,
      };
      if (llmForm.api_key.trim()) {
        body.api_key = llmForm.api_key.trim();
      }
      return apiFetch<{ data: LlmSettings }>("/api/v1/integrations/llm", {
        method: "PUT",
        body: JSON.stringify(body),
      });
    },
    onSuccess: () => {
      setSaveMessage("LLM connection saved.");
      void queryClient.invalidateQueries({ queryKey: ["integrations-llm"] });
    },
  });

  const saveRag = useMutation({
    mutationFn: async () => {
      await ensureCsrfCookie();
      return apiFetch<{ data: RagSettings }>("/api/v1/integrations/rag", {
        method: "PUT",
        body: JSON.stringify(ragForm),
      });
    },
    onSuccess: () => {
      setSaveMessage("RAG settings saved.");
      void queryClient.invalidateQueries({ queryKey: ["integrations-rag"] });
    },
  });

  const createDocument = useMutation({
    mutationFn: async () => {
      await ensureCsrfCookie();
      return apiFetch("/api/v1/knowledge-documents", {
        method: "POST",
        body: JSON.stringify({
          title: docForm.title,
          body: docForm.body,
          source_type: "manual",
        }),
      });
    },
    onSuccess: () => {
      setDocForm({ title: "", body: "" });
      setSaveMessage("Knowledge document indexed.");
      void queryClient.invalidateQueries({ queryKey: ["knowledge-documents"] });
    },
  });

  const reindexDocument = useMutation({
    mutationFn: async (id: number) => {
      await ensureCsrfCookie();
      return apiFetch(`/api/v1/knowledge-documents/${id}/reindex`, {
        method: "POST",
      });
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ["knowledge-documents"] });
    },
  });

  const deleteDocument = useMutation({
    mutationFn: async (id: number) => {
      await ensureCsrfCookie();
      return apiFetch(`/api/v1/knowledge-documents/${id}`, {
        method: "DELETE",
      });
    },
    onSuccess: () => {
      void queryClient.invalidateQueries({ queryKey: ["knowledge-documents"] });
    },
  });

  if (!hasRole("admin")) {
    return <PermissionDenied />;
  }

  const tabs: { id: Tab; label: string }[] = [
    { id: "microsoft", label: "Microsoft SSO" },
    { id: "llm", label: "LLM connection" },
    { id: "knowledge", label: "Knowledge / RAG" },
  ];

  return (
    <div className="space-y-4">
      <PageHeader
        title="Integrations"
        description="Configure Microsoft Entra SSO, the LLM that powers Ask, and the chatbot knowledge base."
      />

      <div className="flex flex-wrap gap-2">
        {tabs.map((item) => (
          <button
            key={item.id}
            type="button"
            onClick={() => {
              setTab(item.id);
              setSaveMessage(null);
            }}
            className={`cursor-pointer rounded-md px-3 py-1.5 text-sm font-medium transition-colors ${
              tab === item.id
                ? "bg-primary text-primary-foreground"
                : "border border-border bg-card text-foreground hover:bg-muted"
            }`}
          >
            {item.label}
          </button>
        ))}
      </div>

      {saveMessage ? (
        <p className="text-sm text-primary">{saveMessage}</p>
      ) : null}

      {tab === "microsoft" ? (
        <form
          className="surface-card space-y-4 p-4"
          onSubmit={(e: FormEvent) => {
            e.preventDefault();
            saveMicrosoft.mutate();
          }}
        >
          <div className="flex flex-wrap items-center gap-2">
            <Plug2 className="h-4 w-4 text-muted-foreground" />
            <h2 className="text-base font-semibold">Microsoft Entra ID</h2>
            <Badge variant={microsoftQuery.data?.ready ? "accent" : "secondary"}>
              {microsoftQuery.data?.ready ? "Ready" : "Not ready"}
            </Badge>
          </div>
          <p className="text-sm text-muted-foreground">
            Values saved here override environment variables. Secrets are never
            shown again after save.
          </p>

          <label className="flex items-center gap-2 text-sm">
            <input
              type="checkbox"
              checked={microsoftForm.enabled}
              onChange={(e) =>
                setMicrosoftForm((f) => ({ ...f, enabled: e.target.checked }))
              }
            />
            Enable Microsoft SSO
          </label>

          <div className="grid gap-3 md:grid-cols-2">
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Application (client) ID</span>
              <input
                className="field-input"
                value={microsoftForm.client_id}
                onChange={(e) =>
                  setMicrosoftForm((f) => ({ ...f, client_id: e.target.value }))
                }
              />
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">
                Client secret
                {microsoftQuery.data?.client_secret_configured
                  ? " (configured — leave blank to keep)"
                  : ""}
              </span>
              <input
                type="password"
                className="field-input"
                autoComplete="new-password"
                value={microsoftForm.client_secret}
                onChange={(e) =>
                  setMicrosoftForm((f) => ({
                    ...f,
                    client_secret: e.target.value,
                  }))
                }
              />
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Directory (tenant) ID</span>
              <input
                className="field-input"
                value={microsoftForm.tenant_id}
                onChange={(e) =>
                  setMicrosoftForm((f) => ({ ...f, tenant_id: e.target.value }))
                }
              />
            </label>
            <label className="space-y-1 text-sm">
              <span className="text-muted-foreground">Redirect URI</span>
              <input
                className="field-input"
                placeholder="https://api.example.com/auth/microsoft/callback"
                value={microsoftForm.redirect_uri}
                onChange={(e) =>
                  setMicrosoftForm((f) => ({
                    ...f,
                    redirect_uri: e.target.value,
                  }))
                }
              />
            </label>
          </div>

          <Button type="submit" disabled={saveMicrosoft.isPending}>
            {saveMicrosoft.isPending ? (
              <Loader2 className="h-4 w-4 animate-spin" />
            ) : (
              "Save SSO settings"
            )}
          </Button>
          {saveMicrosoft.isError ? (
            <p className="text-sm text-destructive">Could not save SSO settings.</p>
          ) : null}
        </form>
      ) : null}

      {tab === "llm" ? (
        <div className="space-y-4">
          <form
            className="surface-card space-y-4 p-4"
            onSubmit={(e: FormEvent) => {
              e.preventDefault();
              saveLlm.mutate();
            }}
          >
            <div className="flex flex-wrap items-center gap-2">
              <h2 className="text-base font-semibold">LLM provider</h2>
              <Badge variant={llmQuery.data?.ready ? "accent" : "secondary"}>
                {llmQuery.data?.ready ? "Connected" : "Local router"}
              </Badge>
            </div>
            <p className="text-sm text-muted-foreground">
              Provider-agnostic: Anthropic, OpenAI, Azure OpenAI, or any
              OpenAI-compatible endpoint. Leave provider as &quot;none&quot; to
              use the built-in local tool router.
            </p>

            <div className="grid gap-3 md:grid-cols-2">
              <label className="space-y-1 text-sm">
                <span className="text-muted-foreground">Provider</span>
                <select
                  className="field-input"
                  value={llmForm.provider}
                  onChange={(e) =>
                    setLlmForm((f) => ({ ...f, provider: e.target.value }))
                  }
                >
                  <option value="none">None (local router)</option>
                  <option value="anthropic">Anthropic</option>
                  <option value="openai">OpenAI</option>
                  <option value="openai_compatible">OpenAI-compatible</option>
                  <option value="azure_openai">Azure OpenAI</option>
                </select>
              </label>
              <label className="space-y-1 text-sm">
                <span className="text-muted-foreground">
                  API key
                  {llmQuery.data?.api_key_configured
                    ? " (configured — leave blank to keep)"
                    : ""}
                </span>
                <input
                  type="password"
                  className="field-input"
                  autoComplete="new-password"
                  value={llmForm.api_key}
                  onChange={(e) =>
                    setLlmForm((f) => ({ ...f, api_key: e.target.value }))
                  }
                />
              </label>
              <label className="space-y-1 text-sm md:col-span-2">
                <span className="text-muted-foreground">Base URL</span>
                <input
                  className="field-input"
                  placeholder="https://api.openai.com/v1"
                  value={llmForm.base_url}
                  onChange={(e) =>
                    setLlmForm((f) => ({ ...f, base_url: e.target.value }))
                  }
                />
              </label>
              <label className="space-y-1 text-sm">
                <span className="text-muted-foreground">Chat model</span>
                <input
                  className="field-input"
                  value={llmForm.model}
                  onChange={(e) =>
                    setLlmForm((f) => ({ ...f, model: e.target.value }))
                  }
                />
              </label>
              <label className="space-y-1 text-sm">
                <span className="text-muted-foreground">Embedding model</span>
                <input
                  className="field-input"
                  value={llmForm.embedding_model}
                  onChange={(e) =>
                    setLlmForm((f) => ({
                      ...f,
                      embedding_model: e.target.value,
                    }))
                  }
                />
              </label>
              {llmForm.provider === "azure_openai" ? (
                <label className="space-y-1 text-sm">
                  <span className="text-muted-foreground">Azure API version</span>
                  <input
                    className="field-input"
                    value={llmForm.azure_api_version}
                    onChange={(e) =>
                      setLlmForm((f) => ({
                        ...f,
                        azure_api_version: e.target.value,
                      }))
                    }
                  />
                </label>
              ) : null}
            </div>

            <Button type="submit" disabled={saveLlm.isPending}>
              {saveLlm.isPending ? (
                <Loader2 className="h-4 w-4 animate-spin" />
              ) : (
                "Save LLM connection"
              )}
            </Button>
            {saveLlm.isError ? (
              <p className="text-sm text-destructive">Could not save LLM settings.</p>
            ) : null}
          </form>
        </div>
      ) : null}

      {tab === "knowledge" ? (
        <div className="space-y-4">
          <form
            className="surface-card space-y-4 p-4"
            onSubmit={(e: FormEvent) => {
              e.preventDefault();
              saveRag.mutate();
            }}
          >
            <h2 className="text-base font-semibold">RAG behaviour</h2>
            <p className="text-sm text-muted-foreground">
              Curated knowledge plus permission-scoped activity reports and
              appraisal summaries/scores. Evidence files and dispute text stay
              out. When embeddings are unavailable, keyword retrieval is used.
            </p>
            <div className="flex flex-wrap gap-4">
              <label className="flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={ragForm.enabled}
                  onChange={(e) =>
                    setRagForm((f) => ({ ...f, enabled: e.target.checked }))
                  }
                />
                Enable RAG
              </label>
              <label className="flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={ragForm.auto_inject}
                  onChange={(e) =>
                    setRagForm((f) => ({ ...f, auto_inject: e.target.checked }))
                  }
                />
                Auto-inject into chat context
              </label>
              <label className="space-y-1 text-sm">
                <span className="text-muted-foreground">Top K chunks</span>
                <input
                  type="number"
                  min={1}
                  max={10}
                  className="field-input w-24"
                  value={ragForm.top_k}
                  onChange={(e) =>
                    setRagForm((f) => ({
                      ...f,
                      top_k: Number(e.target.value) || 5,
                    }))
                  }
                />
              </label>
            </div>
            <Button type="submit" disabled={saveRag.isPending}>
              {saveRag.isPending ? (
                <Loader2 className="h-4 w-4 animate-spin" />
              ) : (
                "Save RAG settings"
              )}
            </Button>
          </form>

          <form
            className="surface-card space-y-3 p-4"
            onSubmit={(e: FormEvent) => {
              e.preventDefault();
              if (!docForm.title.trim() || !docForm.body.trim()) return;
              createDocument.mutate();
            }}
          >
            <h2 className="text-base font-semibold">Add knowledge document</h2>
            <label className="block space-y-1 text-sm">
              <span className="text-muted-foreground">Title</span>
              <input
                className="field-input"
                value={docForm.title}
                onChange={(e) =>
                  setDocForm((f) => ({ ...f, title: e.target.value }))
                }
              />
            </label>
            <label className="block space-y-1 text-sm">
              <span className="text-muted-foreground">Body</span>
              <textarea
                className="field-input min-h-32 py-2"
                value={docForm.body}
                onChange={(e) =>
                  setDocForm((f) => ({ ...f, body: e.target.value }))
                }
              />
            </label>
            <Button
              type="submit"
              disabled={
                createDocument.isPending ||
                !docForm.title.trim() ||
                !docForm.body.trim()
              }
            >
              {createDocument.isPending ? (
                <Loader2 className="h-4 w-4 animate-spin" />
              ) : (
                "Index document"
              )}
            </Button>
          </form>

          <ul className="divide-y divide-border surface-card overflow-hidden">
            {(knowledgeQuery.data?.data ?? []).map((doc) => (
              <li
                key={doc.id}
                className="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
              >
                <div className="min-w-0">
                  <p className="truncate font-medium">{doc.title}</p>
                  <p className="text-xs text-muted-foreground">
                    {doc.status} · {doc.chunk_count} chunks
                    {doc.indexed_at
                      ? ` · indexed ${new Date(doc.indexed_at).toLocaleString()}`
                      : ""}
                  </p>
                </div>
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    variant="outline"
                    disabled={reindexDocument.isPending}
                    onClick={() => reindexDocument.mutate(doc.id)}
                  >
                    <RefreshCw className="h-3.5 w-3.5" />
                    Reindex
                  </Button>
                  <Button
                    size="sm"
                    variant="destructive"
                    disabled={deleteDocument.isPending}
                    onClick={() => deleteDocument.mutate(doc.id)}
                  >
                    <Trash2 className="h-3.5 w-3.5" />
                    Delete
                  </Button>
                </div>
              </li>
            ))}
            {!knowledgeQuery.isLoading &&
            (knowledgeQuery.data?.data?.length ?? 0) === 0 ? (
              <li className="px-4 py-8 text-center text-sm text-muted-foreground">
                No knowledge documents yet.
              </li>
            ) : null}
          </ul>
        </div>
      ) : null}
    </div>
  );
}
