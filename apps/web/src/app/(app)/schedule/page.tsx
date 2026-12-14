"use client";

import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { ChevronLeft, ChevronRight, Plus } from "lucide-react";
import Link from "next/link";
import { FormEvent, useState } from "react";
import { useAuth } from "@/components/auth-provider";
import { Button } from "@/components/ui/button";
import { apiFetch } from "@/lib/api";
import { openTask, scheduleQuery, taskQuery } from "@/lib/tasks";
import { localDay, monday, shiftDay, shortDay } from "@/lib/work-dates";
import type { ScheduleItem } from "@/types/work";

export default function SchedulePage() {
  const { user } = useAuth();
  const client = useQueryClient();
  const today = localDay();
  const [week, setWeek] = useState(monday(today));
  const [day, setDay] = useState(today);
  const [feedback, setFeedback] = useState("");
  const items = useQuery(scheduleQuery(user?.id, week));
  const tasks = useQuery(taskQuery);
  const days = Array.from({ length: 7 }, (_, i) => shiftDay(week, i));
  const refresh = () =>
    client.invalidateQueries({ queryKey: ["schedule-items"] });

  function changeWeek(date: string) {
    if (!date) return;
    setWeek(monday(date));
    setDay(date);
    setFeedback("");
  }

  const generate = useMutation({
    mutationFn: () =>
      apiFetch<{ data: ScheduleItem[] }>(
        "/api/v1/schedule-items/generate-week",
        {
          method: "POST",
          body: JSON.stringify({ week_start: week }),
        },
      ),
    onSuccess: ({ data }) => {
      setFeedback(
        data.length
          ? "Template applied."
          : "No template blocks are set up for your role.",
      );
      return refresh();
    },
  });
  const create = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      apiFetch("/api/v1/schedule-items", {
        method: "POST",
        body: JSON.stringify(payload),
      }),
    onSuccess: refresh,
  });
  const update = useMutation({
    mutationFn: (item: ScheduleItem) =>
      apiFetch(`/api/v1/schedule-items/${item.id}`, {
        method: "PATCH",
        body: JSON.stringify({
          status: item.status === "planned" ? "done" : "planned",
        }),
      }),
    onSuccess: refresh,
  });

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const values = Object.fromEntries(new FormData(form));
    const task = tasks.data?.data.find((t) => t.id === Number(values.task_id));
    setFeedback("");
    create.mutate(
      {
        ...values,
        date: day,
        task_id: task?.id ?? null,
        description: String(values.description).trim() || task?.title || null,
        status: "planned",
      },
      {
        onSuccess: () => {
          form.reset();
          setFeedback("Block added.");
        },
      },
    );
  }

  return (
    <div className="space-y-5">
      <header className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="page-title">My schedule</h1>
          <p className="page-subtitle">
            {shortDay(week)} – {shortDay(days[6])}
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <Button
            variant="outline"
            size="icon"
            aria-label="Previous week"
            onClick={() => changeWeek(shiftDay(week, -7))}
          >
            <ChevronLeft size={16} />
          </Button>
          <Button variant="outline" onClick={() => changeWeek(today)}>
            Today
          </Button>
          <Button
            variant="outline"
            size="icon"
            aria-label="Next week"
            onClick={() => changeWeek(shiftDay(week, 7))}
          >
            <ChevronRight size={16} />
          </Button>
          <Button
            variant="secondary"
            disabled={generate.isPending}
            onClick={() => generate.mutate()}
          >
            Generate from template
          </Button>
        </div>
      </header>
      <form
        onSubmit={submit}
        className="surface-card grid gap-3 p-4 sm:grid-cols-3 xl:grid-cols-6"
      >
        <label className="min-w-0">
          <span className="field-label">Date</span>
          <input
            className="field-input"
            type="date"
            required
            value={day}
            onChange={(e) => changeWeek(e.target.value)}
          />
        </label>
        <label>
          <span className="field-label">Start</span>
          <input
            className="field-input"
            name="start_time"
            type="time"
            defaultValue="09:00"
            required
          />
        </label>
        <label>
          <span className="field-label">End</span>
          <input
            className="field-input"
            name="end_time"
            type="time"
            defaultValue="10:00"
            required
          />
        </label>
        <label className="min-w-0 sm:col-span-3">
          <span className="field-label">Linked task</span>
          <select className="field-input" name="task_id" defaultValue="">
            <option value="">No linked task</option>
            {tasks.data?.data
              .filter((t) => t.assignee_id === user?.id && openTask(t))
              .map((t) => (
                <option key={t.id} value={t.id}>
                  {t.title}
                </option>
              ))}
          </select>
        </label>
        <label className="sm:col-span-2 xl:col-span-3">
          <span className="field-label">Activity</span>
          <input
            name="description"
            className="field-input"
            placeholder="What are you working on?"
            maxLength={255}
          />
        </label>
        <label className="xl:col-span-2">
          <span className="field-label">Notes</span>
          <input className="field-input" name="notes" />
        </label>
        <Button
          className="self-end"
          variant="accent"
          type="submit"
          disabled={create.isPending}
        >
          <Plus size={16} />
          Add block
        </Button>
      </form>
      {feedback && (
        <p role="status" className="text-sm">
          {feedback}
        </p>
      )}
      {[items, tasks, generate, create, update].map(
        (result, i) =>
          result.error && (
            <p key={i} role="alert" className="text-sm text-destructive">
              {result.error.message}
            </p>
          ),
      )}
      {items.isLoading && <p role="status">Loading week…</p>}
      {items.data && (
        <div className="surface-card divide-y">
          {days.map((date, index) => {
            const blocks = items.data.data.filter((item) => item.date === date);
            return (
              <section
                key={date}
                className={`grid gap-2 p-4 sm:grid-cols-[9rem_1fr] ${date === today ? "bg-secondary/40" : ""}`}
              >
                <h2 className="text-sm font-semibold">
                  {["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"][index]} ·{" "}
                  {shortDay(date)}
                  {date === today && (
                    <span className="block text-xs text-primary">Today</span>
                  )}
                </h2>
                <div className="min-w-0 space-y-3">
                  {!blocks.length && (
                    <p className="text-sm text-muted-foreground">
                      No blocks planned
                    </p>
                  )}
                  {blocks.map((item) => (
                    <div
                      className="flex flex-wrap items-start gap-3 text-sm"
                      key={item.id}
                    >
                      <span className="tabular-nums text-muted-foreground">
                        {item.start_time.slice(0, 5)}–
                        {item.end_time.slice(0, 5)}
                      </span>
                      <div className="min-w-0 flex-1 basis-32 [overflow-wrap:anywhere]">
                        {item.task_id ? (
                          <Link
                            className="font-medium text-primary hover:underline"
                            href={`/tasks?task=${item.task_id}`}
                          >
                            {item.description || "Open task"}
                          </Link>
                        ) : (
                          item.description || "Work block"
                        )}
                        {item.notes && (
                          <p className="mt-1 text-xs text-muted-foreground">
                            {item.notes}
                          </p>
                        )}
                      </div>
                      <Button
                        variant={
                          item.status === "done" ? "secondary" : "outline"
                        }
                        size="sm"
                        disabled={update.isPending}
                        onClick={() => update.mutate(item)}
                      >
                        {item.status === "done" ? "Done · Undo" : "Mark done"}
                      </Button>
                    </div>
                  ))}
                </div>
              </section>
            );
          })}
        </div>
      )}
    </div>
  );
}
