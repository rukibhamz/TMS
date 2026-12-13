"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import Link from "next/link";
import { FormEvent, useEffect, useMemo, useRef, useState } from "react";
import {
  Loader2,
  Maximize2,
  MessageCircle,
  Plus,
  X,
} from "lucide-react";
import { useAuth } from "@/components/auth-provider";
import { Button, buttonVariants } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import { cn } from "@/lib/utils";
import type {
  ChatConversationDetail,
  ChatDashboardLink,
  ChatMessage,
  ChatPostResult,
} from "@/types/chat";
import {
  SUGGESTED_QUESTIONS,
  normalizeDashboardLink,
  unwrapChatPayload,
} from "@/types/chat";

function MessageBubble({
  message,
  links,
}: {
  message: ChatMessage;
  links?: ChatDashboardLink[];
}) {
  const isUser = message.role === "user";
  const resolvedLinks = links ?? message.dashboard_links ?? [];

  return (
    <div className={`flex ${isUser ? "justify-end" : "justify-start"}`}>
      <div
        className={cn(
          "max-w-[92%] rounded-lg px-3 py-2 text-sm leading-relaxed",
          isUser
            ? "bg-primary text-primary-foreground"
            : "border border-border bg-card text-foreground",
        )}
      >
        <p className="whitespace-pre-wrap">{message.content}</p>
        {!isUser && resolvedLinks.length > 0 ? (
          <div className="mt-2 flex flex-wrap gap-1.5">
            {resolvedLinks.map((link) => {
              const { href, label } = normalizeDashboardLink(link);
              return (
                <Link
                  key={`${href}-${label}`}
                  href={href}
                  className={cn(
                    buttonVariants({ variant: "outline", size: "sm" }),
                    "h-7 text-[11px]",
                  )}
                >
                  {label}
                </Link>
              );
            })}
          </div>
        ) : null}
      </div>
    </div>
  );
}

