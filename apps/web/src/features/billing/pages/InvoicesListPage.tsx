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
import { INVOICE_STATUS_LABELS, INVOICE_STATUS_TONE, type InvoiceStatus } from "@/types/enums";
import { fetchInvoices, issueInvoice, voidInvoice } from "@/features/billing/api";

export function InvoicesListPage() {
  const qc = useQueryClient();
  const { data, isLoading } = useQuery({ queryKey: ["invoices"], queryFn: () => fetchInvoices({ per_page: 50 }) });

  const invalidate = () => qc.invalidateQueries({ queryKey: ["invoices"] });
  const issue = useMutation({ mutationFn: issueInvoice, onSuccess: () => { toast.success("Invoice issued"); invalidate(); }, onError: (e) => toast.error(getApiErrorMessage(e)) });
  const voidInv = useMutation({ mutationFn: ({ id, reason }: { id: number; reason: string }) => voidInvoice(id, reason), onSuccess: () => { toast.success("Invoice voided"); invalidate(); }, onError: (e) => toast.error(getApiErrorMessage(e)) });

  return (
    <PageContainer>
      <PageHeader title="Invoices" description="Billing and payment tracking." />
      {isLoading ? <TableSkeleton /> : !data?.data.length ? (
        <EmptyState title="No invoices" />
      ) : (
        <div className="overflow-hidden rounded-xl border border-border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Number</TableHead>
                <TableHead>Customer</TableHead>
                <TableHead>Status</TableHead>
                <TableHead>Due</TableHead>
                <TableHead className="text-right">Balance</TableHead>
                <TableHead />
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.data.map((inv) => (
                <TableRow key={inv.id}>
                  <TableCell className="font-medium">{inv.number}</TableCell>
                  <TableCell>{inv.customer?.name}</TableCell>
                  <TableCell><StatusBadge label={INVOICE_STATUS_LABELS[inv.status]} tone={INVOICE_STATUS_TONE[inv.status as InvoiceStatus]} /></TableCell>
                  <TableCell>{formatDate(inv.due_at)}</TableCell>
                  <TableCell className="text-right">{formatCurrency(inv.balance)}</TableCell>
                  <TableCell className="text-right">
                    <div className="flex justify-end gap-1">
                      {inv.status === "draft" && <Button size="sm" onClick={() => issue.mutate(inv.id)}>Issue</Button>}
                      {inv.status !== "void" && inv.status !== "paid" && (
                        <Button size="sm" variant="outline" onClick={() => { const reason = window.prompt("Void reason?"); if (reason) voidInv.mutate({ id: inv.id, reason }); }}>Void</Button>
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
