import { apiClient } from "@/lib/api/client";
import { unwrapPaginated, unwrapResource } from "@/lib/api/paginate";
import type { ListQueryParams, PaginatedResponse } from "@/types/api.types";
import type { Invoice } from "@/types/models";

export async function fetchInvoices(params?: ListQueryParams) {
  const { data } = await apiClient.get<PaginatedResponse<Invoice>>("/invoices", { params });
  return unwrapPaginated(data);
}

export async function issueInvoice(id: number) {
  const { data } = await apiClient.post<{ data: Invoice } | Invoice>(`/invoices/${id}/issue`);
  return unwrapResource(data);
}

export async function voidInvoice(id: number, reason: string) {
  const { data } = await apiClient.post<{ data: Invoice } | Invoice>(`/invoices/${id}/void`, { reason });
  return unwrapResource(data);
}
