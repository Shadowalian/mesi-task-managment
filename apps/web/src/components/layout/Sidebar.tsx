import { NavLink } from "react-router-dom";
import { Printer } from "lucide-react";
import { NAV_SECTIONS } from "@/config/nav-config";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasPermission } from "@/lib/auth/permissions";
import { cn } from "@/lib/utils/cn";

export function Sidebar({ onNavigate }: { onNavigate?: () => void }) {
  const { user } = useAuth();

  return (
    <div className="flex h-full flex-col bg-sidebar text-sidebar-foreground">
      <div className="flex items-center gap-2 px-6 py-6">
        <div className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
          <Printer className="size-5" />
        </div>
        <div>
          <p className="font-display text-lg font-semibold leading-tight text-sidebar-foreground">PrintHouse</p>
          <p className="text-[11px] uppercase tracking-wider text-muted-foreground">Print shop helper</p>
        </div>
      </div>

      <nav className="flex-1 space-y-6 overflow-y-auto scrollbar-thin px-3 pb-6">
        {NAV_SECTIONS.map((section, idx) => {
          const items = section.items.filter((item) => {
            if (item.roles?.length) {
              const userRoles = user?.roles ?? [];
              if (!item.roles.some((role) => userRoles.includes(role))) return false;
            }
            if (item.permission && !userHasPermission(user, item.permission)) return false;
            return true;
          });
          if (items.length === 0) return null;
          return (
            <div key={idx}>
              {section.title && (
                <p className="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">
                  {section.title}
                </p>
              )}
              <div className="space-y-0.5">
                {items.map((item) => (
                  <NavLink
                    key={item.to}
                    to={item.to}
                    end={item.end}
                    onClick={onNavigate}
                    className={({ isActive }) =>
                      cn(
                        "group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition-colors",
                        isActive
                          ? "bg-secondary text-primary"
                          : "text-muted-foreground hover:bg-muted hover:text-foreground"
                      )
                    }
                  >
                    {({ isActive }: { isActive: boolean }) => (
                      <>
                        <span
                          className={cn(
                            "h-4 w-0.5 rounded-full bg-primary transition-opacity",
                            isActive ? "opacity-100" : "opacity-0"
                          )}
                        />
                        <item.icon className="size-4 shrink-0" />
                        <span className="truncate">{item.label}</span>
                      </>
                    )}
                  </NavLink>
                ))}
              </div>
            </div>
          );
        })}
      </nav>

      <div className="border-t border-sidebar-border px-4 py-4 text-[11px] text-muted-foreground">
        Simple tools for your print shop
      </div>
    </div>
  );
}
