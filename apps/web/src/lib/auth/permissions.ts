import { rolesHavePermission, type Permission } from "@/config/role-permission-matrix";
import type { RoleName } from "@/types/enums";
import type { User } from "@/types/models";

export function userHasPermission(user: User | null | undefined, permission: Permission): boolean {
  if (!user) return false;
  return rolesHavePermission(user.roles ?? [], permission);
}

export function userHasRole(user: User | null | undefined, role: RoleName): boolean {
  return !!user?.roles?.includes(role);
}

export function userHasAnyRole(user: User | null | undefined, roles: RoleName[]): boolean {
  return !!user && roles.some((role) => user.roles?.includes(role));
}
