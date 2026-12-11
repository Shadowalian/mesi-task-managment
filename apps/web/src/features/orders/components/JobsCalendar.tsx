import { useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import {
  addDays,
  eachDayOfInterval,
  endOfDay,
  endOfMonth,
  endOfWeek,
  format,
  isSameDay,
  isSameMonth,
  isValid,
  parseISO,
  startOfDay,
  startOfMonth,
  startOfWeek,
} from "date-fns";
import { ChevronLeft, ChevronRight, CalendarDays, Clock3 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { cn } from "@/lib/utils/cn";
import { formatDate, formatDateTime } from "@/lib/utils/format-date";
import { ORDER_STATUS_LABELS, ORDER_STATUS_TONE, type OrderStatus } from "@/types/enums";
import { fetchOrders } from "@/features/orders/api";
import type { Order } from "@/types/models";
import { DueUrgencyBadge, dueUrgencyBorderClass, useDueThresholds } from "@/components/feedback/DueUrgencyBadge";

type CalendarMode = "week" | "month";

function toDate(value?: string | null): Date | null {
  if (!value) return null;
  const date = value.length <= 10 ? parseISO(`${value}T12:00:00`) : parseISO(value);
  return isValid(date) ? date : null;
}

function jobStart(order: Order): Date {
  return toDate(order.created_at) ?? new Date();
}

function jobFinish(order: Order): Date | null {
  const promised = toDate(order.promised_at);
  if (promised) return promised;
  const due = toDate(order.due_date);
  return due ? endOfDay(due) : null;
}

function coversDay(order: Order, day: Date): boolean {
  if (order.status === "cancelled") return false;
  const start = startOfDay(jobStart(order));
  const finish = jobFinish(order);
  const end = finish ? startOfDay(finish) : startOfDay(new Date());
  const cursor = startOfDay(day);
  return cursor.getTime() >= start.getTime() && cursor.getTime() <= end.getTime();
}

function startsOnDay(order: Order, day: Date): boolean {
  return isSameDay(jobStart(order), day);
}

function finishesOnDay(order: Order, day: Date): boolean {
  const finish = jobFinish(order);
  return !!finish && isSameDay(finish, day);
}

function JobScheduleCard({
  order,
  compact = false,
}: {
  order: Order;
  compact?: boolean;
}) {
  const thresholds = useDueThresholds();
  const start = jobStart(order);
  const finish = jobFinish(order);

  return (
    <Link
      to={`/orders/${order.id}`}
      className={cn(
        "block rounded-2xl border border-border/80 bg-gradient-to-br from-background to-secondary/50 p-3 transition hover:border-primary/40 hover:shadow-sm",
        dueUrgencyBorderClass(order.due_date, thresholds)
      )}
    >
      <div className="flex items-start justify-between gap-2">
        <div className="min-w-0">
          <p className="truncate text-sm font-semibold">{order.number}</p>
          <p className="truncate text-xs text-muted-foreground">
            {order.customer?.name ?? "Customer"}
            {order.branch?.name ? ` · ${order.branch.name}` : ""}
          </p>
        </div>
        {!compact ? (
          <StatusBadge
            label={ORDER_STATUS_LABELS[order.status]}
            tone={ORDER_STATUS_TONE[order.status as OrderStatus]}
          />
        ) : null}
      </div>

      <div className={cn("mt-2 space-y-1 text-xs", compact && "mt-1.5")}>
        <p className="inline-flex items-center gap-1.5 text-muted-foreground">
          <Clock3 className="size-3.5 shrink-0" />
          <span>
            Started <span className="font-medium text-foreground">{format(start, "h:mm a")}</span>
            <span className="text-muted-foreground"> · {format(start, "dd/MM/yy")}</span>
          </span>
        </p>
        <p className="pl-5 text-muted-foreground">
          Finish by{" "}
          <span className="font-medium text-foreground">
            {finish ? formatDateTime(finish.toISOString()) : "Not set"}
          </span>
        </p>
        {!compact ? (
          <div className="pl-5 pt-0.5">
            <DueUrgencyBadge dueDate={order.due_date} showDate={false} />
          </div>
        ) : null}
      </div>
    </Link>
  );
}

export function JobsCalendar() {
  const thresholds = useDueThresholds();
  const [mode, setMode] = useState<CalendarMode>("week");
  const [weekCursor, setWeekCursor] = useState(() => startOfWeek(new Date(), { weekStartsOn: 1 }));
  const [monthCursor, setMonthCursor] = useState(() => startOfMonth(new Date()));
  const [selected, setSelected] = useState<Date>(() => new Date());

  const ordersQuery = useQuery({
    queryKey: ["calendar", "jobs"],
    queryFn: () => fetchOrders({ per_page: 200 }),
  });

  const orders = useMemo(
    () => (ordersQuery.data?.data ?? []).filter((o) => o.status !== "cancelled"),
    [ordersQuery.data]
  );

  const weekDays = useMemo(
    () => eachDayOfInterval({ start: weekCursor, end: endOfWeek(weekCursor, { weekStartsOn: 1 }) }),
    [weekCursor]
  );

  const monthDays = useMemo(() => {
    const start = startOfWeek(startOfMonth(monthCursor), { weekStartsOn: 1 });
    const end = endOfWeek(endOfMonth(monthCursor), { weekStartsOn: 1 });
    return eachDayOfInterval({ start, end });
  }, [monthCursor]);

  const selectedDayJobs = useMemo(() => {
    return orders
      .filter((order) => coversDay(order, selected))
      .sort((a, b) => {
        const aFinish = jobFinish(a)?.getTime() ?? Number.MAX_SAFE_INTEGER;
        const bFinish = jobFinish(b)?.getTime() ?? Number.MAX_SAFE_INTEGER;
        return aFinish - bFinish || jobStart(a).getTime() - jobStart(b).getTime();
      });
  }, [orders, selected]);

  const weekSchedule = useMemo(() => {
    return orders
      .filter((order) => weekDays.some((day) => coversDay(order, day)))
      .sort((a, b) => {
        const aFinish = jobFinish(a)?.getTime() ?? Number.MAX_SAFE_INTEGER;
        const bFinish = jobFinish(b)?.getTime() ?? Number.MAX_SAFE_INTEGER;
        return aFinish - bFinish || jobStart(a).getTime() - jobStart(b).getTime();
      });
  }, [orders, weekDays]);

  if (ordersQuery.isLoading) {
    return <TableSkeleton rows={6} cols={3} />;
  }

  if (orders.length === 0) {
    return (
      <EmptyState
        icon={CalendarDays}
        title="No jobs scheduled yet"
        description="Create a job with a finish date and time — it will show here from start to deadline."
      />
    );
  }

  return (
    <div className="space-y-5">
      <div className="relative overflow-hidden rounded-3xl border border-border bg-gradient-to-br from-secondary/80 via-card to-accent/20 p-5 sm:p-6">
        <div className="relative flex flex-wrap items-end justify-between gap-4">
          <div>
            <p className="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-muted-foreground">
              Job schedule
            </p>
            <h2 className="font-display text-3xl font-semibold tracking-tight text-foreground sm:text-4xl">
              {mode === "week"
                ? `${format(weekDays[0], "d MMM")} – ${format(weekDays[6], "d MMM yyyy")}`
                : format(monthCursor, "MMMM yyyy")}
            </h2>
            <p className="mt-1 max-w-xl text-sm text-muted-foreground">
              Each job is scheduled from when it started to when it must finish.
            </p>
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <div className="flex rounded-full border border-border bg-background/70 p-1">
              <Button
                type="button"
                size="sm"
                variant={mode === "week" ? "default" : "ghost"}
                className="h-8 rounded-full px-3"
                onClick={() => setMode("week")}
              >
                Week
              </Button>
              <Button
                type="button"
                size="sm"
                variant={mode === "month" ? "default" : "ghost"}
                className="h-8 rounded-full px-3"
                onClick={() => setMode("month")}
              >
                Month
              </Button>
            </div>
            <Button
              variant="outline"
              size="icon"
              className="bg-background/70"
              onClick={() => {
                if (mode === "week") setWeekCursor((d) => addDays(d, -7));
                else setMonthCursor((d) => startOfMonth(addDays(d, -1)));
              }}
            >
              <ChevronLeft className="size-4" />
            </Button>
            <Button
              variant="outline"
              size="sm"
              className="bg-background/70"
              onClick={() => {
                const today = new Date();
                setSelected(today);
                setWeekCursor(startOfWeek(today, { weekStartsOn: 1 }));
                setMonthCursor(startOfMonth(today));
              }}
            >
              Today
            </Button>
            <Button
              variant="outline"
              size="icon"
              className="bg-background/70"
              onClick={() => {
                if (mode === "week") setWeekCursor((d) => addDays(d, 7));
                else setMonthCursor((d) => startOfMonth(addDays(endOfMonth(d), 1)));
              }}
            >
              <ChevronRight className="size-4" />
            </Button>
          </div>
        </div>
      </div>

      {mode === "week" ? (
        <div className="space-y-5">
          <div className="grid gap-3 md:grid-cols-7">
            {weekDays.map((day) => {
              const dayJobs = orders
                .filter((order) => coversDay(order, day))
                .sort(
                  (a, b) =>
                    (jobFinish(a)?.getTime() ?? 0) - (jobFinish(b)?.getTime() ?? 0) ||
                    jobStart(a).getTime() - jobStart(b).getTime()
                );
              const today = isSameDay(day, new Date());
              const isSelected = isSameDay(day, selected);

              return (
                <button
                  key={day.toISOString()}
                  type="button"
                  onClick={() => setSelected(day)}
                  className={cn(
                    "flex min-h-[220px] flex-col rounded-3xl border border-border bg-card p-3 text-left shadow-sm transition",
                    today && "border-primary/40 bg-accent/10",
                    isSelected && "ring-2 ring-primary/45"
                  )}
                >
                  <div className="mb-3 flex items-center justify-between">
                    <div>
                      <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
                        {format(day, "EEE")}
                      </p>
                      <p
                        className={cn(
                          "font-display text-2xl font-semibold",
                          today && "text-primary"
                        )}
                      >
                        {format(day, "d")}
                      </p>
                    </div>
                    <span className="rounded-full bg-secondary px-2 py-0.5 text-[11px] font-semibold tabular-nums">
                      {dayJobs.length}
                    </span>
                  </div>

                  <div className="flex-1 space-y-2 overflow-hidden">
                    {dayJobs.length === 0 ? (
                      <p className="pt-8 text-center text-xs text-muted-foreground">No jobs</p>
                    ) : (
                      dayJobs.slice(0, 4).map((order) => {
                        const finish = jobFinish(order);
                        return (
                          <div
                            key={order.id}
                            className={cn(
                              "rounded-xl border px-2 py-1.5",
                              startsOnDay(order, day) && "border-accent/50 bg-accent/15",
                              finishesOnDay(order, day) && "border-warning/50 bg-warning/15",
                              !startsOnDay(order, day) &&
                                !finishesOnDay(order, day) &&
                                "border-border/70 bg-secondary/40"
                            )}
                          >
                            <p className="truncate text-[11px] font-semibold">{order.number}</p>
                            <p className="truncate text-[10px] text-muted-foreground">
                              {startsOnDay(order, day)
                                ? `Start ${format(jobStart(order), "h:mm a")}`
                                : finishesOnDay(order, day) && finish
                                  ? `Due ${format(finish, "h:mm a")}`
                                  : `${format(jobStart(order), "dd/MM")} → ${
                                      finish ? format(finish, "dd/MM") : "…"
                                    }`}
                            </p>
                          </div>
                        );
                      })
                    )}
                    {dayJobs.length > 4 ? (
                      <p className="text-[10px] text-muted-foreground">+{dayJobs.length - 4} more</p>
                    ) : null}
                  </div>
                </button>
              );
            })}
          </div>

          <section className="rounded-3xl border border-border bg-card p-4 sm:p-5">
            <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
              <div>
                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-muted-foreground">
                  {format(selected, "EEEE")}
                </p>
                <h3 className="font-display text-2xl font-semibold">
                  {format(selected, "d MMMM yyyy")}
                </h3>
                <p className="mt-1 text-sm text-muted-foreground">
                  {selectedDayJobs.length === 0
                    ? "No jobs scheduled across this day."
                    : `${selectedDayJobs.length} job${selectedDayJobs.length === 1 ? "" : "s"} on the schedule`}
                </p>
              </div>
            </div>

            {selectedDayJobs.length === 0 ? (
              <div className="rounded-2xl border border-dashed border-border bg-muted/30 px-4 py-10 text-center">
                <CalendarDays className="mx-auto mb-2 size-8 text-muted-foreground/70" />
                <p className="text-sm text-muted-foreground">Pick another day or create a job with a finish time.</p>
              </div>
            ) : (
              <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                {selectedDayJobs.map((order) => (
                  <JobScheduleCard key={order.id} order={order} />
                ))}
              </div>
            )}
          </section>

          <section className="rounded-3xl border border-border bg-card p-4 sm:p-5">
            <h3 className="mb-3 font-display text-xl font-semibold">This week’s timeline</h3>
            <div className="space-y-2">
              {weekSchedule.map((order) => {
                const start = jobStart(order);
                const finish = jobFinish(order);
                return (
                  <Link
                    key={order.id}
                    to={`/orders/${order.id}`}
                    className={cn(
                      "flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border px-4 py-3 transition hover:border-primary/35",
                      dueUrgencyBorderClass(order.due_date, thresholds)
                    )}
                  >
                    <div className="min-w-0">
                      <p className="truncate text-sm font-semibold">
                        {order.number}
                        <span className="ml-2 font-normal text-muted-foreground">
                          {order.customer?.name}
                        </span>
                      </p>
                      <p className="text-xs text-muted-foreground">
                        {formatDateTime(start.toISOString())}
                        {" → "}
                        {finish ? formatDateTime(finish.toISOString()) : "No finish time"}
                      </p>
                    </div>
                    <StatusBadge
                      label={ORDER_STATUS_LABELS[order.status]}
                      tone={ORDER_STATUS_TONE[order.status as OrderStatus]}
                    />
                  </Link>
                );
              })}
            </div>
          </section>
        </div>
      ) : (
        <div className="grid gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(280px,0.9fr)]">
          <div className="overflow-hidden rounded-3xl border border-border bg-card">
            <div className="grid grid-cols-7 border-b border-border bg-secondary/40 text-center text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
              {["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"].map((d) => (
                <div key={d} className="px-2 py-3">
                  {d}
                </div>
              ))}
            </div>
            <div className="grid grid-cols-7 auto-rows-[minmax(104px,1fr)]">
              {monthDays.map((day) => {
                const dayJobs = orders.filter((order) => coversDay(order, day));
                const inMonth = isSameMonth(day, monthCursor);
                const today = isSameDay(day, new Date());
                const isSelected = isSameDay(day, selected);

                return (
                  <button
                    key={day.toISOString()}
                    type="button"
                    onClick={() => {
                      setSelected(day);
                      setWeekCursor(startOfWeek(day, { weekStartsOn: 1 }));
                    }}
                    className={cn(
                      "min-h-[104px] border-b border-r border-border p-2 text-left transition hover:bg-secondary/50",
                      !inMonth && "bg-muted/20 text-muted-foreground",
                      today && "bg-accent/15",
                      isSelected && "ring-2 ring-inset ring-primary/45"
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
                      {dayJobs.length > 0 ? (
                        <span className="text-[10px] font-semibold tabular-nums text-muted-foreground">
                          {dayJobs.length}
                        </span>
                      ) : null}
                    </div>
                    <div className="space-y-1">
                      {dayJobs.slice(0, 3).map((order) => (
                        <div
                          key={order.id}
                          className={cn(
                            "truncate rounded-md px-1.5 py-0.5 text-[10px] font-medium",
                            startsOnDay(order, day) && "bg-accent/25",
                            finishesOnDay(order, day) && "bg-warning/25",
                            !startsOnDay(order, day) &&
                              !finishesOnDay(order, day) &&
                              "bg-secondary/70"
                          )}
                          title={`${order.number} · ${format(jobStart(order), "h:mm a")} → ${
                            jobFinish(order) ? formatDate(jobFinish(order)!.toISOString()) : "—"
                          }`}
                        >
                          {order.number}
                        </div>
                      ))}
                      {dayJobs.length > 3 ? (
                        <p className="text-[10px] text-muted-foreground">+{dayJobs.length - 3}</p>
                      ) : null}
                    </div>
                  </button>
                );
              })}
            </div>
          </div>

          <aside className="rounded-3xl border border-border bg-card p-4 sm:p-5">
            <p className="text-xs font-semibold uppercase tracking-[0.16em] text-muted-foreground">
              {format(selected, "EEEE")}
            </p>
            <h3 className="mb-1 font-display text-2xl font-semibold">
              {format(selected, "d MMMM yyyy")}
            </h3>
            <p className="mb-4 text-sm text-muted-foreground">
              {selectedDayJobs.length} scheduled job{selectedDayJobs.length === 1 ? "" : "s"}
            </p>
            <div className="space-y-3">
              {selectedDayJobs.length === 0 ? (
                <p className="rounded-2xl border border-dashed border-border px-3 py-8 text-center text-sm text-muted-foreground">
                  Nothing scheduled on this day.
                </p>
              ) : (
                selectedDayJobs.map((order) => (
                  <JobScheduleCard key={order.id} order={order} compact />
                ))
              )}
            </div>
            <Button
              className="mt-4 w-full"
              variant="outline"
              onClick={() => setMode("week")}
            >
              Open week schedule
            </Button>
          </aside>
        </div>
      )}
    </div>
  );
}
