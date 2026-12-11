import { Link, Navigate } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import {
  AlertTriangle,
  CalendarClock,
  ClipboardList,
  Factory,
  Palette,
  ShoppingCart,
  Wallet,
} from "lucide-react";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatCard } from "@/components/charts/StatCard";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { DueUrgencyBadge } from "@/components/feedback/DueUrgencyBadge";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasAnyRole, userHasRole } from "@/lib/auth/permissions";
import { formatCurrency, formatNumber } from "@/lib/utils/format-currency";
import { formatDate } from "@/lib/utils/format-date";
import {
  fetchDashboard,
  type DashboardData,
  type DashboardFocus,
  type DashboardJobDateRow,
} from "@/features/dashboard/api";

const FOCUS_COPY: Record<
  DashboardFocus,
  { title: string; description: string; jobsLabel: string; openLabel: string }
> = {
  manager: {
    title: "Operations overview",
    description: "Company-wide jobs, design, and workshop status.",
    jobsLabel: "All jobs",
    openLabel: "Open jobs",
  },
  receptionist: {
    title: "Your branch desk",
    description: "Jobs and design work for your branch — not the whole company.",
    jobsLabel: "Branch jobs",
    openLabel: "Open in branch",
  },
  designer: {
    title: "Your design desk",
    description: "Only jobs and design requests assigned to you.",
    jobsLabel: "My jobs",
    openLabel: "My open jobs",
  },
  workshop: {
    title: "Your workshop queue",
    description: "Production jobs assigned to you by the office.",
    jobsLabel: "My jobs",
    openLabel: "My open jobs",
  },
  default: {
    title: "Your work",
    description: "Jobs in your scope.",
    jobsLabel: "Jobs",
    openLabel: "Open jobs",
  },
};

function resolveFocus(userFocus: DashboardFocus | undefined, user: ReturnType<typeof useAuth>["user"]): DashboardFocus {
  if (userFocus) return userFocus;
  if (userHasRole(user, "designer")) return "designer";
  if (userHasRole(user, "workshop_receptionist")) return "workshop";
  if (userHasRole(user, "branch_receptionist")) return "receptionist";
  if (userHasRole(user, "manager") || userHasRole(user, "super_admin")) return "manager";
  return "default";
}

function JobDateList({
  title,
  empty,
  rows,
  mode,
}: {
  title: string;
  empty: string;
  rows: DashboardJobDateRow[];
  mode: "late" | "upcoming";
}) {
  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-base">
          {mode === "late" ? (
            <AlertTriangle className="size-4 text-destructive" />
          ) : (
            <CalendarClock className="size-4 text-primary" />
          )}
          {title}
        </CardTitle>
      </CardHeader>
      <CardContent>
        {rows.length === 0 ? (
          <p className="text-sm text-muted-foreground">{empty}</p>
        ) : (
          <ul className="space-y-2">
            {rows.map((row) => (
              <li key={`${mode}-${row.id}`}>
                <Link
                  to={`/orders/${row.id}`}
                  className="flex items-start justify-between gap-3 rounded-xl border border-border/80 px-3 py-2.5 transition hover:border-primary/35 hover:bg-secondary/40"
                >
                  <div className="min-w-0">
                    <p className="truncate text-sm font-semibold">{row.number}</p>
                    <p className="truncate text-xs text-muted-foreground">
                      {row.customer_name ?? "Customer"}
                    </p>
                    <div className="mt-1">
                      <DueUrgencyBadge dueDate={row.due_date} />
                    </div>
                  </div>
                  <div className="shrink-0 text-right">
                    <p className="text-xs font-medium text-foreground">{formatDate(row.due_date)}</p>
                    <p className="text-[11px] text-muted-foreground">
                      {mode === "late"
                        ? `${row.days_late ?? 0}d late`
                        : row.days_until === 0
                          ? "Due today"
                          : `In ${row.days_until}d`}
                    </p>
                  </div>
                </Link>
              </li>
            ))}
          </ul>
        )}
      </CardContent>
    </Card>
  );
}

