import type { PaginatedResponse } from "@/types/api.types";

export function unwrapPaginated<T>(payload: PaginatedResponse<T> | { data: T[] } | T[]): {
  data: T[];
  meta?: PaginatedResponse<T>["meta"];
} {
  if (Array.isArray(payload)) return { data: payload };
  if ("meta" in payload && Array.isArray(payload.data)) {
    return { data: payload.data, meta: payload.meta };
  }
  if ("data" in payload && Array.isArray(payload.data)) {
    return { data: payload.data };
  }
  return { data: [] };
}

export function unwrapResource<T>(payload: T | { data: T }): T {
  if (payload && typeof payload === "object" && "data" in payload) {
    return (payload as { data: T }).data;
  }
  return payload as T;
}
