import { useQuery } from "@tanstack/react-query";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { formatDate } from "@/lib/utils/format-date";
import {
  DEFAULT_DUE_THRESHOLDS,
  dueUrgency,
  dueUrgencyLabel,
  dueUrgencyTone,
  type DueUrgencyThresholds,
} from "@/lib/utils/due-urgency";
import { fetchSettings } from "@/features/settings/api";
import { cn } from "@/lib/utils/cn";

export function useDueThresholds(): DueUrgencyThresholds {
  const { data } = useQuery({
    queryKey: ["settings", "flat"],
    queryFn: fetchSettings,
    staleTime: 60_000,
    retry: 0,
  });

  return {
    yellowDays: Number(data?.due_yellow_days ?? DEFAULT_DUE_THRESHOLDS.yellowDays),
    redDays: Number(data?.due_red_days ?? DEFAULT_DUE_THRESHOLDS.redDays),
  };
}

export function DueUrgencyBadge({
  dueDate,
  className,
  showDate = true,
}: {
  dueDate?: string | null;
  className?: string;
  showDate?: boolean;
}) {
  const thresholds = useDueThresholds();
  const urgency = dueUrgency(dueDate, thresholds);
  if (!dueDate || !urgency) {
    return showDate ? (
      <span className={cn("rounded-full bg-muted px-3 py-1 text-xs font-medium", className)}>
        No due date
      </span>
    ) : null;
  }

  const label = showDate
    ? `${dueUrgencyLabel(dueDate, thresholds)} · ${formatDate(dueDate)}`
    : dueUrgencyLabel(dueDate, thresholds);

  return (
    <span className={className}>
      <StatusBadge label={label} tone={dueUrgencyTone(urgency)} />
    </span>
  );
}

export function dueUrgencyBorderClass(
  dueDate: string | null | undefined,
  thresholds: DueUrgencyThresholds
): string {
  const urgency = dueUrgency(dueDate, thresholds);
  if (urgency === "red") return "border-l-4 border-l-destructive";
  if (urgency === "yellow") return "border-l-4 border-l-amber-500";
  if (urgency === "green") return "border-l-4 border-l-emerald-500";
  return "";
}
