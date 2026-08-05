import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { getApiErrorMessage } from "@/lib/api/client";
import { formatCurrency } from "@/lib/utils/format-currency";
import { formatDate } from "@/lib/utils/format-date";
import { QUOTATION_STATUS_LABELS, QUOTATION_STATUS_TONE, type QuotationStatus } from "@/types/enums";
import { acceptQuotation, fetchQuotations, rejectQuotation, sendQuotation } from "@/features/quotations/api";

export function QuotationsListPage() {
  const qc = useQueryClient();
  const { data, isLoading } = useQuery({ queryKey: ["quotations"], queryFn: () => fetchQuotations({ per_page: 50 }) });

  const invalidate = () => qc.invalidateQueries({ queryKey: ["quotations"] });
  const send = useMutation({ mutationFn: sendQuotation, onSuccess: () => { toast.success("Quotation sent"); invalidate(); }, onError: (e) => toast.error(getApiErrorMessage(e)) });
  const accept = useMutation({ mutationFn: acceptQuotation, onSuccess: () => { toast.success("Quotation accepted"); invalidate(); }, onError: (e) => toast.error(getApiErrorMessage(e)) });
  const reject = useMutation({ mutationFn: (id: number) => rejectQuotation(id), onSuccess: () => { toast.success("Quotation rejected"); invalidate(); }, onError: (e) => toast.error(getApiErrorMessage(e)) });

  return (
    <PageContainer>
      <PageHeader title="Quotations" description="Send and track customer quotations." />
      {isLoading ? <TableSkeleton /> : !data?.data.length ? (
        <EmptyState title="No quotations" />
      ) : (
        <div className="overflow-hidden rounded-xl border border-border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Number</TableHead>
                <TableHead>Customer</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Valid until</TableHead>
                <TableHead className="text-right">Total</TableHead>
                <TableHead />
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.data.map((q) => (
                <TableRow key={q.id}>
                  <TableCell className="font-medium">{q.number}</TableCell>
                  <TableCell>{q.customer?.name}</TableCell>
                  <TableCell><StatusBadge label={QUOTATION_STATUS_LABELS[q.status]} tone={QUOTATION_STATUS_TONE[q.status as QuotationStatus]} /></TableCell>
                  <TableCell>{formatDate(q.valid_until)}</TableCell>
                  <TableCell className="text-right">{formatCurrency(q.total)}</TableCell>
                  <TableCell className="text-right">
                    <div className="flex justify-end gap-1">
                      {q.status === "draft" && <Button size="sm" variant="outline" onClick={() => send.mutate(q.id)}>Send</Button>}
                      {q.status === "sent" && (
                        <>
                          <Button size="sm" onClick={() => accept.mutate(q.id)}>Accept</Button>
                          <Button size="sm" variant="outline" onClick={() => reject.mutate(q.id)}>Reject</Button>
                        </>
                      )}
                    </div>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      )}
    </PageContainer>
  );
}
