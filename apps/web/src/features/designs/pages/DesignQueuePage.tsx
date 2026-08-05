import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { formatDate } from "@/lib/utils/format-date";
import { DESIGN_REQUEST_STATUS_LABELS, DESIGN_REQUEST_STATUS_TONE, ORDER_PRIORITY_LABELS, type DesignRequestStatus } from "@/types/enums";
import { fetchDesignRequests } from "@/features/designs/api";

export function DesignQueuePage() {
  const { data, isLoading } = useQuery({ queryKey: ["design-requests"], queryFn: () => fetchDesignRequests({ per_page: 50 }) });

  return (
    <PageContainer>
      <PageHeader title="Design jobs" description="Pick jobs, send to designers, and review their work." />
      {isLoading ? <TableSkeleton /> : !data?.data.length ? (
        <EmptyState title="No design jobs right now" description="New jobs that need design will show here." />
      ) : (
        <div className="overflow-hidden rounded-xl border border-border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Job</TableHead>
                <TableHead>Assigned designer</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Priority</TableHead>
                <TableHead>Due</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.data.map((dr) => (
                <TableRow key={dr.id}>
                  <TableCell>
                    <Link to={`/designs/${dr.id}`} className="font-medium text-primary hover:underline">
                      {dr.order?.number ?? `#${dr.order_id}`}
                    </Link>
                  </TableCell>
                  <TableCell>{dr.assigned_designer?.name ?? "Unassigned"}</TableCell>
                  <TableCell>
                    <StatusBadge label={DESIGN_REQUEST_STATUS_LABELS[dr.status]} tone={DESIGN_REQUEST_STATUS_TONE[dr.status as DesignRequestStatus]} />
                  </TableCell>
                  <TableCell>{ORDER_PRIORITY_LABELS[dr.priority]}</TableCell>
                  <TableCell>{formatDate(dr.due_at)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}
    </PageContainer>
  );
}
