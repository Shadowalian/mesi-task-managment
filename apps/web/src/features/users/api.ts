import { apiClient } from "@/lib/api/client";
import { unwrapPaginated, unwrapResource } from "@/lib/api/paginate";
import type { PaginatedResponse } from "@/types/api.types";
import type { User } from "@/types/models";
import type { RoleName } from "@/types/enums";

export type UserPayload = {
  name: string;
  email: string;
  password?: string;
  phone?: string | null;
  branch_id?: number | null;
  branch_ids?: number[];
  is_active?: boolean;
  roles?: RoleName[];
};

export async function fetchUsers() {
  const { data } = await apiClient.get<PaginatedResponse<User>>("/users", { params: { per_page: 100 } });
  return unwrapPaginated(data);
}

export async function createUser(payload: UserPayload) {
  const { data } = await apiClient.post<{ data: User } | User>("/users", payload);
  return unwrapResource(data);
}

export async function updateUser(id: number, payload: Partial<UserPayload>) {
  const { data } = await apiClient.put<{ data: User } | User>(`/users/${id}`, payload);
  return unwrapResource(data);
}

export async function deleteUser(id: number) {
  await apiClient.delete(`/users/${id}`);
}

export async function updateUserStatus(id: number, is_active: boolean) {
  const { data } = await apiClient.put<{ data: User } | User>(`/users/${id}/status`, { is_active });
  return unwrapResource(data);
}
