import { Outlet } from "react-router-dom";

export function AuthLayout() {
  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-[hsl(48_100%_55%)] via-[hsl(48_100%_48%)] to-black px-4 py-10 sm:px-8">
      <div className="pointer-events-none absolute -left-24 -top-24 size-[28rem] rounded-full bg-white/20 blur-3xl" />
      <div className="pointer-events-none absolute -bottom-32 -right-16 size-[26rem] rounded-full bg-black/35 blur-3xl" />
      <div className="pointer-events-none absolute bottom-1/4 left-1/3 size-64 rounded-full bg-[hsl(48_100%_70%/0.35)] blur-3xl" />

      <div className="relative z-10 grid w-full max-w-5xl items-center gap-10 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16">
        <div className="hidden flex-col items-start text-black lg:flex">
          <div className="mb-8 flex items-center gap-3">
            <img src="/mesi-logo.png" alt="MESI" className="size-14 rounded-2xl object-cover shadow-lg shadow-black/25" />
            <div>
              <p className="font-display text-3xl font-semibold tracking-tight">MESI</p>
              <p className="text-sm text-black/65">Printing Press, Advertising & Packaging</p>
            </div>
          </div>
          <img
            src="/mesi-logo.png"
            alt=""
            className="mb-8 max-h-[min(340px,42vh)] w-auto max-w-[90%] drop-shadow-2xl"
          />
          <h2 className="font-display max-w-md text-3xl font-semibold leading-tight">
            Take the job. Send to design. Print. Give to the customer.
          </h2>
          <p className="mt-3 max-w-md text-black/70">
            Same simple path at head office or any branch — fewer clicks, clearer words.
          </p>
        </div>

        <div className="w-full max-w-md justify-self-center lg:justify-self-end">
          <div className="mb-7 flex items-center gap-3 lg:hidden">
            <img src="/mesi-logo.png" alt="MESI" className="size-12 rounded-xl object-cover shadow-md shadow-black/20" />
            <span className="font-display text-2xl font-semibold text-black">MESI</span>
          </div>
          <Outlet />
        </div>
      </div>
    </div>
  );
}
