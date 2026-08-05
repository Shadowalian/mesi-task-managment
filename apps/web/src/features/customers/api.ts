import { apiClient } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import type { Customer } from "@/types/models";

export async function createCustomer(payload: Partial<Customer>) {
  const { data } = await apiClient.post<{ data: Customer } | Customer>("/customers", payload);
  return unwrapResource(data);
}
