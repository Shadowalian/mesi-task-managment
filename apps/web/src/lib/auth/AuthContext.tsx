import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from "react";
import { fetchCurrentUser, loginRequest, logoutRequest } from "@/features/auth/api";
import { getAuthToken, registerUnauthorizedHandler, setAuthToken } from "@/lib/api/client";
import type { LoginFormValues } from "@/features/auth/schema";
import type { User } from "@/types/models";

interface AuthContextValue {
  user: User | null;
  status: "idle" | "loading" | "authenticated" | "unauthenticated";
  isLoading: boolean;
  login: (values: LoginFormValues) => Promise<void>;
  logout: () => Promise<void>;
  refresh: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  const [status, setStatus] = useState<AuthContextValue["status"]>("idle");

  const login = useCallback(async (values: LoginFormValues) => {
    const me = await loginRequest(values);
    if (!me?.id || !me?.name) {
      throw new Error("Login succeeded but user profile was incomplete.");
    }
    setUser(me);
    setStatus("authenticated");
  }, []);

  const refresh = useCallback(async () => {
    if (!getAuthToken()) {
      setUser(null);
      setStatus("unauthenticated");
      return;
    }
    setStatus("loading");
    try {
      const me = await fetchCurrentUser();
      if (!me?.id) {
        throw new Error("Invalid session");
      }
      setUser(me);
      setStatus("authenticated");
    } catch {
      setAuthToken(null);
      setUser(null);
      setStatus("unauthenticated");
    }
  }, []);

  useEffect(() => {
    refresh();
  }, [refresh]);

  useEffect(() => {
    registerUnauthorizedHandler(() => {
      setAuthToken(null);
      setUser(null);
      setStatus("unauthenticated");
    });
  }, []);

  const logout = useCallback(async () => {
    try {
      await logoutRequest();
    } finally {
      setUser(null);
      setStatus("unauthenticated");
    }
  }, []);

  const value = useMemo<AuthContextValue>(
    () => ({ user, status, isLoading: status === "idle" || status === "loading", login, logout, refresh }),
    [user, status, login, logout, refresh]
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error("useAuth must be used within AuthProvider");
  return ctx;
}
