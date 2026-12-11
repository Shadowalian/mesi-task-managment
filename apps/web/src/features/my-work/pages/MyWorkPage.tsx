import { useMemo, useState } from "react";
import { Link } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { format, isValid, parseISO, startOfDay, differenceInCalendarDays } from "date-fns";
import { AlertTriangle, ArrowRight, CalendarDays, Clock3, Hourglass, Search } from "lucide-react";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { getApiErrorMessage } from "@/lib/api/client";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasAnyRole } from "@/lib/auth/permissions";
import { cn } from "@/lib/utils/cn";
import {
  DESIGN_REQUEST_STATUS_TONE,
  PRODUCTION_STAGE_LABELS,
  type DesignRequestStatus,
  type ProductionStage,
} from "@/types/enums";
import type { DesignRequest, OrderItem, ProductionJob } from "@/types/models";
import { fetchDesignRequests } from "@/features/designs/api";
import { advanceProductionJob, fetchProductionBoard } from "@/features/production/api";

/** One thing on someone's plate, whether it is design work or a workshop job. */
interface WorkItem {
  key: string;
  kind: "design" | "workshop";
  href: string;
  customer: string;
  what: string;
  jobNumber: string;
  brief?: string | null;
  due: Date | null;
  assignedAt: Date | null;
  statusLabel: string;
  statusTone: Parameters<typeof StatusBadge>[0]["tone"];
  /** Waiting on someone else (e.g. design sent for checking): shown apart from the to-do list. */
  waiting: boolean;
  urgent: boolean;
  actionLabel: string;
  production?: { id: number; nextStageLabel: string | null };
}

const DESIGN_STATUS_FOR_DESIGNER: Record<DesignRequestStatus, string> = {
  pending: "New",
  assigned: "New, not started",
  in_progress: "You're working on it",
  submitted_for_review: "Sent for checking",
  changes_requested: "Changes asked, fix it",
  approved: "Approved",
  cancelled: "Cancelled",
};

function toDate(value?: string | null): Date | null {
  if (!value) return null;
  const date = value.length <= 10 ? parseISO(`${value}T12:00:00`) : parseISO(value);
  return isValid(date) ? date : null;
}

function describeItem(item?: OrderItem | null): string {
  if (!item) return "";
  const name = item.product?.name ?? item.description ?? "Item";
  const qty = item.qty ? `${Number(item.qty)} ${item.unit ?? ""}`.trim() : "";
  const size = item.width && item.height ? `${Number(item.width)} × ${Number(item.height)}` : "";
  return [qty && `${qty} ×`, name, size && `(${size})`].filter(Boolean).join(" ");
}

function fromDesign(dr: DesignRequest): WorkItem {
  const status = dr.status as DesignRequestStatus;
  const firstItem = dr.order_item ?? dr.order?.items?.[0];
  return {
    key: `d-${dr.id}`,
    kind: "design",
    href: `/designs/${dr.id}`,
    customer: dr.order?.customer?.name ?? "Customer",
    what: describeItem(firstItem) || "Design work",
    jobNumber: dr.order?.number ?? `Design ${dr.id}`,
    brief: dr.brief ?? dr.order?.notes,
    due: toDate(dr.due_at) ?? toDate(dr.order?.due_date),
    assignedAt: toDate(dr.assigned_at),
    statusLabel: DESIGN_STATUS_FOR_DESIGNER[status] ?? status,
    statusTone: DESIGN_REQUEST_STATUS_TONE[status],
    waiting: status === "submitted_for_review",
    urgent: dr.priority === "urgent" || dr.priority === "high",
    actionLabel:
      status === "changes_requested"
        ? "Fix & re-upload"
        : status === "submitted_for_review"
          ? "View"
          : "Open & upload design",
  };
}

