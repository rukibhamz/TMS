"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { FormEvent, useMemo, useState } from "react";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import type { ScheduleItem } from "@/types/work";

type ListResponse<T> = { data: T[] };

function mondayOf(date: Date): string {
  const d = new Date(date);
  const day = d.getDay();
  const diff = day === 0 ? -6 : 1 - day;
  d.setDate(d.getDate() + diff);
  return d.toISOString().slice(0, 10);
}

export default function SchedulePage() {
  const queryClient = useQueryClient();
  const [weekStart, setWeekStart] = useState(mondayOf(new Date()));
  const [form, setForm] = useState({
    date: weekStart,
    start_time: "09:00",
    end_time: "10:00",
    description: "",
  });

  const itemsQuery = useQuery({
    queryKey: ["schedule-items"],
    queryFn: () => apiFetch<ListResponse<ScheduleItem>>("/api/v1/schedule-items"),
  });

  const generateWeek = useMutation({
    mutationFn: () =>
      apiFetch("/api/v1/schedule-items/generate-week", {
        method: "POST",
        body: JSON.stringify({ week_start: weekStart }),
      }),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["schedule-items"] }),
  });

  const createItem = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/schedule-items", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: () => {
      setForm((f) => ({ ...f, description: "" }));
      queryClient.invalidateQueries({ queryKey: ["schedule-items"] });
    },
  });

  const markDone = useMutation({
    mutationFn: (id: number) =>
      apiFetch(`/api/v1/schedule-items/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ status: "done" }),
      }),
    onSuccess: () =>
      queryClient.invalidateQueries({ queryKey: ["schedule-items"] }),
  });

  const weekDates = useMemo(() => {
    const start = new Date(`${weekStart}T00:00:00`);
    return Array.from({ length: 7 }, (_, i) => {
      const d = new Date(start);
      d.setDate(start.getDate() + i);
      return d.toISOString().slice(0, 10);
    });
  }, [weekStart]);

  const items = (itemsQuery.data?.data ?? []).filter((item) =>
    weekDates.includes(item.date),
  );

  function onSubmit(event: FormEvent) {
    event.preventDefault();
    createItem.mutate({
      date: form.date,
      start_time: form.start_time.slice(0, 5),
      end_time: form.end_time.slice(0, 5),
      description: form.description || null,
      status: "planned",
    });
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold tracking-tight">Schedule</h1>
          <p className="text-sm text-muted-foreground">
            Plan the week, generate from your role template, mark blocks done.
          </p>
        </div>
        <div className="flex flex-wrap items-end gap-2">
          <label className="space-y-1 text-sm">
            <span className="text-muted-foreground">Week starting</span>
            <input
              type="date"
              className="block h-10 rounded-md border border-border bg-background px-3"
              value={weekStart}
              onChange={(e) => setWeekStart(mondayOf(new Date(e.target.value)))}
            />
          </label>
          <Button
            variant="secondary"
            onClick={() => generateWeek.mutate()}
            disabled={generateWeek.isPending}
          >
            Generate from template
          </Button>
        </div>
      </div>

      <form
        onSubmit={onSubmit}
        className="grid gap-3 rounded-lg border border-border bg-card p-4 md:grid-cols-4"
      >
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Date</span>
          <input
            type="date"
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.date}
            onChange={(e) => setForm((f) => ({ ...f, date: e.target.value }))}
            required
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">Start</span>
          <input
            type="time"
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.start_time}
            onChange={(e) =>
              setForm((f) => ({ ...f, start_time: e.target.value }))
            }
            required
          />
        </label>
        <label className="space-y-1 text-sm">
          <span className="text-muted-foreground">End</span>
          <input
            type="time"
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.end_time}
            onChange={(e) => setForm((f) => ({ ...f, end_time: e.target.value }))}
            required
          />
        </label>
        <label className="space-y-1 text-sm md:col-span-3">
          <span className="text-muted-foreground">Description</span>
          <input
            className="block h-10 w-full rounded-md border border-border bg-background px-3"
            value={form.description}
            onChange={(e) =>
              setForm((f) => ({ ...f, description: e.target.value }))
            }
          />
        </label>
        <div className="flex items-end">
          <Button type="submit" disabled={createItem.isPending}>
            Add block
          </Button>
        </div>
      </form>

      <div className="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        {weekDates.map((date) => {
          const dayItems = items.filter((i) => i.date === date);
          return (
            <section
              key={date}
              className="rounded-lg border border-border bg-card p-3"
            >
              <h2 className="mb-2 text-sm font-medium">{date}</h2>
              <ul className="space-y-2">
                {dayItems.map((item) => (
                  <li
                    key={item.id}
                    className="flex items-start justify-between gap-2 rounded-md border border-border px-2 py-2 text-sm"
                  >
                    <div>
                      <div className="font-medium">
                        {String(item.start_time).slice(0, 5)}–
                        {String(item.end_time).slice(0, 5)}
                      </div>
                      <div className="text-xs text-muted-foreground">
                        {item.description || "No description"} · {item.status}
                        {item.task_id ? " · linked task" : ""}
                      </div>
                      {item.notes?.includes("Auto-added") ? (
                        <div className="mt-0.5 text-[11px] text-primary">
                          From assigned task
                        </div>
                      ) : null}
                    </div>
                    {item.status !== "done" && (
                      <Button
                        size="sm"
                        variant="outline"
                        onClick={() => markDone.mutate(item.id)}
                      >
                        Done
                      </Button>
                    )}
                  </li>
                ))}
                {dayItems.length === 0 && (
                  <li className="text-xs text-muted-foreground">No blocks</li>
                )}
              </ul>
            </section>
          );
        })}
      </div>
    </div>
  );
}
