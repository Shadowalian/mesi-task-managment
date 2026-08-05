import { formatDateTime } from "@/lib/utils/format-date";
import { cn } from "@/lib/utils/cn";

export interface TimelineItem {
  id: number | string;
  title: string;
  description?: string | null;
  timestamp: string;
  tone?: "default" | "success" | "warning" | "destructive";
}

const toneDot: Record<NonNullable<TimelineItem["tone"]>, string> = {
  default: "bg-primary",
  success: "bg-success",
  warning: "bg-warning",
  destructive: "bg-destructive",
};

export function Timeline({ items, className }: { items: TimelineItem[]; className?: string }) {
  if (items.length === 0) {
    return <p className="text-sm text-muted-foreground">No timeline events yet.</p>;
  }

  return (
    <ol className={cn("relative space-y-0", className)}>
      {items.map((item, idx) => (
        <li key={item.id} className="relative flex gap-4 pb-6 last:pb-0">
          {idx < items.length - 1 && (
            <span className="absolute left-[7px] top-4 h-full w-px bg-border" aria-hidden />
          )}
          <span
            className={cn("relative z-10 mt-1 size-3.5 shrink-0 rounded-full ring-4 ring-background", toneDot[item.tone ?? "default"])}
          />
          <div className="min-w-0 flex-1 space-y-0.5">
            <p className="text-sm font-medium text-foreground">{item.title}</p>
            {item.description && <p className="text-sm text-muted-foreground">{item.description}</p>}
            <p className="text-xs text-muted-foreground">{formatDateTime(item.timestamp)}</p>
          </div>
        </li>
      ))}
    </ol>
  );
}