function DesignCard({ data, focus }: { data: DashboardData; focus: DashboardFocus }) {
  if (data.design_requests_in_progress === undefined && data.design_requests_pending === undefined) {
    return null;
  }

  const isDesigner = focus === "designer";

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-base">
          <Palette className="size-4 text-primary" />
          {isDesigner ? "My design work" : "Design queue"}
        </CardTitle>
      </CardHeader>
      <CardContent className="grid grid-cols-3 gap-3 text-center">
        <div>
          <p className="font-display text-xl font-semibold">
            {isDesigner
              ? (data.design_requests_changes_requested ?? 0)
              : (data.design_requests_pending ?? 0)}
          </p>
          <p className="text-xs text-muted-foreground">
            {isDesigner ? "Needs changes" : "Waiting for designer"}
          </p>
        </div>
        <div>
          <p className="font-display text-xl font-semibold">
            {isDesigner
              ? (data.design_requests_in_progress ?? 0)
              : (data.design_requests_in_progress ?? 0) + (data.design_requests_changes_requested ?? 0)}
          </p>
          <p className="text-xs text-muted-foreground">
            {isDesigner ? "On my desk" : "Designer working"}
          </p>
        </div>
        <div>
          <p className="font-display text-xl font-semibold">
            {data.design_requests_awaiting_review ?? 0}
          </p>
          <p className="text-xs text-muted-foreground">
            {isDesigner ? "Sent for check" : "Waiting for check"}
          </p>
        </div>
      </CardContent>
    </Card>
  );
}

