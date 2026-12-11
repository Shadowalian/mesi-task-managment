import { useNavigate } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { KanbanBoard } from "@/components/kanban/KanbanBoard";
import { Card, CardContent } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { getApiErrorMessage } from "@/lib/api/client";
import { ORDER_PRIORITY_LABELS } from "@/types/enums";
import type { ProductionJob } from "@/types/models";
import { advanceProductionJob, fetchProductionBoard } from "@/features/production/api";

export function ProductionBoardPage() {
  const navigate = useNavigate();
  const qc = useQueryClient();
  const { data, isLoading } = useQuery({ queryKey: ["production", "board"], queryFn: fetchProductionBoard });

  const advance = useMutation({
    mutationFn: (jobId: number) => advanceProductionJob(jobId),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["production"] });
      toast.success("Job advanced");
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const columns = (data ?? []).map((col) => ({
    id: col.stage,
    title: col.label,
    items: col.jobs ?? [],
  }));

  return (
    <PageContainer className="max-w-none">
      <PageHeader title="Production board" description="Track jobs across production stages." />
      {isLoading ? (
        <TableSkeleton rows={3} cols={4} />
      ) : (
        <KanbanBoard<ProductionJob>
          columns={columns}
          onCardClick={(job) => navigate(`/production/${job.id}`)}
          renderCard={(job) => (
            <Card className="shadow-sm">
              <CardContent className="space-y-2 p-3">
                <p className="text-sm font-semibold">{job.number}</p>
                <p className="text-xs text-muted-foreground">{job.order?.number} · {job.order?.customer?.name}</p>
                <p className="text-xs">{ORDER_PRIORITY_LABELS[job.priority]} · {job.qty_done}/{job.qty_planned}</p>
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
      )}
    </PageContainer>
  );
}
