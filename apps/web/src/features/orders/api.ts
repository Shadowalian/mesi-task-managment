import { apiClient } from "@/lib/api/client";
import { unwrapPaginated, unwrapResource } from "@/lib/api/paginate";
import type { ListQueryParams, PaginatedResponse } from "@/types/api.types";
import type { Order, OrderStatusHistory } from "@/types/models";
import type { OrderStatus } from "@/types/enums";

export interface CreateOrderPayload {
  customer_id: number;
  priority?: string;
  source?: string;
  notes?: string;
  currency?: string;
  due_date?: string;
  promised_at?: string;
  assigned_receptionist_id?: number | null;
  advance_amount?: number;
  quoted_total?: number;
  items: Array<{
    product_id: number;
    description?: string;
    qty: number;
    unit: string;
    unit_price?: number;
    width?: number;
    height?: number;
    requires_design?: boolean;
  }>;
}

export async function fetchOrders(params?: ListQueryParams) {
  const { data } = await apiClient.get<PaginatedResponse<Order>>("/orders", { params });
  return unwrapPaginated(data);
}

export async function fetchOrder(id: number | string) {
  const { data } = await apiClient.get<{ data: Order } | Order>(`/orders/${id}`);
  return unwrapResource(data);
}

export async function createOrder(payload: CreateOrderPayload) {
  const { data } = await apiClient.post<{ data: Order } | Order>("/orders", payload);
  return unwrapResource(data);
}

export async function updateOrder(
  id: number | string,
  payload: {
    assigned_receptionist_id?: number | null;
    priority?: string;
    due_date?: string | null;
    notes?: string | null;
  }
) {
  const { data } = await apiClient.put<{ data: Order } | Order>(`/orders/${id}`, payload);
  return unwrapResource(data);
}

export async function assignOrderReceptionist(id: number | string, receptionistId: number | null) {
  return updateOrder(id, { assigned_receptionist_id: receptionistId });
}

export async function submitOrder(id: number) {
  const { data } = await apiClient.post<{ data: Order } | Order>(`/orders/${id}/submit`);
  return unwrapResource(data);
}

export async function confirmOrder(id: number) {
  const { data } = await apiClient.post<{ data: Order } | Order>(`/orders/${id}/confirm`);
  return unwrapResource(data);
}

export async function startOrder(id: number, reason?: string) {
  const { data } = await apiClient.post<{ data: Order } | Order>(`/orders/${id}/start`, { reason });
  return unwrapResource(data);
}

export async function recordOrderAdvance(
  id: number | string,
  payload: { amount: number; notes?: string }
) {
  const { data } = await apiClient.post<{ data: Order } | Order>(`/orders/${id}/advance-payment`, payload);
  return unwrapResource(data);
}

export async function transitionOrder(id: number, status: OrderStatus, reason?: string) {
  const { data } = await apiClient.post<{ data: Order } | Order>(`/orders/${id}/status`, { status, reason });
  return unwrapResource(data);
}

export async function cancelOrder(id: number, reason: string) {
  const { data } = await apiClient.post<{ data: Order } | Order>(`/orders/${id}/cancel`, { reason });
  return unwrapResource(data);
}

export async function fetchOrderHistory(id: number) {
  const { data } = await apiClient.get<{ data: OrderStatusHistory[] } | OrderStatusHistory[]>(`/orders/${id}/history`);
  return Array.isArray(data) ? data : data.data ?? [];
}

export async function fetchOrderTimeline(id: number) {
  const { data } = await apiClient.get<{ data: Array<{ id: number; title: string; description?: string; created_at: string }> }>(
    `/orders/${id}/timeline`
  );
  return data.data ?? [];
}
