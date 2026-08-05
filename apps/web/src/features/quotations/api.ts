import { apiClient } from "@/lib/api/client";
import { unwrapPaginated, unwrapResource } from "@/lib/api/paginate";
import type { ListQueryParams, PaginatedResponse } from "@/types/api.types";
import type { Quotation } from "@/types/models";

export async function fetchQuotations(params?: ListQueryParams) {
  const { data } = await apiClient.get<PaginatedResponse<Quotation>>("/quotations", { params });
  return unwrapPaginated(data);
}

export async function sendQuotation(id: number) {
  const { data } = await apiClient.post<{ data: Quotation } | Quotation>(`/quotations/${id}/send`);
  return unwrapResource(data);
}

export async function acceptQuotation(id: number) {
  const { data } = await apiClient.post<{ data: Quotation } | Quotation>(`/quotations/${id}/accept`);
  return unwrapResource(data);
}

export async function rejectQuotation(id: number, note?: string) {
  const { data } = await apiClient.post<{ data: Quotation } | Quotation>(`/quotations/${id}/reject`, { note });
  return unwrapResource(data);
}
