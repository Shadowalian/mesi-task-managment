import type { LucideIcon } from "lucide-react";
import {
  LayoutDashboard,
  Briefcase,
  Building2,
  UserCog,
  Settings,
  Layers,
  Pencil,
  ListTodo,
} from "lucide-react";
import type { Permission } from "./role-permission-matrix";
import type { RoleName } from "@/types/enums";

export interface NavItem {
  label: string;
  to: string;
  icon: LucideIcon;
  permission?: Permission;
  roles?: RoleName[];
  end?: boolean;
}

export interface NavSection {
  title?: string;
  items: NavItem[];
}

export const NAV_SECTIONS: NavSection[] = [
  {
    items: [
      {
        label: "My work",
        to: "/my-work",
        icon: ListTodo,
        roles: ["designer", "workshop_receptionist"],
      },
      {
        label: "Home",
        to: "/dashboard",
        icon: LayoutDashboard,
        end: true,
        roles: ["super_admin", "manager", "branch_receptionist"],
      },
      {
        label: "Jobs",
        to: "/orders",
        icon: Briefcase,
        roles: ["super_admin", "manager", "branch_receptionist"],
      },
      {
        label: "Design jobs",
        to: "/designs",
        icon: Pencil,
        roles: ["super_admin", "manager"],
      },
    ],
  },
  {
    title: "More",
    items: [
      {
        label: "Job types",
        to: "/job-types",
        icon: Layers,
        roles: ["super_admin", "manager"],
      },
      { label: "Locations", to: "/branches", icon: Building2, roles: ["super_admin", "manager"] },
      { label: "Team", to: "/users", icon: UserCog, permission: "users.manage" },
      {
        label: "Settings",
        to: "/settings",
        icon: Settings,
        roles: [
          "super_admin",
          "manager",
          "branch_receptionist",
          "designer",
          "workshop_receptionist",
        ],
      },
    ],
  },
];
