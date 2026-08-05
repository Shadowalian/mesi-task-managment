import { apiClient } from "@/lib/api/client";

export interface SalesSummary {
  from: string;
  to: string;
  invoice_count: number;
  total_billed: number;
  total_collected: number;
  outstanding: number;
  by_branch: Array<{
    branch_id: number;
    total_billed: number;
    total_collected: number;
  }>;
}

export interface ProductionSummary {
  jobs_total: number;
  jobs_open: number;
  jobs_completed: number;
  by_stage: Record<string, number> | Array<{ stage: string; total: number }>;
}

export interface BranchComparisonRow {
  branch_id: number;
  branch_code: string;
  branch_name: string;
  orders_total: number;
  orders_active: number;
  revenue_collected: number;
  production_jobs_open: number;
}

function asObject<T extends object>(payload: unknown): T | null {
  if (!payload || typeof payload !== "object" || Array.isArray(payload)) return null;
  if ("data" in payload) {
    const inner = (payload as { data: unknown }).data;
    if (inner && typeof inner === "object" && !Array.isArray(inner)) return inner as T;
  }
  return payload as T;
}

function asArray<T>(payload: unknown): T[] {
  if (Array.isArray(payload)) return payload;
  if (payload && typeof payload === "object" && "data" in payload) {
    const inner = (payload as { data: unknown }).data;
    if (Array.isArray(inner)) return inner as T[];
  }
  return [];
}

export async function fetchSalesReport(params?: { from?: string; to?: string }) {
  const { data } = await apiClient.get("/reports/sales", { params });
  return asObject<SalesSummary>(data);
}

export async function fetchProductionReport() {
  const { data } = await apiClient.get("/reports/production");
  return asObject<ProductionSummary>(data);
}

export async function fetchBranchComparisonReport() {
  const { data } = await apiClient.get("/reports/branch-comparison");
  return asArray<BranchComparisonRow>(data);
}

export function productionStageRows(summary: ProductionSummary | null | undefined) {
  if (!summary?.by_stage) return [];
  if (Array.isArray(summary.by_stage)) {
    return summary.by_stage.map((row) => ({
      stage: String(row.stage).replace(/_/g, " "),
      jobs: Number(row.total) || 0,
    }));
  }
  return Object.entries(summary.by_stage).map(([stage, jobs]) => ({
    stage: stage.replace(/_/g, " "),
    jobs: Number(jobs) || 0,
  }));
}
