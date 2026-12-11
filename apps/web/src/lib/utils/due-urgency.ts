import type { StatusBadgeTone } from "@/types/enums";

export type DueUrgency = "green" | "yellow" | "red";

export type DueUrgencyThresholds = {
  yellowDays: number;
  redDays: number;
};

export const DEFAULT_DUE_THRESHOLDS: DueUrgencyThresholds = {
  yellowDays: 3,
  redDays: 1,
};

/** Calendar days from today until due (negative = overdue). */
export function daysUntilDue(dueDate: string | null | undefined, now = new Date()): number | null {
  if (!dueDate) return null;
  const due = new Date(dueDate);
  if (Number.isNaN(due.getTime())) return null;
  const start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  const end = new Date(due.getFullYear(), due.getMonth(), due.getDate());
  return Math.round((end.getTime() - start.getTime()) / 86_400_000);
}

export function dueUrgency(
  dueDate: string | null | undefined,
  thresholds: DueUrgencyThresholds = DEFAULT_DUE_THRESHOLDS,
  now = new Date()
): DueUrgency | null {
  const daysLeft = daysUntilDue(dueDate, now);
  if (daysLeft === null) return null;

  const yellow = Math.max(thresholds.yellowDays, thresholds.redDays);
  const red = Math.max(0, thresholds.redDays);

  if (daysLeft <= red) return "red";
  if (daysLeft <= yellow) return "yellow";
  return "green";
}

export function dueUrgencyTone(urgency: DueUrgency | null): StatusBadgeTone {
  if (urgency === "red") return "destructive";
  if (urgency === "yellow") return "warning";
  if (urgency === "green") return "success";
  return "default";
}

export function dueUrgencyLabel(
  dueDate: string | null | undefined,
  // Kept for call-site compatibility; the label wording doesn't depend on thresholds.
  // eslint-disable-next-line @typescript-eslint/no-unused-vars
  thresholds: DueUrgencyThresholds = DEFAULT_DUE_THRESHOLDS,
  now = new Date()
): string {
  const daysLeft = daysUntilDue(dueDate, now);
  if (daysLeft === null) return "No due date";
  if (daysLeft < 0) return `${Math.abs(daysLeft)}d overdue`;
  if (daysLeft === 0) return "Due today";
  if (daysLeft === 1) return "Due tomorrow";
  return `Due in ${daysLeft}d`;
}
