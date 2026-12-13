export type ChatMessageRole = "user" | "assistant" | "system";

export interface ChatToolCallRef {
  id?: number;
  tool_name: string;
  status?: string;
}

export interface ChatDashboardLink {
  label?: string;
  title?: string;
  href?: string;
  path?: string;
  url?: string;
}

export interface ChatMessage {
  id?: number;
  role: ChatMessageRole;
  content: string;
  created_at?: string;
  tool_calls?: ChatToolCallRef[];
  dashboard_links?: ChatDashboardLink[];
}

export interface ChatConversationSummary {
  id: number;
  title?: string | null;
  created_at?: string;
  updated_at?: string;
  preview?: string | null;
}

export interface ChatConversationDetail extends ChatConversationSummary {
  messages?: ChatMessage[];
}

export interface ChatPostRequest {
  message: string;
  conversation_id?: number;
}

export interface ChatPostResult {
  conversation_id: number;
  message?: ChatMessage | string;
  answer: string | ChatMessage;
  tool_calls?: ChatToolCallRef[];
  dashboard_links?: ChatDashboardLink[];
}

export const SUGGESTED_QUESTIONS = [
  "How is my department performing this quarter?",
  "What tasks are overdue in my department?",
  "Which programmes are at risk right now?",
  "What are the main drivers behind our KPI score?",
  "Compare our on-time completion rate to the previous period.",
] as const;

export function unwrapChatPayload<T>(payload: { data: T } | T): T {
  if (payload !== null && typeof payload === "object" && "data" in payload) {
    return (payload as { data: T }).data;
  }
  return payload as T;
}

export function chatText(value: string | ChatMessage | undefined | null): string {
  if (!value) return "";
  if (typeof value === "string") return value;
  return value.content ?? "";
}

export function normalizeDashboardLink(
  link: ChatDashboardLink,
): { label: string; href: string } {
  const href = link.href ?? link.path ?? link.url ?? "/dashboards";
  const label = link.label ?? link.title ?? "Open dashboard";
  return { label, href };
}

export function toolNamesOnly(
  tools: ChatToolCallRef[] | undefined,
): string[] {
  if (!tools?.length) return [];
  return tools.map((t) => t.tool_name).filter(Boolean);
}