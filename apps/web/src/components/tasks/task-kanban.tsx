"use client";

import { useState } from "react";
import { CalendarDays, UserRound } from "lucide-react";
import { columns, matchesDue } from "@/lib/tasks";
import { shortDay } from "@/lib/work-dates";
import type { Task, TaskStatus } from "@/types/work";

export function TaskKanban({
  tasks,
  selectedId,
  onSelect,
  onMove,
  busy,
}: {
  tasks: Task[];
  selectedId: number | null;
  onSelect: (id: number) => void;
  onMove: (taskId: number, status: TaskStatus) => void;
  busy?: boolean;
}) {
  const [draggingId, setDraggingId] = useState<number | null>(null);
  const [overStatus, setOverStatus] = useState<TaskStatus | null>(null);

  return (
    <div
      className="flex flex-col gap-3 pb-3 sm:flex-row sm:overflow-x-auto xl:grid xl:grid-cols-6"
      role="region"
      aria-label="Task board"
      tabIndex={0}
    >
      {columns.map((column) => {
        const items = tasks.filter((task) => task.status === column.status);
        const isOver = overStatus === column.status;

        return (
          <div
            key={column.status}
            className={`${items.length || draggingId ? "flex" : "hidden sm:flex"} w-full min-w-0 shrink-0 flex-col rounded-lg border bg-muted/50 sm:w-56 xl:w-auto ${
              isOver ? "border-primary/50 bg-primary/[0.04]" : "border-border"
            }`}
            onDragOver={(event) => {
              event.preventDefault();
              setOverStatus(column.status);
            }}
            onDragLeave={() => {
              setOverStatus((current) =>
                current === column.status ? null : current,
              );
            }}
            onDrop={(event) => {
              event.preventDefault();
              const raw =
                event.dataTransfer.getData("text/task-id") ||
                String(draggingId ?? "");
              const taskId = Number(raw);
              setOverStatus(null);
              setDraggingId(null);
              if (!taskId || busy) return;
              const task = tasks.find((item) => item.id === taskId);
              if (!task?.can_update || task.status === column.status) return;
              onMove(taskId, column.status);
            }}
          >
            <div className="flex items-center justify-between border-b border-border px-3 py-2">
              <p className="flex items-center gap-2 text-sm font-semibold">
                <span className={`h-2 w-2 rounded-full ${column.dot}`} />
                {column.label}
              </p>
              <span className="rounded bg-card px-2 py-0.5 text-xs font-semibold tabular-nums">
                {items.length}
              </span>
            </div>
            <div className="flex flex-col gap-2 p-2 sm:min-h-[16rem]">
              {items.map((task) => (
                <button
                  key={task.id}
                  type="button"
                  draggable={!busy && !!task.can_update}
                  onDragStart={(event) => {
                    setDraggingId(task.id);
                    event.dataTransfer.setData("text/task-id", String(task.id));
                    event.dataTransfer.effectAllowed = "move";
                  }}
                  onDragEnd={() => {
                    setDraggingId(null);
                    setOverStatus(null);
                  }}
                  onClick={() => onSelect(task.id)}
                  className={`rounded-md border bg-card p-3 text-left shadow-sm transition-colors hover:border-primary ${task.can_update ? "active:cursor-grabbing" : ""} ${
                    selectedId === task.id
                      ? "border-primary/50 bg-primary/[0.06]"
                      : "border-border hover:border-primary/30"
                  } ${draggingId === task.id ? "opacity-60" : ""}`}
                >
                  <span className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                    <span className="truncate">
                      {task.ref || `#${task.id}`}
                    </span>
                    <span
                      className={`rounded px-1.5 py-0.5 capitalize ${task.priority === "high" ? "bg-orange-50 text-orange-900" : "bg-muted/60"}`}
                    >
                      {task.priority}
                    </span>
                  </span>
                  <span className="my-2 block text-sm font-semibold leading-snug [overflow-wrap:anywhere]">
                    {task.title}
                  </span>
                  <span className="flex items-center gap-1.5 text-xs text-muted-foreground">
                    <UserRound size={13} />
                    <span className="truncate">
                      {task.assignee_name || "Unassigned"}
                    </span>
                  </span>
                  <span
                    className={`mt-2 flex items-center gap-1.5 text-xs ${matchesDue(task, "overdue") ? "font-semibold text-red-700" : "text-muted-foreground"}`}
                  >
                    <CalendarDays size={13} />
                    {matchesDue(task, "overdue") ? "Overdue" : "Due"}{" "}
                    {shortDay(task.due_date)}
                  </span>
                </button>
              ))}
              {items.length === 0 ? (
                <p className="px-1 py-6 text-center text-xs text-muted-foreground">
                  {draggingId ? "Drop here" : "No tasks"}
                </p>
              ) : null}
            </div>
          </div>
        );
      })}
    </div>
  );
}
