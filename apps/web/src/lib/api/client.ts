import axios from "axios";
import { env } from "@/config/env";

const apiRoot = env.apiBaseUrl.replace(/\/$/, "");

export const apiClient = axios.create({
  baseURL: apiRoot ? `${apiRoot}/api/v1` : "/api/v1",
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: "application/json",
  },
});

export type UnauthorizedHandler = () => void;

let onUnauthorized: UnauthorizedHandler | null = null;

export function registerUnauthorizedHandler(handler: UnauthorizedHandler) {
  onUnauthorized = handler;
}

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error?.response?.status === 401) {
      onUnauthorized?.();
    }
    return Promise.reject(error);
  }
);

export function getApiErrorMessage(error: unknown, fallback = "Something went wrong. Please try again."): string {
  if (axios.isAxiosError(error)) {
    const errors = error.response?.data?.errors;
    if (errors && typeof errors === "object") {
      const first = Object.values(errors as Record<string, string[]>).flat()[0];
      if (typeof first === "string" && first.length > 0) return first;
    }
    const message = error.response?.data?.message;
    if (typeof message === "string" && message.length > 0) return message;
    if (error.code === "ERR_NETWORK") return "Cannot reach the server. Showing offline data.";
  }
  return fallback;
}

export function getApiFieldErrors(error: unknown): Record<string, string[]> | null {
  if (axios.isAxiosError(error)) {
    const errors = error.response?.data?.errors;
    if (errors && typeof errors === "object") return errors as Record<string, string[]>;
  }
  return null;
}
