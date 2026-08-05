import { apiClient } from "@/lib/api/client";
import { unwrapPaginated, unwrapResource } from "@/lib/api/paginate";
import type { PaginatedResponse } from "@/types/api.types";
import type { Branch } from "@/types/models";
import type { BranchType } from "@/types/enums";

export type BranchPayload = {
  code: string;
  name: string;
  type: BranchType;
  phone?: string | null;
  address?: string | null;
  city?: string | null;
  timezone?: string;
  is_active?: boolean;
  manager_user_id?: number | null;
};

export async function fetchBranches() {
  const { data } = await apiClient.get<PaginatedResponse<Branch>>("/branches", { params: { per_page: 100 } });
  return unwrapPaginated(data);
}

export async function createBranch(payload: BranchPayload) {
  const { data } = await apiClient.post<{ data: Branch } | Branch>("/branches", payload);
  return unwrapResource(data);
}

export async function updateBranch(id: number, payload: Partial<BranchPayload>) {
  const { data } = await apiClient.put<{ data: Branch } | Branch>(`/branches/${id}`, payload);
  return unwrapResource(data);
}

export async function deleteBranch(id: number) {
  await apiClient.delete(`/branches/${id}`);
}