function fromProduction(job: ProductionJob): WorkItem {
  const route = job.stage_route?.length ? job.stage_route : [];
  const idx = route.indexOf(job.current_stage);
  const next = idx >= 0 && idx < route.length - 1 ? route[idx + 1] : null;
  const finishing = job.current_stage === "packaging" || job.current_stage === "completed" || !next;
  return {
    key: `p-${job.id}`,
    kind: "workshop",
    href: `/production/${job.id}`,
    customer: job.order?.customer?.name ?? "Customer",
    what: describeItem(job.order_item) || `${job.qty_planned} pcs`,
    jobNumber: job.order?.number ?? job.number,
    brief: job.order?.notes,
    due: toDate(job.order?.due_date) ?? toDate(job.scheduled_end),
    assignedAt: toDate(job.created_at),
    statusLabel: `Now: ${PRODUCTION_STAGE_LABELS[job.current_stage as ProductionStage] ?? job.current_stage}`,
    statusTone: "aqua",
    waiting: false,
    urgent: job.priority === "urgent" || job.priority === "high",
    actionLabel: "Open",
    production: {
      id: job.id,
      nextStageLabel: finishing
        ? "Finish & send back"
        : `Move to ${PRODUCTION_STAGE_LABELS[next as ProductionStage] ?? next}`,
    },
  };
}

interface DayGroup {
  key: string;
  title: string;
  subtitle?: string;
  tone: "late" | "today" | "normal" | "none";
  items: WorkItem[];
}

function groupByDay(items: WorkItem[], today: Date): DayGroup[] {
  const groups = new Map<string, DayGroup>();
  const add = (key: string, make: () => Omit<DayGroup, "items">, item: WorkItem) => {
    if (!groups.has(key)) groups.set(key, { ...make(), items: [] });
    groups.get(key)!.items.push(item);
  };

  for (const item of items) {
    if (!item.due) {
      add("~none", () => ({ key: "~none", title: "No due date", tone: "none" }), item);
      continue;
    }
    const diff = differenceInCalendarDays(item.due, today);
    if (diff < 0) {
      add("!late", () => ({ key: "!late", title: "Late", subtitle: "Past the due date, do these first", tone: "late" }), item);
    } else {
      const key = format(startOfDay(item.due), "yyyy-MM-dd");
      add(
        key,
        () => ({
          key,
          title: diff === 0 ? "Today" : diff === 1 ? "Tomorrow" : format(item.due!, "EEEE"),
          subtitle: format(item.due!, "d MMMM yyyy"),
          tone: diff === 0 ? "today" : "normal",
        }),
        item
      );
    }
  }

  const sorted = [...groups.values()].sort((a, b) => a.key.localeCompare(b.key));
  for (const g of sorted) {
    g.items.sort((a, b) => {
      if (a.urgent !== b.urgent) return a.urgent ? -1 : 1;
      return (a.due?.getTime() ?? 0) - (b.due?.getTime() ?? 0);
    });
  }
  return sorted;
}

function dueText(due: Date | null, today: Date): string {
  if (!due) return "No due date";
  const diff = differenceInCalendarDays(due, today);
  if (diff < 0) return `${-diff} day${diff === -1 ? "" : "s"} late`;
  if (diff === 0) return "Due today";
  if (diff === 1) return "Due tomorrow";
  return `Due in ${diff} days`;
}

