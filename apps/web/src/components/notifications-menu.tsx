"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Bell } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { useRouter } from "next/navigation";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { AppNotification } from "@/types/work";

type ListResponse<T> = { data: T[]; unread_count: number };

export function NotificationsMenu() {
  const [open, setOpen] = useState(false);
  const router = useRouter();
  const menu = useRef<HTMLDivElement>(null);
  useEffect(() => {
    if (!open) return;
    function close(event: PointerEvent) {
      if (!menu.current?.contains(event.target as Node)) setOpen(false);
    }
    document.addEventListener("pointerdown", close);
    return () => document.removeEventListener("pointerdown", close);
  }, [open]);
  const queryClient = useQueryClient();

  const notificationsQuery = useQuery({
    queryKey: ["notifications"],
    queryFn: () =>
      apiFetch<ListResponse<AppNotification>>("/api/v1/notifications"),
    refetchInterval: 60_000,
  });

  const markRead = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/notifications/${id}/read`, { method: "PATCH" }),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["notifications"] }),
  });

  const markAll = useMutation({
    mutationFn: () =>
      apiFetch("/api/v1/notifications/read-all", { method: "POST" }),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["notifications"] }),
  });

  const items = notificationsQuery.data?.data ?? [];
  const unread =
    notificationsQuery.data?.unread_count ??
    items.filter((n) => !n.read_at).length;

  return (
    <div
      ref={menu}
      className="relative"
      onKeyDown={(e) => {
        if (e.key === "Escape") {
          setOpen(false);
          menu.current?.querySelector("button")?.focus();
        }
      }}
    >
      <Button
        variant="outline"
        size="sm"
        aria-label="Notifications"
        aria-expanded={open}
        onClick={() => setOpen((v) => !v)}
      >
        <Bell className="h-4 w-4" />
        {unread > 0 && (
          <span className="rounded-full bg-primary px-1.5 text-[10px] text-primary-foreground">
            {unread}
          </span>
        )}
      </Button>
      {open && (
        <div className="fixed inset-x-3 top-14 z-50 rounded-lg border border-border bg-card shadow-lg sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 sm:w-80">
          <div className="flex items-center justify-between border-b border-border px-3 py-2">
            <span className="text-sm font-medium">Notifications</span>
            <button
              className="text-xs text-muted-foreground hover:text-foreground"
              onClick={() => markAll.mutate()}
            >
              Mark all read
            </button>
          </div>
          <ul className="max-h-80 overflow-y-auto">
            {notificationsQuery.isError && (
              <li role="alert" className="p-3 text-sm">
                Could not load notifications.
              </li>
            )}
            {items.map((n) => (
              <li
                key={n.id}
                className={`border-b border-border px-3 py-2 text-sm ${
                  n.read_at ? "text-muted-foreground" : "bg-muted/30"
                }`}
              >
                <button
                  className="w-full text-left"
                  onClick={() => {
                    if (!n.read_at) markRead.mutate(n.id);
                    const task = Number(n.payload?.task_id);
                    if (task || n.type.startsWith("finance_")) {
                      setOpen(false);
                      router.push(task ? `/tasks?task=${task}` : "/finance");
                    }
                  }}
                >
                  <div className="font-medium">
                    {labelForNotification(n.type)}
                    {typeof n.payload?.title === "string" &&
                      ` · ${n.payload.title}`}
                  </div>
                  <div className="text-xs">
                    {n.created_at
                      ? new Date(n.created_at).toLocaleString()
                      : ""}
                  </div>
                </button>
              </li>
            ))}
            {notificationsQuery.isSuccess && items.length === 0 && (
              <li className="px-3 py-4 text-sm text-muted-foreground">
                No notifications.
              </li>
            )}
          </ul>
        </div>
      )}
    </div>
  );
}

function labelForNotification(type: string): string {
  switch (type) {
    case "task_assigned":
      return "Task assigned";
    case "task_due":
      return "Task due soon";
    case "task_overdue":
      return "Task overdue";
    case "extension_approved":
      return "Extension approved";
    case "extension_rejected":
      return "Extension rejected";
    case "finance_submitted":
      return "Finance request submitted";
    case "finance_needs_finance":
      return "Finance approval needed";
    case "finance_approved":
      return "Finance request approved";
    case "finance_rejected":
      return "Finance request rejected";
    default:
      return type.replaceAll("_", " ");
  }
}
