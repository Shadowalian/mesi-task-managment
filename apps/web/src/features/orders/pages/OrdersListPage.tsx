import { useNavigate, useSearchParams, Link } from "react-router-dom";
import { useMemo } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { Plus } from "lucide-react";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { KanbanBoard } from "@/components/kanban/KanbanBoard";
import { getApiErrorMessage } from "@/lib/api/client";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasAnyRole } from "@/lib/auth/permissions";
import {
  ORDER_BOARD_COLUMNS,
  ORDER_PRIORITY_LABELS,
  ORDER_STATUS_LABELS,
  ORDER_STATUS_TONE,
  type OrderStatus,
} from "@/types/enums";
import type { Order, ProductionJob } from "@/types/models";
import { fetchOrders } from "@/features/orders/api";
import { JobsCalendar } from "@/features/orders/components/JobsCalendar";
import { advanceProductionJob, fetchProductionBoard } from "@/features/production/api";
import { DueUrgencyBadge, dueUrgencyBorderClass, useDueThresholds } from "@/components/feedback/DueUrgencyBadge";
import { cn } from "@/lib/utils/cn";
import { EmptyState } from "@/components/feedback/EmptyState";

type JobsTab = "calendar" | "board" | "workshop";

export function OrdersListPage() {
  const { user } = useAuth();
  const [searchParams, setSearchParams] = useSearchParams();
  const canCreate = userHasAnyRole(user, ["super_admin", "manager", "branch_receptionist"]);
  const canWorkshop = userHasAnyRole(user, [
    "super_admin",
    "manager",
    "workshop_receptionist",
  ]);
  const isWorkshopOnly = userHasAnyRole(user, ["workshop_receptionist"]) && !canCreate;

  const tabParam = searchParams.get("tab");
  const tab: JobsTab =
    tabParam === "board"
      ? "board"
      : tabParam === "workshop" && canWorkshop
        ? "workshop"
        : isWorkshopOnly
          ? "workshop"
          : "calendar";

  const setTab = (next: string) => {
    const params = new URLSearchParams(searchParams);
    if (next === "calendar") params.delete("tab");
    else params.set("tab", next);
    setSearchParams(params, { replace: true });
  };

  return (
    <PageContainer className={tab === "calendar" ? "max-w-6xl" : "max-w-none"}>
      <PageHeader
        title="Jobs"
        description="Schedule by start and finish time, plus board and workshop views."
        actions={
          canCreate ? (
            <Link to="/orders/new">
              <Button size="sm">
                <Plus className="size-4" /> New job
              </Button>
            </Link>
          ) : undefined
        }
      />

      <Tabs value={tab} onValueChange={setTab}>
        <TabsList>
          {!isWorkshopOnly ? <TabsTrigger value="calendar">Calendar</TabsTrigger> : null}
          {!isWorkshopOnly ? <TabsTrigger value="board">Board</TabsTrigger> : null}
          {canWorkshop ? <TabsTrigger value="workshop">Workshop</TabsTrigger> : null}
        </TabsList>

        {!isWorkshopOnly ? (
          <TabsContent value="calendar">
            <JobsCalendar />
          </TabsContent>
        ) : null}
        {!isWorkshopOnly ? (
          <TabsContent value="board">
            <BoardJobsTab />
          </TabsContent>
        ) : null}
        {canWorkshop ? (
          <TabsContent value="workshop">
            <WorkshopJobsTab />
          </TabsContent>
        ) : null}
      </Tabs>
    </PageContainer>
  );
}