function WorkCard({
  item,
  today,
  onAdvance,
  advancing,
}: {
  item: WorkItem;
  today: Date;
  onAdvance: (id: number) => void;
  advancing: boolean;
}) {
  const diff = item.due ? differenceInCalendarDays(item.due, today) : null;
  return (
    <li
      className={cn(
        "rounded-2xl border bg-card p-4 shadow-sm transition hover:border-primary/40",
        diff !== null && diff < 0 ? "border-destructive/50" : diff === 0 ? "border-amber-400/60" : "border-border"
      )}
    >
      <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <Link to={item.href} className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <p className="truncate text-base font-semibold text-foreground">{item.customer}</p>
            {item.urgent ? (
              <span className="rounded-full bg-destructive/10 px-2 py-0.5 text-[11px] font-semibold text-destructive">
                Urgent
              </span>
            ) : null}
          </div>
          <p className="mt-0.5 text-sm text-foreground/90">{item.what}</p>
          {item.brief ? (
            <p className="mt-1 line-clamp-2 text-xs text-muted-foreground">“{item.brief}”</p>
          ) : null}
          <div className="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
            <StatusBadge label={item.statusLabel} tone={item.statusTone} />
            <span
              className={cn(
                "inline-flex items-center gap-1 font-medium",
                diff !== null && diff < 0 ? "text-destructive" : diff === 0 ? "text-amber-600" : ""
              )}
            >
              <Clock3 className="size-3.5" />
              {dueText(item.due, today)}
              {item.due ? ` · ${format(item.due, "EEE d MMM")}` : ""}
            </span>
            {item.assignedAt ? <span>Given to you {format(item.assignedAt, "EEE d MMM")}</span> : null}
            <span className="text-muted-foreground/70">Job {item.jobNumber}</span>
          </div>
        </Link>
        <div className="flex shrink-0 flex-wrap gap-2 sm:flex-col sm:items-stretch">
          {item.production?.nextStageLabel ? (
            <Button size="sm" disabled={advancing} onClick={() => onAdvance(item.production!.id)}>
              {item.production.nextStageLabel}
            </Button>
          ) : null}
          <Link to={item.href}>
            <Button size="sm" variant={item.production ? "outline" : "default"} className="w-full">
              {item.actionLabel} <ArrowRight className="size-4" />
            </Button>
          </Link>
        </div>
      </div>
    </li>
  );
}

