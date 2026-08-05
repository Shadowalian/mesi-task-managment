import { Outlet } from "react-router-dom";
import { Printer } from "lucide-react";

export function AuthLayout() {
  return (
    <div className="relative flex min-h-screen flex-col bg-background lg:flex-row">
      <div className="relative hidden flex-1 flex-col justify-between overflow-hidden bg-gradient-to-br from-primary via-primary to-[hsl(168_40%_28%)] p-10 text-primary-foreground lg:flex">
        <div className="relative z-10 flex items-center gap-3">
          <div className="flex size-11 items-center justify-center rounded-xl bg-white/15 backdrop-blur-sm">
            <Printer className="size-6" />
          </div>
          <div>
            <p className="font-display text-2xl font-semibold">PrintHouse</p>
            <p className="text-sm text-primary-foreground/70">For your print shop team</p>
          </div>
        </div>
        <div className="relative z-10 max-w-md space-y-4">
          <h2 className="font-display text-3xl font-semibold leading-tight">
            Take the job. Send to design. Print. Give to the customer.
          </h2>
          <p className="text-primary-foreground/75">
            Same simple path at head office or any branch — fewer clicks, clearer words.
          </p>
        </div>
        <div className="pointer-events-none absolute -right-24 -top-24 size-96 rounded-full bg-accent/25 blur-3xl" />
        <div className="pointer-events-none absolute -bottom-32 -left-16 size-80 rounded-full bg-white/10 blur-3xl" />
      </div>
      <div className="relative flex flex-1 items-center justify-center bg-[radial-gradient(ellipse_at_top,_hsl(178_49%_70%/0.18),_transparent_55%),linear-gradient(180deg,_hsl(160_33%_98%),_white)] p-6 sm:p-10">
        <div className="w-full max-w-md">
          <div className="mb-8 flex items-center gap-2 lg:hidden">
            <div className="flex size-9 items-center justify-center rounded-lg bg-primary text-primary-foreground">
              <Printer className="size-5" />
            </div>
            <span className="font-display text-xl font-semibold text-foreground">PrintHouse</span>
          </div>
          <Outlet />
        </div>
      </div>
    </div>
  );
}
