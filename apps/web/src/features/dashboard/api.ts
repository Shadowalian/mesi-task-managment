import { apiClient } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import type { OrderStatus } from "@/types/enums";

export interface DashboardData {
  orders_by_status: Partial<Record<OrderStatus, number>>;
  orders_total: number;
  orders_active: number;
  orders_overdue: number;
  design_requests_pending?: number;
  design_requests_in_progress?: number;
  design_requests_awaiting_review?: number;
  production_jobs_open?: number;
  production_jobs_by_stage?: Record<string, number>;
  revenue_total?: number;
  outstanding_balance?: number;
}

export async function fetchDashboard(): Promise<DashboardData> {
  const { data } = await apiClient.get<{ data: DashboardData } | DashboardData>("/dashboard");
  return unwrapResource(data);
}
