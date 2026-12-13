"use client";

import { useState } from "react";
import type { Task, TaskStatus } from "@/types/work";

const COLUMNS: { status: TaskStatus; label: string }[] = [
  { status: "not_started", label: "Not started" },
  { status: "in_progress", label: "In progress" },
  { status: "blocked", label: "Blocked" },
  { status: "to_verify", label: "To verify" },
  { status: "done", label: "Done" },
  { status: "n_a", label: "N/A" },
];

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
    <div className="flex gap-3 overflow-x-auto pb-2">
      {COLUMNS.map((column) => {
        const items = tasks.filter((task) => task.status === column.status);
        const isOver = overStatus === column.status;

        return (
          <div
            key={column.status}
            className={`flex w-64 shrink-0 flex-col rounded-lg border bg-muted/20 ${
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
              if (!task || task.status === column.status) return;
              onMove(taskId, column.status);
            }}
          >
            <div className="flex items-center justify-between border-b border-border px-3 py-2">
              <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                {column.label}
              </p>
              <span className="text-xs text-muted-foreground">{items.length}</span>
            </div>
            <div className="flex min-h-[16rem] flex-col gap-2 p-2">
              {items.map((task) => (
                <button
                  key={task.id}
                  type="button"
                  draggable={!busy}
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
                  className={`cursor-grab rounded-md border bg-card p-3 text-left shadow-sm transition-colors active:cursor-grabbing ${
                    selectedId === task.id
                      ? "border-primary/50 bg-primary/[0.06]"
                      : "border-border hover:border-primary/30"
                  } ${draggingId === task.id ? "opacity-60" : ""}`}
                >
                  <p className="text-sm font-medium leading-snug">{task.title}</p>
                  <p className="mt-1 text-[11px] text-muted-foreground">
                    Due {task.due_date}
                    {task.priority ? ` · ${task.priority}` : ""}
                  </p>
                </button>
              ))}
              {items.length === 0 ? (
                <p className="px-1 py-6 text-center text-xs text-muted-foreground">
                  Drop tasks here
                </p>
              ) : null}
            </div>
          </div>
        );
      })}
    </div>
  );
}
