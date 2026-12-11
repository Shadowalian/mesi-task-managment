import { apiClient } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import type { OrderStatus } from "@/types/enums";

export type DashboardFocus = "manager" | "receptionist" | "designer" | "workshop" | "default";

export interface DashboardJobDateRow {
  id: number;
  number: string;
  due_date: string;
  status: OrderStatus | string;
  customer_name?: string | null;
  days_late?: number;
  days_until?: number;
}

export interface DashboardData {
  focus: DashboardFocus;
  orders_by_status: Partial<Record<OrderStatus, number>>;
  orders_total: number;
  orders_active: number;
  orders_overdue: number;
  overdue_total_days: number;
  overdue_oldest_due_date?: string | null;
  overdue_jobs: DashboardJobDateRow[];
  upcoming_due: DashboardJobDateRow[];
  next_due_date?: string | null;
  design_requests_pending?: number;
  design_requests_in_progress?: number;
  design_requests_awaiting_review?: number;
  design_requests_changes_requested?: number;
  production_jobs_open?: number;
  production_jobs_by_stage?: Record<string, number>;
  advances_total_paid?: number;
  advances_today_total?: number;
  jobs_with_advance?: number;
  recent_advances?: Array<{
    id: number;
    number: string;
    customer_name?: string | null;
    currency: string;
    total: number;
    paid_amount: number;
    balance_due: number;
    updated_at?: string | null;
  }>;
}

export async function fetchDashboard(): Promise<DashboardData> {
  const { data } = await apiClient.get<{ data: DashboardData } | DashboardData>("/dashboard");
  return unwrapResource(data);
}
