import { Link, useParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Timeline } from "@/components/timeline/Timeline";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { getApiErrorMessage } from "@/lib/api/client";
import { formatDateTime } from "@/lib/utils/format-date";
import { PRODUCTION_STAGE_LABELS, ORDER_PRIORITY_LABELS } from "@/types/enums";
import { advanceProductionJob, fetchProductionJob } from "@/features/production/api";

export function ProductionJobDetailPage() {
  const { id } = useParams<{ id: string }>();
  const qc = useQueryClient();
  const { data: job, isLoading } = useQuery({
    queryKey: ["production", "jobs", id],
    queryFn: () => fetchProductionJob(id!),
    enabled: !!id,
  });

  const advance = useMutation({
    mutationFn: () => advanceProductionJob(Number(id)),
    onSuccess: (updated) => {
      qc.invalidateQueries({ queryKey: ["production"] });
      qc.invalidateQueries({ queryKey: ["orders"] });
      const stage = updated?.current_stage;
      toast.success(
        stage === "returned_to_branch"
          ? "Sent back to the branch receptionist"
          : `Moved to ${stage ? PRODUCTION_STAGE_LABELS[stage] : "next stage"}`
      );
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  if (isLoading)
    return (
      <PageContainer>
        <TableSkeleton />
      </PageContainer>
    );
  if (!job)
    return (
      <PageContainer>
        <p>Job not found.</p>
      </PageContainer>
    );

  const done = job.current_stage === "returned_to_branch" || job.status === "completed";

  return (
    <PageContainer>
      <PageHeader
        title={job.number}
        description={`Order ${job.order?.number ?? job.order_id} · ${PRODUCTION_STAGE_LABELS[job.current_stage]}`}
        actions={
          done ? (
            <Link to={`/orders/${job.order_id}`}>
              <Button size="sm" variant="outline">
                Back to job
              </Button>
            </Link>
          ) : (
            <Button size="sm" onClick={() => advance.mutate()} disabled={advance.isPending}>
              {job.current_stage === "packaging" ? "Finish & return to branch" : "Advance stage"}
            </Button>
          )
        }
      />
      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Details</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2 text-sm">
            <div className="flex justify-between">
              <span className="text-muted-foreground">Priority</span>
              <span>{ORDER_PRIORITY_LABELS[job.priority]}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-muted-foreground">Quantity</span>
              <span>
                {job.qty_done} / {job.qty_planned}
              </span>
            </div>
            <div className="flex justify-between">
              <span className="text-muted-foreground">Assignee</span>
              <span>{job.assignee?.name ?? "—"}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-muted-foreground">Machine</span>
              <span>{job.machine?.name ?? "—"}</span>
            </div>
            <p className="pt-2 text-xs text-muted-foreground">
              Work from the approved design, then return the finished job to the office that took the
              client.
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Stage events</CardTitle>
          </CardHeader>
          <CardContent>
            <Timeline
              items={(job.stage_events ?? []).map((e) => ({
                id: e.id,
                title: `${e.from_stage ?? "start"} → ${e.to_stage}`,
                description: e.notes ?? e.reason ?? undefined,
                timestamp: e.created_at,
                tone: e.type === "rework" ? "warning" : "default",
              }))}
            />
            {!job.stage_events?.length && (
              <p className="text-sm text-muted-foreground">Started {formatDateTime(job.created_at)}</p>
            )}
          </CardContent>
        </Card>
      </div>
    </PageContainer>
  );
}
