import type { RoleName } from "@/types/enums";

export type Permission =
  | "branches.manage"
  | "branches.view"
  | "users.manage"
  | "settings.manage"
  | "machines.view_status"
  | "customers.view"
  | "customers.manage"
  | "quotations.manage"
  | "orders.manage"
  | "orders.view"
  | "design.assign"
  | "design.claim"
  | "design.upload"
  | "design.approve"
  | "design.submit"
  | "production.advance"
  | "deliveries.manage"
  | "invoices.manage"
  | "reports.view_all"
  | "reports.view_own"
  | "reports.view_production"
  | "activity.view";

/**
 * Mirrors docs/rbac-matrix.md — used purely for client-side UX gating.
 * The API remains the source of truth for authorization.
 */
export const ROLE_PERMISSIONS: Record<RoleName, Permission[]> = {
  super_admin: [
    "branches.manage",
    "branches.view",
    "users.manage",
    "settings.manage",
    "machines.view_status",
    "customers.view",
    "customers.manage",
    "quotations.manage",
    "orders.manage",
    "orders.view",
    "design.assign",
    "design.upload",
    "design.approve",
    "production.advance",
    "deliveries.manage",
    "invoices.manage",
    "reports.view_all",
    "activity.view",
  ],
  // Manager is the top admin (same authority as super_admin).
  manager: [
    "branches.manage",
    "branches.view",
    "users.manage",
    "settings.manage",
    "machines.view_status",
    "customers.view",
    "customers.manage",
    "quotations.manage",
    "orders.manage",
    "orders.view",
    "design.assign",
    "design.upload",
    "design.approve",
    "production.advance",
    "deliveries.manage",
    "invoices.manage",
    "reports.view_all",
    "activity.view",
  ],
  branch_receptionist: [
    "branches.view",
    "customers.view",
    "customers.manage",
    "orders.manage",
    "orders.view",
    "design.assign",
    "design.approve",
    "deliveries.manage",
    "reports.view_own",
    "activity.view",
  ],
  designer: ["design.claim", "design.upload", "design.submit", "reports.view_own", "orders.view"],
  workshop_receptionist: [
    "machines.view_status",
    "production.advance",
    "orders.view",
    "deliveries.manage",
    "reports.view_production",
  ],
};

export function roleHasPermission(role: RoleName, permission: Permission): boolean {
  return ROLE_PERMISSIONS[role]?.includes(permission) ?? false;
}

export function rolesHavePermission(roles: RoleName[], permission: Permission): boolean {
  return roles.some((role) => roleHasPermission(role, permission));
}
