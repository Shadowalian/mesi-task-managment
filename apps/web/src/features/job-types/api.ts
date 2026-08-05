import { apiClient } from "@/lib/api/client";
import { unwrapPaginated, unwrapResource } from "@/lib/api/paginate";
import type { PaginatedResponse } from "@/types/api.types";
import type { JobType, Product } from "@/types/models";

export type JobTypePayload = {
  code: string;
  name: string;
  description?: string | null;
  is_active?: boolean;
};

export type ProductPayload = {
  job_type_id: number;
  code: string;
  name: string;
  unit: string;
  base_price?: number;
  requires_design?: boolean;
  is_active?: boolean;
  category?: string | null;
};

export async function fetchJobTypes(params?: { with_products?: boolean; active_only?: boolean }) {
  const { data } = await apiClient.get<PaginatedResponse<JobType>>("/job-types", {
    params: { per_page: 100, ...params },
  });
  return unwrapPaginated(data);
}

export async function createJobType(payload: JobTypePayload) {
  const { data } = await apiClient.post<{ data: JobType } | JobType>("/job-types", payload);
  return unwrapResource(data);
}

export async function updateJobType(id: number, payload: Partial<JobTypePayload>) {
  const { data } = await apiClient.put<{ data: JobType } | JobType>(`/job-types/${id}`, payload);
  return unwrapResource(data);
}

export async function deleteJobType(id: number) {
  await apiClient.delete(`/job-types/${id}`);
}

export async function fetchProducts(params?: { job_type_id?: number; active_only?: boolean }) {
  const { data } = await apiClient.get<PaginatedResponse<Product>>("/products", {
    params: { per_page: 100, ...params },
  });
  return unwrapPaginated(data).data;
}

export async function createProduct(payload: ProductPayload) {
  const { data } = await apiClient.post<{ data: Product } | Product>("/products", payload);
  return unwrapResource(data);
}

export async function updateProduct(id: number, payload: Partial<ProductPayload>) {
  const { data } = await apiClient.put<{ data: Product } | Product>(`/products/${id}`, payload);
  return unwrapResource(data);
}

export async function deleteProduct(id: number) {
  await apiClient.delete(`/products/${id}`);
}