function WorkshopCard({ data, focus }: { data: DashboardData; focus: DashboardFocus }) {
  if (data.production_jobs_open === undefined) return null;

  return (
    <Card>
      <CardHeader>
        <CardTitle className="flex items-center gap-2 text-base">
          <Factory className="size-4 text-primary" />
          {focus === "workshop" ? "My workshop jobs" : "Workshop"}
        </CardTitle>
      </CardHeader>
      <CardContent>
        <p className="mb-3 font-display text-2xl font-semibold">{data.production_jobs_open} open</p>
        {data.production_jobs_by_stage && Object.keys(data.production_jobs_by_stage).length > 0 && (
          <div className="flex flex-wrap gap-2">
            {Object.entries(data.production_jobs_by_stage).map(([stage, total]) => (
              <span
                key={stage}
                className="rounded-full bg-muted px-2.5 py-1 text-xs font-medium capitalize"
              >
                {stage.replace(/_/g, " ")}: {total}
              </span>
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}

export function DashboardPage() {
  const { user } = useAuth();
  const { data, isLoading } = useQuery({ queryKey: ["dashboard"], queryFn: fetchDashboard });
  const canCreateJob =
    userHasRole(user, "super_admin") ||
    userHasRole(user, "manager") ||
    userHasRole(user, "branch_receptionist");

  // Designers and workshop staff get a simple to-do list by date instead of stats.
  const isDeskUser = userHasAnyRole(user, ["super_admin", "manager", "branch_receptionist"]);
  if (user && !isDeskUser && userHasAnyRole(user, ["designer", "workshop_receptionist"])) {
    return <Navigate to="/my-work" replace />;
  }

  const focus = resolveFocus(data?.focus, user);
  const copy = FOCUS_COPY[focus];
  const showDesign = focus === "designer" || focus === "receptionist" || focus === "manager";
  const showWorkshop = focus === "workshop" || focus === "manager";

  return (
    <PageContainer>
      <PageHeader
        title={`Welcome, ${user?.name?.split(" ")[0] ?? "there"}`}
        description={copy.description}
        actions={
          canCreateJob ? (
            <Link to="/orders/new">
              <Button variant="outline" size="sm">
                New job
              </Button>
            </Link>
          ) : undefined
        }
      />

      {isLoading ? (
        <TableSkeleton rows={4} cols={3} />
      ) : (
        <>
          <p className="mb-3 text-sm font-medium text-muted-foreground">{copy.title}</p>

          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
              title={copy.jobsLabel}
              value={formatNumber(data?.orders_total)}
              icon={ShoppingCart}
            />
            <StatCard
              title={copy.openLabel}
              value={formatNumber(data?.orders_active)}
              icon={ClipboardList}
            />
            <StatCard
              title="Late jobs"
              value={formatNumber(data?.orders_overdue)}
              icon={AlertTriangle}
              subtitle={
                data?.overdue_oldest_due_date
                  ? `Oldest due ${formatDate(data.overdue_oldest_due_date)}`
                  : "None past due"
              }
            />
            <StatCard
              title="Days late (total)"
              value={formatNumber(data?.overdue_total_days)}
              icon={CalendarClock}
              subtitle={
                data?.next_due_date
                  ? `Next due ${formatDate(data.next_due_date)}`
                  : "No upcoming due dates"
              }
            />
          </div>

          <div className="mt-6 grid gap-6 lg:grid-cols-2">
            <JobDateList
              title="Late jobs with dates"
              empty="No open jobs are past their due date."
              rows={data?.overdue_jobs ?? []}
              mode="late"
            />
            <JobDateList
              title="Coming up"
              empty="No upcoming due dates in your queue."
              rows={data?.upcoming_due ?? []}
              mode="upcoming"
            />
          </div>

          {(focus === "manager" || focus === "receptionist") && data ? (
            <div className="mt-6 grid gap-6 lg:grid-cols-2">
              <Card className="card-shadow">
                <CardHeader>
                  <CardTitle className="text-base">Advance payments</CardTitle>
                </CardHeader>
                <CardContent className="grid gap-3 sm:grid-cols-3">
                  <div>
                    <p className="text-xs text-muted-foreground">Taken today</p>
                    <p className="font-display text-xl font-semibold">
                      {formatCurrency(data.advances_today_total ?? 0, "ETB")}
                    </p>
                  </div>
                  <div>
                    <p className="text-xs text-muted-foreground">All advances</p>
                    <p className="font-display text-xl font-semibold">
                      {formatCurrency(data.advances_total_paid ?? 0, "ETB")}
                    </p>
                  </div>
                  <div>
                    <p className="text-xs text-muted-foreground">Jobs with advance</p>
                    <p className="font-display text-xl font-semibold">
                      {formatNumber(data.jobs_with_advance ?? 0)}
                    </p>
                  </div>
                </CardContent>
              </Card>
              <Card className="card-shadow">
                <CardHeader className="flex flex-row items-center justify-between">
                  <CardTitle className="text-base">Recent advances</CardTitle>
                  <Wallet className="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent className="space-y-2">
                  {(data.recent_advances ?? []).length === 0 ? (
                    <p className="text-sm text-muted-foreground">No advances recorded today yet.</p>
                  ) : (
                    (data.recent_advances ?? []).map((row) => (
                      <Link
                        key={row.id}
                        to={`/orders/${row.id}`}
                        className="flex items-center justify-between rounded-xl border border-border/70 px-3 py-2 text-sm hover:border-primary/40"
                      >
                        <div>
                          <p className="font-medium">{row.number}</p>
                          <p className="text-xs text-muted-foreground">{row.customer_name ?? "Customer"}</p>
                        </div>
                        <div className="text-right">
                          <p className="font-semibold">{formatCurrency(row.paid_amount, row.currency || "ETB")}</p>
                          <p className="text-xs text-muted-foreground">
                            owed {formatCurrency(row.balance_due, row.currency || "ETB")}
                          </p>
                        </div>
                      </Link>
                    ))
                  )}
                </CardContent>
              </Card>
            </div>
          ) : null}

          {(showDesign || showWorkshop) && (
            <div className="mt-6 grid gap-6 lg:grid-cols-2">
              {showDesign && data ? <DesignCard data={data} focus={focus} /> : null}
              {showWorkshop && data ? <WorkshopCard data={data} focus={focus} /> : null}
            </div>
          )}
        </>
      )}
    </PageContainer>
  );
}
