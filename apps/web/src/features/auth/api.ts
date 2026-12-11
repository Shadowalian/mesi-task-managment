import axios from "axios";
import { apiClient, setAuthToken } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import { env } from "@/config/env";
import type { LoginFormValues } from "./schema";
import type { User } from "@/types/models";

function normalizeUser(payload: unknown): User {
  const user = unwrapResource(payload as User | { data: User });
  return {
    ...user,
    roles: Array.isArray(user.roles) ? user.roles : [],
  };
}

function isTransientNetworkError(error: unknown): boolean {
  if (!axios.isAxiosError(error)) return false;
  if (error.response) return false;
  return (
    error.code === "ERR_NETWORK" ||
    error.code === "ECONNABORTED" ||
    error.message === "Network Error" ||
    error.message.toLowerCase().includes("timeout")
  );
}

/** Ping Railway so cold start happens before (or during) the password check. */
export function wakeApi(): void {
  const root = env.apiBaseUrl.replace(/\/$/, "");
  if (!root) return;
  void fetch(`${root}/up`, { cache: "no-store", mode: "cors" }).catch(() => undefined);
}

export async function loginRequest(payload: LoginFormValues): Promise<User> {
  wakeApi();

  const attempt = async () => {
    const { data } = await apiClient.post<{ data: User; token: string }>("/auth/login", payload);
    if (!data.token) {
      throw new Error("Login succeeded but no token was returned.");
    }
    setAuthToken(data.token);
    return normalizeUser(data);
  };

  let lastError: unknown;
  for (let i = 0; i < 4; i += 1) {
    try {
      return await attempt();
    } catch (error) {
      lastError = error;
      if (!isTransientNetworkError(error) || i === 3) break;
      wakeApi();
      await new Promise((resolve) => window.setTimeout(resolve, 2000 * (i + 1)));
    }
  }
  throw lastError;
}

export async function logoutRequest(): Promise<void> {
  try {
    await apiClient.post("/auth/logout");
  } finally {
    setAuthToken(null);
  }
}

export async function fetchCurrentUser(): Promise<User> {
  const { data } = await apiClient.get("/auth/me");
  return normalizeUser(data);
}
