import { apiClient } from "@/lib/api/client";

export type AppSettings = {
  company_name?: string;
  due_yellow_days?: number;
  due_red_days?: number;
  [key: string]: string | number | unknown;
};

export async function fetchSettings(): Promise<AppSettings> {
  const { data } = await apiClient.get<{ data: AppSettings }>("/settings", {
    params: { flat: 1 },
  });
  return data.data ?? {};
}

export async function saveSettings(payload: {
  company_name?: string;
  due_yellow_days?: number;
  due_red_days?: number;
}): Promise<AppSettings> {
  const { data } = await apiClient.put<{ data: AppSettings }>("/settings", payload);
  return data.data ?? {};
}
