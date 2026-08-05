import { apiClient } from "@/lib/api/client";
import type { AppNotification } from "@/types/models";

export async function fetchNotifications(): Promise<AppNotification[]> {
  const { data } = await apiClient.get<{ data: AppNotification[] } | AppNotification[]>("/notifications");
  return Array.isArray(data) ? data : data.data ?? [];
}

export async function markNotificationRead(id: string): Promise<void> {
  await apiClient.post(`/notifications/${id}/read`);
}

export async function markAllNotificationsRead(): Promise<void> {
  await apiClient.post(`/notifications/read-all`);
}
