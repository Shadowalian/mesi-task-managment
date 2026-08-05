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
  parseISO,
  startOfMonth,
  startOfWeek,
} from "date-fns";
import {
  ChevronLeft,
  ChevronRight,
  CalendarDays,
  PlayCircle,
  Flag,
  CheckCircle2,
  X,
} from "lucide-react";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { cn } from "@/lib/utils/cn";
import { useAuth } from "@/lib/auth/AuthContext";
import { ORDER_STATUS_LABELS, ORDER_STATUS_TONE, type OrderStatus } from "@/types/enums";
import { fetchOrders } from "@/features/orders/api";
import type { Order } from "@/types/models";
import { DueUrgencyBadge, dueUrgencyBorderClass, useDueThresholds } from "@/components/feedback/DueUrgencyBadge";
import { dueUrgency } from "@/lib/utils/due-urgency";

type DayEventKind = "started" | "due" | "finished";

type DayEvent = {
  kind: DayEventKind;
  order: Order;
};

const KIND_META: Record<
  DayEventKind,
  { label: string; hint: string; icon: typeof PlayCircle; chip: string; dot: string }
> = {
  started: {
    label: "Started",
    hint: "Jobs that began this day",
    icon: PlayCircle,
    chip: "bg-accent/30 text-accent-foreground border-accent/40",
    dot: "bg-accent",
  },
  due: {
    label: "Due",
    hint: "Promised for this day",
    icon: Flag,
    chip: "bg-warning/20 text-foreground border-warning/40",
    dot: "bg-warning",
  },
  finished: {
    label: "Finished",
    hint: "Delivered or completed this day",
    icon: CheckCircle2,
    chip: "bg-success/15 text-foreground border-success/35",
    dot: "bg-success",
  },
};

function dayKey(value: string | Date) {
  if (typeof value === "string") {
    // date-only (due_date) vs datetime
    return value.length <= 10 ? value.slice(0, 10) : format(parseISO(value), "yyyy-MM-dd");
  }
  return format(value, "yyyy-MM-dd");
}

function eventsForDay(orders: Order[], key: string): DayEvent[] {
  const events: DayEvent[] = [];
  const seen = new Set<string>();

  const push = (kind: DayEventKind, order: Order) => {
    const id = `${kind}-${order.id}`;
    if (seen.has(id)) return;
    seen.add(id);
    events.push({ kind, order });
  };

  for (const order of orders) {
    if (order.status === "cancelled") continue;

    if (order.created_at && dayKey(order.created_at) === key) {
      push("started", order);
    }
    if (order.due_date && dayKey(order.due_date) === key) {
      push("due", order);
    }
    const finishedAt = order.delivered_at || order.completed_at;
    if (finishedAt && dayKey(finishedAt) === key) {
      push("finished", order);
    }
  }

  return events.sort((a, b) => {
    const rank = { started: 0, due: 1, finished: 2 };
    return rank[a.kind] - rank[b.kind] || a.order.number.localeCompare(b.order.number);
  });
}

function dayPulse(events: DayEvent[]) {
  const started = events.filter((e) => e.kind === "started").length;
  const due = events.filter((e) => e.kind === "due").length;
  const finished = events.filter((e) => e.kind === "finished").length;
  return { started, due, finished, total: events.length };
}

