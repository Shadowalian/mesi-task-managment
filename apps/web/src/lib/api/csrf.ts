import { apiClient } from "./client";
import { env } from "@/config/env";

let csrfPrimed = false;

/**
 * Sanctum SPA auth requires an initial call to obtain the XSRF-TOKEN cookie
 * before any state-changing request (login, etc).
 */
export async function ensureCsrfCookie(): Promise<void> {
  if (csrfPrimed) return;
  const root = env.apiBaseUrl.replace(/\/$/, "");
  await apiClient.get("/sanctum/csrf-cookie", { baseURL: root || "/" });
  csrfPrimed = true;
}

export function resetCsrfState(): void {
  csrfPrimed = false;
}
