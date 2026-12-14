import { allPages } from "@/lib/api";
import { localDay, monday, shiftDay } from "@/lib/work-dates";
import type { Task, TaskStatus, ScheduleItem } from "@/types/work";

export const columns: { status: TaskStatus; label: string; dot: string }[] = [
  { status: "not_started", label: "Not started", dot: "bg-slate-400" },
  { status: "in_progress", label: "In progress", dot: "bg-sky-600" },
  { status: "blocked", label: "Blocked", dot: "bg-rose-600" },
  { status: "to_verify", label: "To verify", dot: "bg-amber-500" },
  { status: "done", label: "Done", dot: "bg-emerald-600" },
  { status: "n_a", label: "N/A", dot: "bg-slate-400" },
];

export const taskQuery = {
  queryKey: ["tasks", "all"],
  queryFn: ({ signal }: { signal: AbortSignal }) =>
    allPages<Task>("/api/v1/tasks?per_page=100", signal),
};

export function scheduleQuery(userId: number | undefined, week: string) {
  return {
    queryKey: ["schedule-items", userId, week],
    enabled: Boolean(userId),
    queryFn: ({ signal }: { signal: AbortSignal }) =>
      allPages<ScheduleItem>(
        `/api/v1/schedule-items?user_id=${userId}&week_start=${week}`,
        signal,
      ),
  };
}

export function openTask(task: Task) {
  return task.status !== "done" && task.status !== "n_a";
}

export const dueOptions = {
  overdue: "Overdue",
  today: "Due today",
  week: "Due this week",
  upcoming: "Next 7 days",
};

export function matchesDue(task: Task, filter: string, today = localDay()) {
  if (!filter) return true;
  if (!openTask(task) || !task.due_date) return false;
  switch (filter) {
    case "overdue":
      return task.due_date < today;
    case "today":
      return task.due_date === today;
    case "week":
      return (
        task.due_date >= today && task.due_date <= shiftDay(monday(today), 6)
      );
    case "upcoming":
      return task.due_date >= today && task.due_date <= shiftDay(today, 6);
    default:
      return true;
  }
}

export function byDueDate(a: Task, b: Task) {
  return (
    (a.due_date || "9999").localeCompare(b.due_date || "9999") || a.id - b.id
  );
}
