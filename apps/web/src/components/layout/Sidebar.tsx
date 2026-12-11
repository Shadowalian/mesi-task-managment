import { NavLink } from "react-router-dom";
import { NAV_SECTIONS } from "@/config/nav-config";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasPermission } from "@/lib/auth/permissions";
import { cn } from "@/lib/utils/cn";

export function Sidebar({ onNavigate }: { onNavigate?: () => void }) {
  const { user } = useAuth();

  return (
    <div className="candy-nav flex h-full flex-col text-sidebar-foreground">
      <div className="flex items-center gap-3 px-5 py-5">
        <img
          src="/mesi-logo.png"
          alt="MESI"
          className="size-12 shrink-0 rounded-xl object-cover shadow-md shadow-black/30"
        />
        <div>
          <p className="font-display text-lg font-semibold leading-tight text-black dark:text-primary">
            MESI
          </p>
          <p className="text-[11px] uppercase tracking-wider text-black/60 dark:text-primary/70">
            Print shop helper
          </p>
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
                <p className="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-black/50 dark:text-primary/55">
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
                        "group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-all",
                        isActive
                          ? "bg-black text-primary shadow-md shadow-black/25"
                          : "text-black/75 hover:bg-black/10 hover:text-black dark:text-primary/75 dark:hover:bg-primary/15 dark:hover:text-primary"
                      )
                    }
                  >
                    {({ isActive }: { isActive: boolean }) => (
                      <>
                        <span
                          className={cn(
                            "h-4 w-0.5 rounded-full bg-black transition-opacity dark:bg-primary",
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

      <div className="border-t border-black/20 px-4 py-4 text-[11px] text-black/55 dark:border-primary/25 dark:text-primary/60">
        Simple tools for your print shop
      </div>
    </div>
  );
}
