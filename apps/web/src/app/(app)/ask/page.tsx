"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { FormEvent, useEffect, useMemo, useRef, useState } from "react";
import { Loader2, MessageCircleQuestion, Plus } from "lucide-react";
import { useAuth } from "@/components/auth-provider";
import { PageHeader } from "@/components/page-header";
import { Badge } from "@/components/ui/badge";
import { Button, buttonVariants } from "@/components/ui/button";
import { cn } from "@/lib/utils";
import { apiFetch } from "@/lib/api";
import { unwrapList } from "@/lib/performance-utils";
import type {
  ChatConversationDetail,
  ChatConversationSummary,
  ChatDashboardLink,
  ChatMessage,
  ChatPostResult,
  ChatToolCallRef,
} from "@/types/chat";
import {
  SUGGESTED_QUESTIONS,
  normalizeDashboardLink,
  toolNamesOnly,
  unwrapChatPayload,
} from "@/types/chat";

function conversationLabel(conversation: ChatConversationSummary): string {
  if (conversation.title?.trim()) return conversation.title.trim();
  if (conversation.preview?.trim()) return conversation.preview.trim();
  if (conversation.updated_at) {
    return `Chat · ${new Date(conversation.updated_at).toLocaleDateString()}`;
  }
  return `Conversation #${conversation.id}`;
}

function ToolCallChips({ tools }: { tools: ChatToolCallRef[] }) {
  const names = toolNamesOnly(tools);
  if (names.length === 0) return null;

  return (
    <details className="mt-2 group">
      <summary className="cursor-pointer list-none text-xs font-medium text-muted-foreground [&::-webkit-details-marker]:hidden">
        <span className="rounded-md bg-muted/60 px-2 py-0.5 group-open:bg-muted">
          Tools used ({names.length})
        </span>
      </summary>
      <div className="mt-2 flex flex-wrap gap-1.5">
        {names.map((name) => (
          <Badge key={name} variant="secondary" className="font-mono text-[11px]">
            {name}
          </Badge>
        ))}
      </div>
    </details>
  );
}

function DashboardLinkButtons({ links }: { links: ChatDashboardLink[] }) {
  if (!links.length) return null;

  return (
    <div className="mt-3 flex flex-wrap gap-2">
      {links.map((link) => {
        const { href, label } = normalizeDashboardLink(link);
        return (
          <Link
            key={`${href}-${label}`}
            href={href}
            className={cn(buttonVariants({ variant: "outline", size: "sm" }))}
          >
            {label}
          </Link>
        );
      })}
    </div>
  );
}

function MessageBubble({
  message,
  extraTools,
  extraLinks,
}: {
  message: ChatMessage;
  extraTools?: ChatToolCallRef[];
  extraLinks?: ChatDashboardLink[];
}) {
  const isUser = message.role === "user";
  const tools = extraTools ?? message.tool_calls ?? [];
  const links = extraLinks ?? message.dashboard_links ?? [];

  return (
    <div
      className={`flex ${isUser ? "justify-end" : "justify-start"}`}
    >
      <div
        className={`max-w-[min(42rem,92%)] rounded-lg px-4 py-3 text-sm leading-relaxed ${
          isUser
            ? "bg-primary text-primary-foreground"
            : "border border-border bg-card text-foreground"
        }`}
      >
        <p className="whitespace-pre-wrap">{message.content}</p>
        {!isUser ? (
          <>
            <ToolCallChips tools={tools} />
            <DashboardLinkButtons links={links} />
          </>
        ) : null}
      </div>
    </div>
  );
}