function BoardJobsTab() {
  const navigate = useNavigate();
  const thresholds = useDueThresholds();
  const { data, isLoading } = useQuery({
    queryKey: ["orders", "kanban"],
    queryFn: () => fetchOrders({ per_page: 200 }),
  });

  const columns = useMemo(() => {
    const orders = (data?.data ?? []).filter((o) => o.status !== "cancelled");
    return ORDER_BOARD_COLUMNS.map((column) => ({
      id: column.id,
      title: column.title,
      items: orders.filter((o) => column.statuses.includes(o.status)),
    }));
  }, [data]);

  if (isLoading) return <TableSkeleton rows={3} cols={4} />;

  return (
    <>
      <p className="mb-4 text-sm text-muted-foreground">
        Not started → Assigned → Designer → Design approved → Workshop → Waiting for customer → Done.
      </p>
      <KanbanBoard<Order>
        columns={columns}
        onCardClick={(order) => navigate(`/orders/${order.id}`)}
        renderCard={(order) => {
          const designer = order.design_requests?.[0]?.assigned_designer?.name;
          const workshop = order.production_jobs?.[0]?.assignee?.name;
          const receptionist = order.assigned_receptionist?.name;
          const needsWorkshopPerson =
            !!order.production_jobs?.[0] &&
            !order.production_jobs[0].assigned_to &&
            ["design_approved", "waiting_production", "printing"].includes(order.status);
          return (
            <Card className={cn("shadow-sm", dueUrgencyBorderClass(order.due_date, thresholds))}>
              <CardContent className="space-y-2 p-3">
                <div className="flex items-start justify-between gap-2">
                  <p className="text-sm font-semibold">{order.number}</p>
                  <StatusBadge
                    label={ORDER_STATUS_LABELS[order.status]}
                    tone={ORDER_STATUS_TONE[order.status as OrderStatus]}
                  />
                </div>
                <p className="text-xs text-muted-foreground">{order.customer?.name}</p>
                <DueUrgencyBadge dueDate={order.due_date} showDate={false} />
                {receptionist ? (
                  <p className="text-xs text-muted-foreground">Follow-up: {receptionist}</p>
                ) : null}
                {designer ? <p className="text-xs text-muted-foreground">Designer: {designer}</p> : null}
                {needsWorkshopPerson ? (
                  <p className="text-xs font-medium text-foreground">Needs workshop person</p>
                ) : workshop ? (
                  <p className="text-xs text-muted-foreground">Workshop: {workshop}</p>
                ) : null}
              </CardContent>
            </Card>
          );
        }}
      />
    </>
  );
}

function WorkshopJobsTab() {
  const { user } = useAuth();
  const isManagerView = userHasAnyRole(user, ["super_admin", "manager"]);
  const navigate = useNavigate();
  const qc = useQueryClient();
  const thresholds = useDueThresholds();
  const { data, isLoading } = useQuery({
    queryKey: ["production", "board"],
    queryFn: fetchProductionBoard,
  });

  const advance = useMutation({
    mutationFn: (jobId: number) => advanceProductionJob(jobId),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["production"] });
      qc.invalidateQueries({ queryKey: ["orders"] });
      toast.success("Stage advanced");
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const columns = (data ?? []).map((col) => ({
    id: col.stage,
    title: col.label,
    items: col.jobs ?? [],
  }));
  const totalJobs = columns.reduce((sum, col) => sum + col.items.length, 0);

  if (isLoading) return <TableSkeleton rows={3} cols={4} />;

  if (totalJobs === 0) {
    return (
      <EmptyState
        title={isManagerView ? "No workshop jobs yet" : "Nothing assigned to you yet"}
        description={
          isManagerView
            ? "Jobs appear here after design is approved and a production job is created."
            : "When a receptionist sends a job to you, it will show up here."
        }
      />
    );
  }

  return (
    <>
      <p className="mb-4 text-sm text-muted-foreground">
        {isManagerView
          ? "All workshop jobs. Unassigned ones still need a receptionist to pick a workshop person."
          : "Only jobs assigned to you. Advance until work returns to the branch."}
      </p>
      <KanbanBoard<ProductionJob>
        columns={columns}
        onCardClick={(job) => navigate(`/production/${job.id}`)}
        renderCard={(job) => (
          <Card className={cn("shadow-sm", dueUrgencyBorderClass(job.order?.due_date, thresholds))}>
            <CardContent className="space-y-2 p-3">
              <p className="text-sm font-semibold">{job.number}</p>
              <p className="text-xs text-muted-foreground">
                {job.order?.number} · {job.order?.customer?.name}
              </p>
              <DueUrgencyBadge dueDate={job.order?.due_date} showDate={false} />
              <p className="text-xs">
                {ORDER_PRIORITY_LABELS[job.priority]} · {job.qty_done}/{job.qty_planned}
              </p>
              {job.current_stage !== "returned_to_branch" ? (
                <Button
                  size="sm"
                  variant="outline"
                  className="h-7 w-full text-xs"
                  onClick={(e) => {
                    e.stopPropagation();
                    advance.mutate(job.id);
                  }}
                >
                  {job.current_stage === "packaging" || job.current_stage === "completed"
                    ? "Finish & return"
                    : "Advance"}
                </Button>
              ) : null}
            </CardContent>
          </Card>
        )}
      />
    </>
  );
}
