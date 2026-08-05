import { apiClient } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import type { ProductionJob } from "@/types/models";

export interface ProductionBoardColumn {
  stage: string;
  label: string;
  jobs: ProductionJob[];
}

export async function fetchProductionBoard() {
  const { data } = await apiClient.get<{ data: ProductionBoardColumn[] }>("/production/board");
  return data.data ?? [];
}

export async function fetchProductionJob(id: number | string) {
  const { data } = await apiClient.get<{ data: ProductionJob } | ProductionJob>(`/production/jobs/${id}`);
  return unwrapResource(data);
}

export async function advanceProductionJob(id: number, payload?: { qty_ok?: number; notes?: string }) {
  const { data } = await apiClient.post<{ data: ProductionJob } | ProductionJob>(`/production/jobs/${id}/advance`, payload);
  return unwrapResource(data);
}

export async function assignProductionJob(id: number, assigned_to: number) {
  const { data } = await apiClient.post<{ data: ProductionJob } | ProductionJob>(`/production/jobs/${id}/assign`, {
    assigned_to,
  });
  return unwrapResource(data);
}