export function MyWorkPage() {
  const { user } = useAuth();
  const qc = useQueryClient();
  const [search, setSearch] = useState("");
  const isDesigner = userHasAnyRole(user, ["designer"]);
  const isWorkshop = userHasAnyRole(user, ["workshop_receptionist"]);

  const designs = useQuery({
    queryKey: ["design-requests", "mine", "my-work"],
    queryFn: () => fetchDesignRequests({ per_page: 200, mine: true }),
    enabled: isDesigner,
  });
  const workshop = useQuery({
    queryKey: ["production", "board"],
    queryFn: fetchProductionBoard,
    enabled: isWorkshop,
  });

  const advance = useMutation({
    mutationFn: (jobId: number) => advanceProductionJob(jobId),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["production"] });
      qc.invalidateQueries({ queryKey: ["orders"] });
      toast.success("Moved to the next step");
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const today = useMemo(() => startOfDay(new Date()), []);

  const items = useMemo(() => {
    const list: WorkItem[] = [];
    for (const dr of designs.data?.data ?? []) {
      if (dr.status === "approved" || dr.status === "cancelled") continue;
      list.push(fromDesign(dr));
    }
    for (const col of workshop.data ?? []) {
      for (const job of col.jobs ?? []) {
        if (job.current_stage === "returned_to_branch" || job.status === "completed") continue;
        // Only jobs handed to this person (the board can hold everyone's jobs for mixed roles).
        if (Number(job.assigned_to) !== Number(user?.id)) continue;
        list.push(fromProduction(job));
      }
    }
    const q = search.trim().toLowerCase();
    return q
      ? list.filter((i) => [i.customer, i.what, i.jobNumber, i.brief ?? ""].some((t) => t.toLowerCase().includes(q)))
      : list;
  }, [designs.data, workshop.data, search, user?.id]);

  const todo = items.filter((i) => !i.waiting);
  const waiting = items.filter((i) => i.waiting);
  const groups = groupByDay(todo, today);
  const lateCount = todo.filter((i) => i.due && differenceInCalendarDays(i.due, today) < 0).length;
  const todayCount = todo.filter((i) => i.due && differenceInCalendarDays(i.due, today) === 0).length;
  const weekCount = todo.filter((i) => {
    if (!i.due) return false;
    const d = differenceInCalendarDays(i.due, today);
    return d >= 0 && d <= 7;
  }).length;

  const isLoading = (isDesigner && designs.isLoading) || (isWorkshop && workshop.isLoading);

  if (!isDesigner && !isWorkshop) {
    return (
      <PageContainer>
        <PageHeader title="My work" />
        <EmptyState
          title="This page is for designers and workshop staff"
          description="Use Jobs to see and hand out work."
        />
      </PageContainer>
    );
  }

  return (
    <PageContainer className="max-w-4xl">
      <PageHeader
        title={`Hi ${user?.name?.split(" ")[0] ?? "there"}, here is your work`}
        description={format(today, "EEEE, d MMMM yyyy")}
      />

      <div className="mb-5 grid grid-cols-3 gap-3">
        <SummaryTile label="Late" value={lateCount} tone={lateCount ? "late" : "plain"} icon={AlertTriangle} />
        <SummaryTile label="Due today" value={todayCount} tone={todayCount ? "today" : "plain"} icon={Clock3} />
        <SummaryTile label="Next 7 days" value={weekCount} tone="plain" icon={CalendarDays} />
      </div>

      <div className="relative mb-6">
        <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground" />
        <Input
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          placeholder="Find by customer name, item or job number"
          className="pl-9"
        />
      </div>

      {isLoading ? (
        <TableSkeleton rows={4} cols={2} />
      ) : todo.length === 0 && waiting.length === 0 ? (
        <EmptyState
          title={search ? "Nothing matches that search" : "Nothing on your list"}
          description={search ? "Try a different name." : "When the office gives you a job, it shows up here by date."}
        />
      ) : (
        <div className="space-y-8">
          {groups.map((group) => (
            <section key={group.key}>
              <div className="mb-3 flex items-baseline gap-3 border-b border-border pb-2">
                <h2
                  className={cn(
                    "font-display text-lg font-semibold",
                    group.tone === "late" && "text-destructive",
                    group.tone === "today" && "text-amber-600"
                  )}
                >
                  {group.title}
                </h2>
                {group.subtitle ? <span className="text-sm text-muted-foreground">{group.subtitle}</span> : null}
                <span className="ml-auto text-xs text-muted-foreground">
                  {group.items.length} job{group.items.length === 1 ? "" : "s"}
                </span>
              </div>
              <ul className="space-y-3">
                {group.items.map((item) => (
                  <WorkCard
                    key={item.key}
                    item={item}
                    today={today}
                    advancing={advance.isPending}
                    onAdvance={(id) => advance.mutate(id)}
                  />
                ))}
              </ul>
            </section>
          ))}

          {waiting.length > 0 ? (
            <section>
              <div className="mb-3 flex items-baseline gap-3 border-b border-border pb-2">
                <h2 className="inline-flex items-center gap-2 font-display text-lg font-semibold text-muted-foreground">
                  <Hourglass className="size-4" /> Waiting for the office to check
                </h2>
                <span className="ml-auto text-xs text-muted-foreground">Nothing to do until they reply</span>
              </div>
              <ul className="space-y-3 opacity-80">
                {waiting.map((item) => (
                  <WorkCard
                    key={item.key}
                    item={item}
                    today={today}
                    advancing={advance.isPending}
                    onAdvance={(id) => advance.mutate(id)}
                  />
                ))}
              </ul>
            </section>
          ) : null}
        </div>
      )}
    </PageContainer>
  );
}

function SummaryTile({
  label,
  value,
  tone,
  icon: Icon,
}: {
  label: string;
  value: number;
  tone: "late" | "today" | "plain";
  icon: typeof Clock3;
}) {
  return (
    <div
      className={cn(
        "rounded-2xl border p-3 sm:p-4",
        tone === "late" && "border-destructive/40 bg-destructive/5",
        tone === "today" && "border-amber-400/50 bg-amber-50 dark:bg-amber-500/10",
        tone === "plain" && "border-border bg-card"
      )}
    >
      <div className="flex items-center gap-1.5 text-xs text-muted-foreground">
        <Icon className="size-3.5" /> {label}
      </div>
      <p className="mt-1 font-display text-2xl font-semibold">{value}</p>
    </div>
  );
}