export default function AskPage() {
  const { hasRole, loading: authLoading } = useAuth();
  const queryClient = useQueryClient();
  const canChat = hasRole("hod", "executive", "hr", "admin");

  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [draft, setDraft] = useState("");
  const [sendError, setSendError] = useState<string | null>(null);
  const [pendingExtras, setPendingExtras] = useState<{
    tools: ChatToolCallRef[];
    links: ChatDashboardLink[];
  } | null>(null);
  const threadEndRef = useRef<HTMLDivElement | null>(null);

  const conversationsQuery = useQuery({
    queryKey: ["chat-conversations"],
    enabled: canChat,
    queryFn: async () => {
      const res = await apiFetch<
        { data: ChatConversationSummary[] } | ChatConversationSummary[]
      >("/api/v1/chat/conversations");
      return unwrapList(res);
    },
  });

  const conversationQuery = useQuery({
    queryKey: ["chat-conversation", selectedId],
    enabled: canChat && selectedId !== null,
    queryFn: async () => {
      const res = await apiFetch<
        { data: ChatConversationDetail } | ChatConversationDetail
      >(`/api/v1/chat/conversations/${selectedId}`);
      return unwrapChatPayload(res);
    },
  });

  const sendMessage = useMutation({
    mutationFn: async (text: string) => {
      const body: { message: string; conversation_id?: number } = { message: text };
      if (selectedId !== null) {
        body.conversation_id = selectedId;
      }
      const res = await apiFetch<{ data: ChatPostResult } | ChatPostResult>(
        "/api/v1/chat",
        { method: "POST", body: JSON.stringify(body) },
      );
      return unwrapChatPayload(res);
    },
    onSuccess: (result) => {
      setSendError(null);
      setSelectedId(result.conversation_id);
      setPendingExtras({
        tools: result.tool_calls ?? [],
        links: result.dashboard_links ?? [],
      });
      setDraft("");
      void queryClient.invalidateQueries({ queryKey: ["chat-conversations"] });
      void queryClient.invalidateQueries({
        queryKey: ["chat-conversation", result.conversation_id],
      });
    },
    onError: (err) => {
      const status = (err as { status?: number }).status;
      if (status === 403) {
        setSendError("You do not have permission to use Ask.");
      } else {
        setSendError("Could not send your message. Try again in a moment.");
      }
    },
  });

  const messages = useMemo(() => {
    return conversationQuery.data?.messages ?? [];
  }, [conversationQuery.data?.messages]);

  const lastAssistantId = useMemo(() => {
    for (let i = messages.length - 1; i >= 0; i -= 1) {
      if (messages[i]?.role === "assistant") return messages[i]?.id;
    }
    return undefined;
  }, [messages]);

  useEffect(() => {
    threadEndRef.current?.scrollIntoView({ behavior: "smooth" });
  }, [messages, sendMessage.isPending, pendingExtras]);

  function submitMessage(text: string) {
    const trimmed = text.trim();
    if (!trimmed || sendMessage.isPending) return;
    setPendingExtras(null);
    sendMessage.mutate(trimmed);
  }

  function handleSubmit(e: FormEvent) {
    e.preventDefault();
    submitMessage(draft);
  }

  if (authLoading) {
    return (
      <div className="surface-card flex items-center gap-3 p-4 text-sm text-muted-foreground">
        <Loader2 className="h-4 w-4 animate-spin" />
        Loading…
      </div>
    );
  }

  if (!canChat) {
    return (
      <div className="space-y-4">
        <PageHeader
          title="Ask"
          description="Performance chatbot for leaders and HR."
        />
        <div className="surface-card p-6">
          <div className="flex items-start gap-3">
            <MessageCircleQuestion className="mt-0.5 h-5 w-5 shrink-0 text-muted-foreground" />
            <div>
              <h2 className="text-lg font-semibold">Permission denied</h2>
              <p className="mt-1 text-sm text-muted-foreground">
                Ask is available to HODs, executives, HR, and admins. Staff can
                use dashboards and reports for their own work; the API enforces
                the same rules.
              </p>
            </div>
          </div>
        </div>
      </div>
    );
  }

  const conversations = conversationsQuery.data ?? [];

  return (
    <div className="space-y-4">
      <PageHeader
        title="Ask"
        description="Ask natural-language questions about performance. Answers use fixed tools and respect your permissions."
        actions={
          <Button
            type="button"
            variant="outline"
            size="sm"
            onClick={() => {
              setSelectedId(null);
              setPendingExtras(null);
              setSendError(null);
            }}
          >
            <Plus className="h-4 w-4" />
            New chat
          </Button>
        }
      />

      <div className="flex min-h-[32rem] flex-col gap-4 lg:flex-row">
        <aside className="surface-card flex w-full flex-col lg:w-64 lg:shrink-0">
          <p className="border-b border-border px-4 py-3 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
            Conversations
          </p>
          {conversationsQuery.isLoading ? (
            <p className="p-4 text-sm text-muted-foreground">Loading…</p>
          ) : null}
          {conversationsQuery.isError ? (
            <p className="p-4 text-sm text-muted-foreground">
              Could not load conversations.
            </p>
          ) : null}
          {!conversationsQuery.isLoading && conversations.length === 0 ? (
            <p className="p-4 text-sm text-muted-foreground">
              No past chats yet. Send a question to start one.
            </p>
          ) : null}
          <ul className="max-h-48 overflow-y-auto divide-y divide-border lg:max-h-[28rem]">
            {conversations.map((conversation) => {
              const active = selectedId === conversation.id;
              return (
                <li key={conversation.id}>
                  <button
                    type="button"
                    className={`w-full cursor-pointer px-4 py-3 text-left text-sm transition-colors ${
                      active
                        ? "bg-primary/10 font-medium text-foreground"
                        : "text-foreground/90 hover:bg-muted/50"
                    }`}
                    onClick={() => {
                      setSelectedId(conversation.id);
                      setPendingExtras(null);
                      setSendError(null);
                    }}
                  >
                    <span className="line-clamp-2">{conversationLabel(conversation)}</span>
                  </button>
                </li>
              );
            })}
          </ul>
        </aside>

        <section className="surface-card flex min-h-[28rem] flex-1 flex-col">
          <div className="flex flex-1 flex-col gap-4 overflow-y-auto p-4">
            {selectedId === null && messages.length === 0 && !sendMessage.isPending ? (
              <div className="flex flex-1 flex-col items-center justify-center gap-4 text-center">
                <MessageCircleQuestion className="h-10 w-10 text-primary/70" />
                <div>
                  <p className="text-sm font-medium">What would you like to know?</p>
                  <p className="mt-1 max-w-md text-sm text-muted-foreground">
                    Try a suggested question or describe what you want to see
                    about KPIs, overdue work, or department performance.
                  </p>
                </div>
              </div>
            ) : null}

            {conversationQuery.isLoading && selectedId !== null ? (
              <p className="text-sm text-muted-foreground">Loading thread…</p>
            ) : null}

            {conversationQuery.isError ? (
              <p className="text-sm text-muted-foreground">
                Could not load this conversation.
              </p>
            ) : null}

            {messages.map((message) => (
              <MessageBubble
                key={message.id ?? `${message.role}-${message.created_at}`}
                message={message}
                extraTools={
                  message.role === "assistant" &&
                  message.id === lastAssistantId &&
                  pendingExtras?.tools.length
                    ? pendingExtras.tools
                    : undefined
                }
                extraLinks={
                  message.role === "assistant" &&
                  message.id === lastAssistantId &&
                  pendingExtras?.links.length
                    ? pendingExtras.links
                    : undefined
                }
              />
            ))}

            {sendMessage.isPending ? (
              <div className="flex justify-start">
                <div className="rounded-lg border border-border bg-muted/40 px-4 py-3 text-sm text-muted-foreground">
                  <span className="inline-flex items-center gap-2">
                    <Loader2 className="h-4 w-4 animate-spin" />
                    Thinking…
                  </span>
                </div>
              </div>
            ) : null}

            <div ref={threadEndRef} />
          </div>

          <div className="border-t border-border p-4">
            <p className="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
              Suggested questions
            </p>
            <div className="mb-4 flex flex-wrap gap-2">
              {SUGGESTED_QUESTIONS.map((question) => (
                <button
                  key={question}
                  type="button"
                  disabled={sendMessage.isPending}
                  className="cursor-pointer rounded-full border border-border bg-background px-3 py-1.5 text-left text-xs text-foreground transition-colors hover:border-primary/40 hover:bg-primary/[0.04] disabled:opacity-50"
                  onClick={() => {
                    setDraft(question);
                    submitMessage(question);
                  }}
                >
                  {question}
                </button>
              ))}
            </div>

            {sendError ? (
              <p className="mb-2 text-sm text-destructive">{sendError}</p>
            ) : null}

            <form onSubmit={handleSubmit} className="flex flex-col gap-2 sm:flex-row">
              <label className="sr-only" htmlFor="ask-composer">
                Message
              </label>
              <textarea
                id="ask-composer"
                rows={2}
                value={draft}
                onChange={(e) => setDraft(e.target.value)}
                placeholder="Ask about performance, KPIs, overdue tasks…"
                className="min-h-[2.75rem] flex-1 resize-y rounded-md border border-border bg-background px-3 py-2 text-sm"
                disabled={sendMessage.isPending}
                onKeyDown={(e) => {
                  if (e.key === "Enter" && !e.shiftKey) {
                    e.preventDefault();
                    submitMessage(draft);
                  }
                }}
              />
              <Button type="submit" disabled={sendMessage.isPending || !draft.trim()}>
                {sendMessage.isPending ? (
                  <Loader2 className="h-4 w-4 animate-spin" />
                ) : (
                  "Send"
                )}
              </Button>
            </form>
          </div>
        </section>
      </div>
    </div>
  );
}