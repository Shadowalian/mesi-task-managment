import { apiClient } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import { ensureCsrfCookie } from "@/lib/api/csrf";
import type { LoginFormValues } from "./schema";
import type { User } from "@/types/models";

function normalizeUser(payload: unknown): User {
  const user = unwrapResource(payload as User | { data: User });
  return {
    ...user,
    roles: Array.isArray(user.roles) ? user.roles : [],
  };
}

export async function loginRequest(payload: LoginFormValues): Promise<User> {
  await ensureCsrfCookie();
  const { data } = await apiClient.post("/auth/login", payload);
  return normalizeUser(data);
}

export async function logoutRequest(): Promise<void> {
  await apiClient.post("/auth/logout");
}

export async function fetchCurrentUser(): Promise<User> {
  const { data } = await apiClient.get("/auth/me");
  return normalizeUser(data);
}
