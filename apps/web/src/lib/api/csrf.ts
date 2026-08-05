import { apiClient } from "./client";

let csrfPrimed = false;

/**
 * Sanctum SPA auth requires an initial call to obtain the XSRF-TOKEN cookie
 * before any state-changing request (login, etc).
 */
export async function ensureCsrfCookie(): Promise<void> {
  if (csrfPrimed) return;
  await apiClient.get("/sanctum/csrf-cookie", { baseURL: "/" });
  csrfPrimed = true;
}

export function resetCsrfState(): void {
  csrfPrimed = false;
}
