import axios from "axios";
import { env } from "@/config/env";

const TOKEN_KEY = "printhouse_token";
const apiRoot = env.apiBaseUrl.replace(/\/$/, "");

export const apiClient = axios.create({
  baseURL: apiRoot ? `${apiRoot}/api/v1` : "/api/v1",
  withCredentials: false,
  timeout: 60_000,
  headers: {
    Accept: "application/json",
  },
});

export function getAuthToken(): string | null {
  return localStorage.getItem(TOKEN_KEY);
}

export function setAuthToken(token: string | null) {
  if (token) {
    localStorage.setItem(TOKEN_KEY, token);
    apiClient.defaults.headers.common.Authorization = `Bearer ${token}`;
  } else {
    localStorage.removeItem(TOKEN_KEY);
    delete apiClient.defaults.headers.common.Authorization;
  }
}

const existing = getAuthToken();
if (existing) {
  apiClient.defaults.headers.common.Authorization = `Bearer ${existing}`;
}

export type UnauthorizedHandler = () => void;

let onUnauthorized: UnauthorizedHandler | null = null;

export function registerUnauthorizedHandler(handler: UnauthorizedHandler) {
  onUnauthorized = handler;
}

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error?.response?.status === 401) {
      setAuthToken(null);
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
    if (
      error.code === "ERR_NETWORK" ||
      error.code === "ECONNABORTED" ||
      error.message === "Network Error" ||
      error.message?.toLowerCase().includes("timeout")
    ) {
      return "Cannot reach the server. It may be waking up — wait a few seconds and try again.";
    }
    if (error.response?.status === 500) {
      return "Server error on this step. Try again, or ask the manager to check the job.";
    }
  }
  if (error instanceof Error && error.message) return error.message;
  return fallback;
}

export function getApiFieldErrors(error: unknown): Record<string, string[]> | null {
  if (axios.isAxiosError(error)) {
    const errors = error.response?.data?.errors;
    if (errors && typeof errors === "object") return errors as Record<string, string[]>;
  }
  return null;
}
