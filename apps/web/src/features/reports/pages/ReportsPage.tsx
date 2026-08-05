import { useQuery } from "@tanstack/react-query";
import { Bar, BarChart, CartesianGrid, ResponsiveContainer, Tooltip, XAxis, YAxis } from "recharts";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { formatCurrency } from "@/lib/utils/format-currency";
import {
  fetchBranchComparisonReport,
  fetchProductionReport,
  fetchSalesReport,
  productionStageRows,
} from "@/features/reports/api";

export function ReportsPage() {
  const sales = useQuery({ queryKey: ["reports", "sales"], queryFn: () => fetchSalesReport() });
  const production = useQuery({ queryKey: ["reports", "production"], queryFn: fetchProductionReport });
  const branches = useQuery({ queryKey: ["reports", "branches"], queryFn: fetchBranchComparisonReport });

  const loading = sales.isLoading || production.isLoading || branches.isLoading;
  const stageRows = productionStageRows(production.data);
  const branchRows = (branches.data ?? []).map((b) => ({
    branch: b.branch_name,
    revenue: b.revenue_collected,
    orders: b.orders_total,
    active: b.orders_active,
  }));

  return (
    <PageContainer>
      <PageHeader title="Reports" description="Sales, production, and branch performance." />
      {loading ? (
        <TableSkeleton rows={4} cols={2} />
      ) : (
        <div className="grid gap-6 lg:grid-cols-2">
          <Card className="lg:col-span-2">
            <CardHeader>
              <CardTitle className="text-base">Sales summary</CardTitle>
            </CardHeader>
            <CardContent>
              {!sales.data ? (
                <p className="text-sm text-muted-foreground">No sales data available.</p>
              ) : (
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                  <Metric label="Invoices" value={String(sales.data.invoice_count)} />
                  <Metric label="Billed" value={formatCurrency(sales.data.total_billed)} />
                  <Metric label="Collected" value={formatCurrency(sales.data.total_collected)} />
                  <Metric label="Outstanding" value={formatCurrency(sales.data.outstanding)} />
                </div>
              )}
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="text-base">Production by stage</CardTitle>
            </CardHeader>
            <CardContent className="h-64">
              {stageRows.length === 0 ? (
                <p className="text-sm text-muted-foreground">No production data.</p>
              ) : (
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={stageRows}>
                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                    <XAxis dataKey="stage" tick={{ fontSize: 11 }} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 12 }} />
                    <Tooltip />
                    <Bar dataKey="jobs" fill="hsl(var(--primary))" radius={[4, 4, 0, 0]} name="Jobs" />
                  </BarChart>
                </ResponsiveContainer>
              )}
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="text-base">Branch comparison</CardTitle>
            </CardHeader>
            <CardContent className="h-64">
              {branchRows.length === 0 ? (
                <p className="text-sm text-muted-foreground">No branch data.</p>
              ) : (
                <ResponsiveContainer width="100%" height="100%">
                  <BarChart data={branchRows}>
                    <CartesianGrid strokeDasharray="3 3" className="stroke-border" />
                    <XAxis dataKey="branch" tick={{ fontSize: 11 }} />
                    <YAxis tick={{ fontSize: 12 }} />
                    <Tooltip
                      formatter={(v, name) =>
                        name === "revenue" && typeof v === "number" ? formatCurrency(v) : v
                      }
                    />
                    <Bar dataKey="revenue" fill="hsl(var(--accent))" radius={[4, 4, 0, 0]} name="Revenue" />
                    <Bar dataKey="orders" fill="hsl(var(--primary))" radius={[4, 4, 0, 0]} name="Orders" />
                  </BarChart>
                </ResponsiveContainer>
              )}
            </CardContent>
          </Card>
        </div>
      )}
    </PageContainer>
  );
}

function Metric({ label, value }: { label: string; value: string }) {
  return (
    <div className="rounded-xl border border-border bg-secondary/30 p-4">
      <p className="text-xs text-muted-foreground">{label}</p>
      <p className="mt-1 font-display text-xl font-semibold">{value}</p>
    </div>
  );
}
