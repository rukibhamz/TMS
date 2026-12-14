import { localDay } from "@/lib/work-dates";

/** Friday date (YYYY-MM-DD) for the week containing `ref`. */
export function weekEndingFriday(ref: Date = new Date()): string {
  const d = new Date(ref);
  d.setHours(0, 0, 0, 0);
  const day = d.getDay();
  const offset = day === 0 ? -2 : day === 6 ? -1 : 5 - day;
  d.setDate(d.getDate() + offset);
  return localDay(d);
}

export function formatAttachableLabel(type: string): string {
  if (!type) return "—";
  const short = type.includes("\\") ? type.split("\\").pop() ?? type : type;
  return short.replace(/([a-z])([A-Z])/g, "$1 $2").toLowerCase();
}

export function evidenceStatusVariant(
  status: string,
): "warning" | "success" | "destructive" | "secondary" {
  switch (status) {
    case "verified":
      return "success";
    case "returned":
      return "destructive";
    case "pending":
      return "warning";
    default:
      return "secondary";
  }
}

export function unwrapList<T>(payload: { data: T[] } | T[]): T[] {
  return Array.isArray(payload) ? payload : (payload.data ?? []);
}

export function unwrapOne<T>(payload: { data: T } | T): T {
  if (payload !== null && typeof payload === "object" && "data" in payload) {
    return (payload as { data: T }).data;
  }
  return payload as T;
}
