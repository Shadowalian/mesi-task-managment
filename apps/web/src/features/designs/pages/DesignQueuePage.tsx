import { Link } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { formatDate } from "@/lib/utils/format-date";
import { useAuth } from "@/lib/auth/AuthContext";
import { DESIGN_REQUEST_STATUS_LABELS, DESIGN_REQUEST_STATUS_TONE, ORDER_PRIORITY_LABELS, type DesignRequestStatus } from "@/types/enums";
import { fetchDesignRequests } from "@/features/designs/api";

export function DesignQueuePage() {
  const { user } = useAuth();
  const isDesignerOnly =
    !!user?.roles?.includes("designer") &&
    !user?.roles?.includes("manager") &&
    !user?.roles?.includes("super_admin");
  const { data, isLoading } = useQuery({
    queryKey: ["design-requests", isDesignerOnly ? "mine" : "all"],
    queryFn: () => fetchDesignRequests({ per_page: 50, ...(isDesignerOnly ? { mine: true } : {}) }),
  });

  return (
    <PageContainer>
      <PageHeader
        title={isDesignerOnly ? "My design jobs" : "Design jobs"}
        description={
          isDesignerOnly
            ? "Jobs sent to you — open one to upload artwork."
            : "Pick jobs, send to designers, and review their work."
        }
      />
      {isLoading ? <TableSkeleton /> : !data?.data.length ? (
        <EmptyState
          title={isDesignerOnly ? "Nothing assigned to you yet" : "No design jobs right now"}
          description={
            isDesignerOnly
              ? "When a receptionist sends you a job, it will show up here."
              : "New jobs that need design will show here."
          }
        />
      ) : (
        <div className="overflow-hidden rounded-xl border border-border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Customer</TableHead>
                <TableHead>What to design</TableHead>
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
                      {dr.order?.customer?.name ?? "Customer"}
                    </Link>
                    <p className="text-xs text-muted-foreground">Job {dr.order?.number ?? dr.order_id}</p>
                  </TableCell>
                  <TableCell className="max-w-xs">
                    <p className="truncate">
                      {dr.order_item?.product?.name ?? dr.order_item?.description ?? "—"}
                      {dr.order_item?.qty ? ` · ${Number(dr.order_item.qty)} ${dr.order_item.unit ?? ""}` : ""}
                    </p>
                    {dr.brief ? <p className="truncate text-xs text-muted-foreground">{dr.brief}</p> : null}
                  </TableCell>
                  <TableCell>{dr.assigned_designer?.name ?? "Unassigned"}</TableCell>
                  <TableCell>
                    <StatusBadge label={DESIGN_REQUEST_STATUS_LABELS[dr.status]} tone={DESIGN_REQUEST_STATUS_TONE[dr.status as DesignRequestStatus]} />
                  </TableCell>
                  <TableCell>{ORDER_PRIORITY_LABELS[dr.priority]}</TableCell>
                  <TableCell>{formatDate(dr.due_at ?? dr.order?.due_date)}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}
    </PageContainer>
  );
}
