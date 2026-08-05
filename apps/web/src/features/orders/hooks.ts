import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import type { ListQueryParams } from "@/types/api.types";
import type { OrderStatus } from "@/types/enums";
import {
  cancelOrder,
  confirmOrder,
  createOrder,
  fetchOrder,
  fetchOrderHistory,
  fetchOrderTimeline,
  fetchOrders,
  submitOrder,
  transitionOrder,
  type CreateOrderPayload,
} from "./api";

export function useOrders(params?: ListQueryParams) {
  return useQuery({ queryKey: ["orders", params], queryFn: () => fetchOrders(params) });
}

export function useOrder(id: number | string | undefined) {
  return useQuery({
    queryKey: ["orders", id],
    queryFn: () => fetchOrder(id!),
    enabled: !!id,
  });
}

export function useOrderHistory(id: number | undefined) {
  return useQuery({
    queryKey: ["orders", id, "history"],
    queryFn: () => fetchOrderHistory(id!),
    enabled: !!id,
  });
}

export function useOrderTimeline(id: number | undefined) {
  return useQuery({
    queryKey: ["orders", id, "timeline"],
    queryFn: () => fetchOrderTimeline(id!),
    enabled: !!id,
  });
}

export function useCreateOrder() {
  const qc = useQueryClient();
  return useMutation({
    mutationFn: (payload: CreateOrderPayload) => createOrder(payload),
    onSuccess: () => qc.invalidateQueries({ queryKey: ["orders"] }),
  });
}

export function useOrderActions(id: number) {
  const qc = useQueryClient();
  const invalidate = () => {
    qc.invalidateQueries({ queryKey: ["orders"] });
    qc.invalidateQueries({ queryKey: ["orders", id] });
  };

  return {
    submit: useMutation({ mutationFn: () => submitOrder(id), onSuccess: invalidate }),
    confirm: useMutation({ mutationFn: () => confirmOrder(id), onSuccess: invalidate }),
    transition: useMutation({
      mutationFn: ({ status, reason }: { status: OrderStatus; reason?: string }) => transitionOrder(id, status, reason),
      onSuccess: invalidate,
    }),
    cancel: useMutation({
      mutationFn: (reason: string) => cancelOrder(id, reason),
      onSuccess: invalidate,
    }),
  };
}
