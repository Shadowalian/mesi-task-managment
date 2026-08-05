import { Navigate, Outlet } from "react-router-dom";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasAnyRole } from "@/lib/auth/permissions";
import type { RoleName } from "@/types/enums";

export function RequireRole({ roles, fallback = "/dashboard" }: { roles: RoleName[]; fallback?: string }) {
  const { user } = useAuth();

  if (!userHasAnyRole(user, roles)) {
    return <Navigate to={fallback} replace />;
  }

  return <Outlet />;
}