export function JobsCalendar() {
  const { user } = useAuth();
  const thresholds = useDueThresholds();
  const [cursor, setCursor] = useState(() => startOfMonth(new Date()));
  const [selected, setSelected] = useState<Date>(() => new Date());
  const isBoss = user?.roles?.includes("super_admin") || user?.roles?.includes("manager");

  const ordersQuery = useQuery({
    queryKey: ["calendar", "jobs", user?.branch_id, user?.branch_ids, isBoss],
    queryFn: () =>
      fetchOrders({
        per_page: 200,
        ...(isBoss ? {} : user?.branch_id ? { branch_id: user.branch_id } : {}),
      }),
  });

  const orders = useMemo(
    () => (ordersQuery.data?.data ?? []).filter((o) => o.status !== "cancelled"),
    [ordersQuery.data]
  );

  const days = useMemo(() => {
    const start = startOfWeek(startOfMonth(cursor), { weekStartsOn: 1 });
    const end = endOfWeek(endOfMonth(cursor), { weekStartsOn: 1 });
    return eachDayOfInterval({ start, end });
  }, [cursor]);

  const eventsByDay = useMemo(() => {
    const map = new Map<string, DayEvent[]>();
    for (const day of days) {
      const key = format(day, "yyyy-MM-dd");
      map.set(key, eventsForDay(orders, key));
    }
    return map;
  }, [days, orders]);

  const selectedKey = format(selected, "yyyy-MM-dd");
  const selectedEvents = eventsByDay.get(selectedKey) ?? [];
  const grouped = useMemo(() => {
    const groups: Record<DayEventKind, DayEvent[]> = {
      started: [],
      due: [],
      finished: [],
    };
    for (const event of selectedEvents) groups[event.kind].push(event);
    return groups;
  }, [selectedEvents]);

  const monthStats = useMemo(() => {
    let started = 0;
    let due = 0;
    let finished = 0;
    for (const events of eventsByDay.values()) {
      const p = dayPulse(events);
      started += p.started;
      due += p.due;
      finished += p.finished;
    }
    return { started, due, finished };
  }, [eventsByDay]);

  return (
    <div className="space-y-5">
      <div className="relative overflow-hidden rounded-3xl border border-border bg-gradient-to-br from-secondary/80 via-card to-accent/20 p-5 sm:p-6">
        <div
          className="pointer-events-none absolute -right-16 -top-20 size-56 rounded-full bg-primary/10 blur-3xl"
          aria-hidden
        />
        <div
          className="pointer-events-none absolute -bottom-24 left-10 size-48 rounded-full bg-accent/30 blur-3xl"
          aria-hidden
        />
        <div className="relative flex flex-wrap items-end justify-between gap-4">
          <div>
            <p className="mb-1 text-xs font-semibold uppercase tracking-[0.18em] text-muted-foreground">
              Work calendar
            </p>
            <h2 className="font-display text-3xl font-semibold tracking-tight text-foreground sm:text-4xl">
              {format(cursor, "MMMM yyyy")}
            </h2>
            <p className="mt-1 max-w-xl text-sm text-muted-foreground">
              Click any day to see what started, what’s due, and what finished.
            </p>
          </div>
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              size="icon"
              className="bg-background/70"
              onClick={() => setCursor((d) => startOfMonth(addDays(d, -1)))}
            >
              <ChevronLeft className="size-4" />
            </Button>
            <Button
              variant="outline"
              size="sm"
              className="bg-background/70"
              onClick={() => {
                const today = new Date();
                setCursor(startOfMonth(today));
                setSelected(today);
              }}
            >
              Today
            </Button>
            <Button
              variant="outline"
              size="icon"
              className="bg-background/70"
              onClick={() => setCursor((d) => startOfMonth(addDays(endOfMonth(d), 1)))}
            >
              <ChevronRight className="size-4" />
            </Button>
          </div>
        </div>

        <div className="relative mt-5 grid grid-cols-3 gap-3 sm:max-w-md">
          {[
            { label: "Started", value: monthStats.started, tone: "bg-accent/40" },
            { label: "Due", value: monthStats.due, tone: "bg-warning/30" },
            { label: "Finished", value: monthStats.finished, tone: "bg-success/25" },
          ].map((stat) => (
            <div
              key={stat.label}
              className="rounded-2xl border border-border/70 bg-background/60 px-3 py-2 backdrop-blur"
            >
              <div className="mb-1 flex items-center gap-1.5">
                <span className={cn("size-2 rounded-full", stat.tone)} />
                <span className="text-[11px] font-medium text-muted-foreground">{stat.label}</span>
              </div>
              <p className="font-display text-2xl font-semibold tabular-nums">{stat.value}</p>
            </div>
          ))}
        </div>
      </div>

      {ordersQuery.isLoading ? (
        <TableSkeleton rows={6} cols={3} />
      ) : orders.length === 0 ? (
        <EmptyState
          icon={CalendarDays}
          title="No jobs yet"
          description="Create a job and it will show up here by start, due, and finish dates."
        />
      ) : (
        <div className="grid gap-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(280px,0.9fr)]">
          <div className="overflow-hidden rounded-3xl border border-border bg-card shadow-[0_18px_50px_-28px_rgba(20,60,45,0.35)]">
            <div className="grid grid-cols-7 border-b border-border bg-secondary/40 text-center text-[11px] font-semibold uppercase tracking-[0.14em] text-muted-foreground">
              {["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"].map((d) => (
                <div key={d} className="px-2 py-3">
                  {d}
                </div>
              ))}
            </div>
            <div className="grid grid-cols-7 auto-rows-[minmax(96px,1fr)]">
              {days.map((day) => {
                const key = format(day, "yyyy-MM-dd");
                const events = eventsByDay.get(key) ?? [];
                const pulse = dayPulse(events);
                const inMonth = isSameMonth(day, cursor);
                const today = isSameDay(day, new Date());
                const isSelected = isSameDay(day, selected);
                const intensity = Math.min(pulse.total, 6);

                return (
                  <button
                    key={key}
                    type="button"
                    onClick={() => setSelected(day)}
                    className={cn(
                      "group relative min-h-[96px] border-b border-r border-border p-2 text-left transition",
                      !inMonth && "bg-muted/25 text-muted-foreground",
                      today && !isSelected && "bg-accent/15",
                      isSelected && "bg-primary/10 ring-2 ring-inset ring-primary/50",
                      "hover:bg-secondary/60"
                    )}
                  >
                    <div className="mb-2 flex items-center justify-between">
                      <span
                        className={cn(
                          "inline-flex size-7 items-center justify-center rounded-full text-xs font-semibold transition",
                          today && "bg-primary text-primary-foreground",
                          isSelected && !today && "bg-foreground text-background"
                        )}
                      >
                        {format(day, "d")}
                      </span>
                      {pulse.total > 0 && (
                        <span className="text-[10px] font-semibold tabular-nums text-muted-foreground">
                          {pulse.total}
                        </span>
                      )}
                    </div>

                    {pulse.total > 0 ? (
                      <div className="space-y-1.5">
                        <div className="flex flex-wrap gap-1">
                          {pulse.started > 0 && (
                            <span className="size-1.5 rounded-full bg-accent" title="Started" />
                          )}
                          {pulse.due > 0 && (
                            <span
                              className={cn(
                                "size-1.5 rounded-full",
                                events.some(
                                  (e) => e.kind === "due" && dueUrgency(e.order.due_date, thresholds) === "red"
                                )
                                  ? "bg-destructive"
                                  : events.some(
                                        (e) =>
                                          e.kind === "due" &&
                                          dueUrgency(e.order.due_date, thresholds) === "yellow"
                                      )
                                    ? "bg-warning"
                                    : "bg-success"
                              )}
                              title="Due"
                            />
                          )}
                          {pulse.finished > 0 && (
                            <span className="size-1.5 rounded-full bg-success" title="Finished" />
                          )}
                        </div>
                        <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                          <div
                            className="h-full rounded-full bg-gradient-to-r from-accent via-warning to-success transition-all"
                            style={{ width: `${Math.max(18, intensity * 16)}%` }}
                          />
                        </div>
                        <p className="truncate text-[10px] text-muted-foreground opacity-0 transition group-hover:opacity-100">
                          {events[0]?.order.number}
                          {pulse.total > 1 ? ` +${pulse.total - 1}` : ""}
                        </p>
                      </div>
                    ) : (
                      <div className="mt-4 h-px w-6 bg-border/80 opacity-40" />
                    )}
                  </button>
                );
              })}
            </div>
          </div>

          <aside className="rounded-3xl border border-border bg-card p-4 shadow-[0_18px_50px_-28px_rgba(20,60,45,0.35)] sm:p-5">
            <div className="mb-4 flex items-start justify-between gap-3">
              <div>
                <p className="text-xs font-semibold uppercase tracking-[0.16em] text-muted-foreground">
                  {format(selected, "EEEE")}
                </p>
                <h3 className="font-display text-2xl font-semibold text-foreground">
                  {format(selected, "d MMMM yyyy")}
                </h3>
                <p className="mt-1 text-sm text-muted-foreground">
                  {selectedEvents.length === 0
                    ? "Quiet day — nothing landed on this date."
                    : `${selectedEvents.length} job moment${selectedEvents.length === 1 ? "" : "s"}`}
                </p>
              </div>
              {isSameDay(selected, new Date()) ? null : (
                <Button
                  variant="ghost"
                  size="icon"
                  className="shrink-0"
                  onClick={() => setSelected(new Date())}
                  aria-label="Clear selection to today"
                >
                  <X className="size-4" />
                </Button>
              )}
            </div>

            {selectedEvents.length === 0 ? (
              <div className="rounded-2xl border border-dashed border-border bg-muted/30 px-4 py-10 text-center">
                <CalendarDays className="mx-auto mb-2 size-8 text-muted-foreground/70" />
                <p className="text-sm text-muted-foreground">No starts, dues, or finishes on this day.</p>
              </div>
            ) : (
              <div className="space-y-5">
                {(["started", "due", "finished"] as DayEventKind[]).map((kind) => {
                  const items = grouped[kind];
                  if (!items.length) return null;
                  const meta = KIND_META[kind];
                  const Icon = meta.icon;
                  return (
                    <section key={kind}>
                      <div className="mb-2 flex items-center gap-2">
                        <span className={cn("rounded-full border px-2 py-0.5 text-[11px] font-semibold", meta.chip)}>
                          <span className="inline-flex items-center gap-1">
                            <Icon className="size-3" />
                            {meta.label}
                          </span>
                        </span>
                        <span className="text-[11px] text-muted-foreground">{meta.hint}</span>
                      </div>
                      <ul className="space-y-2">
                        {items.map(({ order }) => (
                          <li key={`${kind}-${order.id}`}>
                            <Link
                              to={`/orders/${order.id}`}
                              className={cn(
                                "block rounded-2xl border border-border/80 bg-gradient-to-br from-background to-secondary/40 px-3 py-2.5 transition hover:border-primary/35 hover:shadow-sm",
                                kind === "due" ? dueUrgencyBorderClass(order.due_date, thresholds) : ""
                              )}
                            >
                              <div className="flex items-start justify-between gap-2">
                                <div className="min-w-0">
                                  <div className="flex items-center gap-2">
                                    <span className={cn("size-1.5 shrink-0 rounded-full", meta.dot)} />
                                    <p className="truncate text-sm font-semibold">{order.number}</p>
                                  </div>
                                  <p className="truncate pl-3.5 text-xs text-muted-foreground">
                                    {order.customer?.name ?? "Customer"}
                                    {order.branch?.name ? ` · ${order.branch.name}` : ""}
                                  </p>
                                  {kind === "due" ? (
                                    <div className="pl-3.5 pt-1">
                                      <DueUrgencyBadge dueDate={order.due_date} showDate={false} />
                                    </div>
                                  ) : null}
                                </div>
                                <StatusBadge
                                  label={ORDER_STATUS_LABELS[order.status]}
                                  tone={ORDER_STATUS_TONE[order.status as OrderStatus]}
                                />
                              </div>
                            </Link>
                          </li>
                        ))}
                      </ul>
                    </section>
                  );
                })}
              </div>
            )}
          </aside>
        </div>
      )}
    </div>
  );
}
