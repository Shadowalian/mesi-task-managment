import { apiClient } from "@/lib/api/client";
import { unwrapPaginated } from "@/lib/api/paginate";
import type { PaginatedResponse } from "@/types/api.types";
import type { Product } from "@/types/models";

export async function fetchProducts(params?: { job_type_id?: number; active_only?: boolean }) {
  const { data } = await apiClient.get<PaginatedResponse<Product>>("/products", {
    params: { per_page: 100, ...params },
  });
  return unwrapPaginated(data).data;
}
