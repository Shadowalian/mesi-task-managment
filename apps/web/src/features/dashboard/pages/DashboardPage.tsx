import { useQuery } from "@tanstack/react-query";
import { Link } from "react-router-dom";
import {
  AlertTriangle,
  ClipboardList,
  Factory,
  Palette,
  ShoppingCart,
} from "lucide-react";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { StatCard } from "@/components/charts/StatCard";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasRole } from "@/lib/auth/permissions";
import { formatNumber } from "@/lib/utils/format-currency";
import { ORDER_STATUS_LABELS, type OrderStatus } from "@/types/enums";
import { fetchDashboard } from "@/features/dashboard/api";

export function DashboardPage() {
  const { user } = useAuth();
  const { data, isLoading } = useQuery({ queryKey: ["dashboard"], queryFn: fetchDashboard });
  const canCreateJob =
    userHasRole(user, "super_admin") ||
    userHasRole(user, "manager") ||
    userHasRole(user, "branch_receptionist");

  return (
    <PageContainer>
      <PageHeader
        title={`Welcome, ${user?.name?.split(" ")[0] ?? "there"}`}
        description="A simple view of jobs, design, and workshop."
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
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <StatCard title="All jobs" value={formatNumber(data?.orders_total)} icon={ShoppingCart} />
            <StatCard title="Open jobs" value={formatNumber(data?.orders_active)} icon={ClipboardList} />
            <StatCard
              title="Late jobs"
              value={formatNumber(data?.orders_overdue)}
              icon={AlertTriangle}
              subtitle="Past due date"
            />
          </div>

          <div className="mt-6 grid gap-6 lg:grid-cols-2">
            {(data?.design_requests_pending !== undefined || userHasRole(user, "designer")) && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center gap-2 text-base">
                    <Palette className="size-4 text-primary" /> Design work
                  </CardTitle>
                </CardHeader>
                <CardContent className="grid grid-cols-3 gap-3 text-center">
                  <div>
                    <p className="font-display text-xl font-semibold">
                      {data?.design_requests_pending ?? 0}
                    </p>
                    <p className="text-xs text-muted-foreground">Waiting for designer</p>
                  </div>
                  <div>
                    <p className="font-display text-xl font-semibold">
                      {data?.design_requests_in_progress ?? 0}
                    </p>
                    <p className="text-xs text-muted-foreground">Designer working</p>
                  </div>
                  <div>
                    <p className="font-display text-xl font-semibold">
                      {data?.design_requests_awaiting_review ?? 0}
                    </p>
                    <p className="text-xs text-muted-foreground">Waiting for check</p>
                  </div>
                </CardContent>
              </Card>
            )}

            {data?.production_jobs_open !== undefined && (
              <Card>
                <CardHeader>
                  <CardTitle className="flex items-center gap-2 text-base">
                    <Factory className="size-4 text-primary" /> Workshop
                  </CardTitle>
                </CardHeader>
                <CardContent>
                  <p className="mb-3 font-display text-2xl font-semibold">
                    {data.production_jobs_open} workshop jobs
                  </p>
                  {data.production_jobs_by_stage && (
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
            )}
          </div>

          {data?.orders_by_status && Object.keys(data.orders_by_status).length > 0 && (
            <Card className="mt-6">
              <CardHeader>
                <CardTitle className="text-base">Jobs by step</CardTitle>
              </CardHeader>
              <CardContent>
                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                  {Object.entries(data.orders_by_status).map(([status, total]) => (
                    <div
                      key={status}
                      className="flex items-center justify-between rounded-lg border border-border px-3 py-2 text-sm"
                    >
                      <span>{ORDER_STATUS_LABELS[status as OrderStatus] ?? status}</span>
                      <span className="font-semibold">{total}</span>
                    </div>
                  ))}
                </div>
              </CardContent>
            </Card>
          )}
        </>
      )}
    </PageContainer>
  );
}