export function FloatingChat() {
  const { hasRole, loading } = useAuth();
  const canChat = hasRole("hod", "executive", "hr", "admin");
  const queryClient = useQueryClient();

  const [open, setOpen] = useState(false);
  const [selectedId, setSelectedId] = useState<number | null>(null);
  const [draft, setDraft] = useState("");
  const [sendError, setSendError] = useState<string | null>(null);
  const [pendingLinks, setPendingLinks] = useState<ChatDashboardLink[] | null>(
    null,
  );
  const threadEndRef = useRef<HTMLDivElement | null>(null);

  const conversationQuery = useQuery({
    queryKey: ["chat-conversation", selectedId],
    enabled: canChat && open && selectedId !== null,
    queryFn: async () => {
      const res = await apiFetch<
        { data: ChatConversationDetail } | ChatConversationDetail
      >(`/api/v1/chat/conversations/${selectedId}`);
      return unwrapChatPayload(res);
    },
  });

  const sendMessage = useMutation({
    mutationFn: async (text: string) => {
      const body: { message: string; conversation_id?: number } = {
        message: text,
      };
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
      setPendingLinks(result.dashboard_links ?? []);
      setDraft("");
      void queryClient.invalidateQueries({ queryKey: ["chat-conversations"] });
      void queryClient.invalidateQueries({
        queryKey: ["chat-conversation", result.conversation_id],
      });
    },
    onError: (err) => {
      const status = (err as { status?: number }).status;
      setSendError(
        status === 403
          ? "You do not have permission to use Ask."
          : "Could not send your message. Try again.",
      );
    },
  });

  const messages = useMemo(
    () => conversationQuery.data?.messages ?? [],
    [conversationQuery.data?.messages],
  );

  const lastAssistantId = useMemo(() => {
    for (let i = messages.length - 1; i >= 0; i -= 1) {
      if (messages[i]?.role === "assistant") return messages[i]?.id;
    }
    return undefined;
  }, [messages]);

  useEffect(() => {
    if (open) {
      threadEndRef.current?.scrollIntoView({ behavior: "smooth" });
    }
  }, [messages, sendMessage.isPending, open]);

  function submitMessage(text: string) {
    const trimmed = text.trim();
    if (!trimmed || sendMessage.isPending) return;
    setPendingLinks(null);
    sendMessage.mutate(trimmed);
  }

  function handleSubmit(e: FormEvent) {
    e.preventDefault();
    submitMessage(draft);
  }

  if (loading || !canChat) {
    return null;
  }

  return (
    <div className="pointer-events-none fixed bottom-4 right-4 z-50 flex flex-col items-end gap-3 sm:bottom-6 sm:right-6">
      {open ? (
        <div
          className="pointer-events-auto flex h-[min(34rem,calc(100vh-6rem))] w-[min(24rem,calc(100vw-2rem))] flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xl"
          role="dialog"
          aria-label="Performance chatbot"
        >
          <div className="flex items-center justify-between gap-2 border-b border-border bg-sidebar px-3 py-2.5 text-sidebar-foreground">
            <div className="min-w-0">
              <p className="truncate text-sm font-semibold">Ask TMS</p>
              <p className="truncate text-[11px] text-sidebar-foreground/60">
                Performance Q&amp;A · tools + knowledge
              </p>
            </div>
            <div className="flex shrink-0 items-center gap-1">
              <Button
                type="button"
                size="icon"
                variant="ghost"
                className="h-8 w-8 text-sidebar-foreground/80 hover:bg-sidebar-muted hover:text-sidebar-foreground"
                aria-label="New chat"
                onClick={() => {
                  setSelectedId(null);
                  setPendingLinks(null);
                  setSendError(null);
                  setDraft("");
                }}
              >
                <Plus className="h-4 w-4" />
              </Button>
              <Link
                href="/ask"
                className={cn(
                  buttonVariants({ variant: "ghost", size: "icon" }),
                  "h-8 w-8 text-sidebar-foreground/80 hover:bg-sidebar-muted hover:text-sidebar-foreground",
                )}
                aria-label="Open full Ask page"
                onClick={() => setOpen(false)}
              >
                <Maximize2 className="h-4 w-4" />
              </Link>
              <Button
                type="button"
                size="icon"
                variant="ghost"
                className="h-8 w-8 text-sidebar-foreground/80 hover:bg-sidebar-muted hover:text-sidebar-foreground"
                aria-label="Close chatbot"
                onClick={() => setOpen(false)}
              >
                <X className="h-4 w-4" />
              </Button>
            </div>
          </div>

          <div className="flex flex-1 flex-col gap-3 overflow-y-auto p-3">
            {selectedId === null &&
            messages.length === 0 &&
            !sendMessage.isPending ? (
              <div className="space-y-3">
                <p className="text-sm text-muted-foreground">
                  Ask about KPIs, overdue work, programmes, or curated knowledge.
                </p>
                <div className="flex flex-wrap gap-1.5">
                  {SUGGESTED_QUESTIONS.slice(0, 3).map((question) => (
                    <button
                      key={question}
                      type="button"
                      disabled={sendMessage.isPending}
                      className="cursor-pointer rounded-md border border-border bg-background px-2.5 py-1.5 text-left text-[11px] text-foreground transition-colors hover:border-primary/40 hover:bg-primary/[0.04] disabled:opacity-50"
                      onClick={() => submitMessage(question)}
                    >
                      {question}
                    </button>
                  ))}
                </div>
              </div>
            ) : null}

            {conversationQuery.isLoading && selectedId !== null ? (
              <p className="text-sm text-muted-foreground">Loading thread…</p>
            ) : null}

            {messages.map((message) => (
              <MessageBubble
                key={message.id ?? `${message.role}-${message.created_at}`}
                message={message}
                links={
                  message.role === "assistant" &&
                  message.id === lastAssistantId &&
                  pendingLinks?.length
                    ? pendingLinks
                    : undefined
                }
              />
            ))}

            {sendMessage.isPending ? (
              <div className="flex justify-start">
                <div className="rounded-lg border border-border bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
                  <span className="inline-flex items-center gap-2">
                    <Loader2 className="h-3.5 w-3.5 animate-spin" />
                    Thinking…
                  </span>
                </div>
              </div>
            ) : null}

            <div ref={threadEndRef} />
          </div>

          <div className="border-t border-border p-3">
            {sendError ? (
              <p className="mb-2 text-xs text-destructive">{sendError}</p>
            ) : null}
            <form onSubmit={handleSubmit} className="flex gap-2">
              <label className="sr-only" htmlFor="floating-chat-composer">
                Message
              </label>
              <textarea
                id="floating-chat-composer"
                rows={2}
                value={draft}
                onChange={(e) => setDraft(e.target.value)}
                placeholder="Ask a question…"
                className="min-h-[2.5rem] flex-1 resize-none rounded-md border border-border bg-background px-2.5 py-2 text-sm"
                disabled={sendMessage.isPending}
                onKeyDown={(e) => {
                  if (e.key === "Enter" && !e.shiftKey) {
                    e.preventDefault();
                    submitMessage(draft);
                  }
                }}
              />
              <Button
                type="submit"
                size="sm"
                className="self-end"
                disabled={sendMessage.isPending || !draft.trim()}
              >
                {sendMessage.isPending ? (
                  <Loader2 className="h-4 w-4 animate-spin" />
                ) : (
                  "Send"
                )}
              </Button>
            </form>
          </div>
        </div>
      ) : null}

      <button
        type="button"
        className="pointer-events-auto flex h-14 w-14 cursor-pointer items-center justify-center rounded-full bg-accent text-accent-foreground shadow-lg transition-transform hover:scale-[1.03] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
        aria-label={open ? "Close chatbot" : "Open chatbot"}
        aria-expanded={open}
        onClick={() => setOpen((value) => !value)}
      >
        {open ? <X className="h-6 w-6" /> : <MessageCircle className="h-6 w-6" />}
      </button>
    </div>
  );
}
