import { useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import {
  addDays,
  eachDayOfInterval,
  endOfMonth,
  endOfWeek,
  format,
  isSameDay,
  isSameMonth,
  startOfMonth,
  startOfWeek,
} from "date-fns";
import { ChevronLeft, ChevronRight, CalendarDays } from "lucide-react";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { cn } from "@/lib/utils/cn";
import { useAuth } from "@/lib/auth/AuthContext";
import { ORDER_STATUS_LABELS, ORDER_STATUS_TONE } from "@/types/enums";
import { fetchOrders } from "@/features/orders/api";
import type { Order } from "@/types/models";

const TONE_DOT: Record<string, string> = {
  muted: "bg-slate-400",
  gold: "bg-primary",
  aqua: "bg-accent",
  success: "bg-success",
  warning: "bg-warning",
  destructive: "bg-destructive",
};

export function CalendarPage() {
  const { user } = useAuth();
  const [cursor, setCursor] = useState(() => startOfMonth(new Date()));
  const isBoss = user?.roles?.includes("super_admin") || user?.roles?.includes("manager");

  const ordersQuery = useQuery({
    queryKey: ["calendar", "jobs", user?.branch_id, isBoss],
    queryFn: () =>
      fetchOrders({
        per_page: 100,
        ...(isBoss ? {} : user?.branch_id ? { branch_id: user.branch_id } : {}),
      }),
  });

  const jobs = useMemo(() => {
    const list = ordersQuery.data?.data ?? [];
    return list.filter((o) => o.due_date && !["cancelled", "completed"].includes(o.status));
  }, [ordersQuery.data]);

  const days = useMemo(() => {
    const start = startOfWeek(startOfMonth(cursor), { weekStartsOn: 1 });
    const end = endOfWeek(endOfMonth(cursor), { weekStartsOn: 1 });
    return eachDayOfInterval({ start, end });
  }, [cursor]);

  const jobsByDay = useMemo(() => {
    const map = new Map<string, Order[]>();
    for (const job of jobs) {
      const key = format(new Date(job.due_date!), "yyyy-MM-dd");
      if (!map.has(key)) map.set(key, []);
      map.get(key)!.push(job);
    }
    return map;
  }, [jobs]);

  return (
    <PageContainer className="max-w-6xl">
      <PageHeader
        title="Job calendar"
        description={
          isBoss
            ? "All branch jobs in one creative calendar."
            : "Only your branch jobs, with clear due dates."
        }
        actions={
          <div className="flex items-center gap-2">
            <Button variant="outline" size="icon" onClick={() => setCursor((d) => startOfMonth(addDays(d, -1)))}>
              <ChevronLeft className="size-4" />
            </Button>
            <Button variant="outline" size="sm" onClick={() => setCursor(startOfMonth(new Date()))}>
              Today
            </Button>
            <Button variant="outline" size="icon" onClick={() => setCursor((d) => startOfMonth(addDays(endOfMonth(d), 1)))}>
              <ChevronRight className="size-4" />
            </Button>
          </div>
        }
      />

      <div className="mb-4 flex items-end justify-between gap-4">
        <h2 className="font-display text-3xl font-semibold text-foreground">{format(cursor, "MMMM yyyy")}</h2>
        <p className="text-sm text-muted-foreground">{jobs.length} active jobs</p>
      </div>

      {ordersQuery.isLoading ? (
        <TableSkeleton rows={6} cols={3} />
      ) : jobs.length === 0 ? (
        <EmptyState icon={CalendarDays} title="No jobs on the calendar yet" description="Create a job with a due date to see it here." />
      ) : (
        <div className="overflow-hidden rounded-2xl border border-border bg-card card-shadow">
          <div className="grid grid-cols-7 border-b border-border bg-secondary/50 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">
            {["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"].map((d) => (
              <div key={d} className="px-2 py-3">
                {d}
              </div>
            ))}
          </div>
          <div className="grid grid-cols-7 auto-rows-[minmax(110px,1fr)]">
            {days.map((day) => {
              const key = format(day, "yyyy-MM-dd");
              const dayJobs = jobsByDay.get(key) ?? [];
              const inMonth = isSameMonth(day, cursor);
              const today = isSameDay(day, new Date());

              return (
                <div
                  key={key}
                  className={cn(
                    "min-h-[110px] border-b border-r border-border p-2",
                    !inMonth && "bg-muted/30 text-muted-foreground",
                    today && "bg-accent/20"
                  )}
                >
                  <div className="mb-2 flex items-center justify-between">
                    <span
                      className={cn(
                        "inline-flex size-7 items-center justify-center rounded-full text-xs font-semibold",
                        today && "bg-primary text-primary-foreground"
                      )}
                    >
                      {format(day, "d")}
                    </span>
                    {dayJobs.length > 0 && (
                      <span className="text-[10px] font-medium text-muted-foreground">{dayJobs.length}</span>
                    )}
                  </div>
                  <div className="space-y-1">
                    {dayJobs.slice(0, 3).map((job) => (
                      <Link
                        key={job.id}
                        to={`/orders/${job.id}`}
                        className="block rounded-lg border border-border/70 bg-background/90 px-2 py-1.5 transition hover:border-primary/40 hover:bg-secondary"
                      >
                        <div className="flex items-center gap-1.5">
                          <span className={cn("size-1.5 rounded-full", TONE_DOT[ORDER_STATUS_TONE[job.status]] ?? "bg-slate-400")} />
                          <span className="truncate text-[11px] font-semibold text-foreground">{job.number}</span>
                        </div>
                        <p className="truncate pl-3 text-[10px] text-muted-foreground">
                          {job.customer?.name ?? "Customer"} · {ORDER_STATUS_LABELS[job.status]}
                        </p>
                      </Link>
                    ))}
                    {dayJobs.length > 3 && (
                      <p className="pl-1 text-[10px] text-muted-foreground">+{dayJobs.length - 3} more</p>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      )}
    </PageContainer>
  );
}
