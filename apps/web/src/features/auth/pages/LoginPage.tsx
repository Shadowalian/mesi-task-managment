import { useEffect, useState } from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { useLocation, useNavigate } from "react-router-dom";
import { toast } from "sonner";
import { Button } from "@/components/ui/button";
import { useAuth } from "@/lib/auth/AuthContext";
import { getApiErrorMessage } from "@/lib/api/client";
import { wakeApi } from "@/features/auth/api";
import { loginSchema, type LoginFormValues } from "@/features/auth/schema";
import { cn } from "@/lib/utils/cn";

const fieldClass =
  "peer w-full rounded-2xl border border-black/10 bg-black/[0.06] px-4 pb-2.5 pt-6 text-[15px] font-medium text-black shadow-[inset_0_1px_0_rgba(255,255,255,0.35)] outline-none transition placeholder:text-transparent focus:border-black/35 focus:bg-white/55 focus:shadow-[0_0_0_4px_rgba(0,0,0,0.08)]";

const labelClass =
  "pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-black/45 transition-all peer-focus:top-2.5 peer-focus:translate-y-0 peer-focus:text-[11px] peer-focus:font-semibold peer-focus:tracking-wide peer-focus:text-black/70 peer-[:not(:placeholder-shown)]:top-2.5 peer-[:not(:placeholder-shown)]:translate-y-0 peer-[:not(:placeholder-shown)]:text-[11px] peer-[:not(:placeholder-shown)]:font-semibold peer-[:not(:placeholder-shown)]:tracking-wide peer-[:not(:placeholder-shown)]:text-black/70";

export function LoginPage() {
  const { login, status } = useAuth();
  const navigate = useNavigate();
  const location = useLocation();
  const from = (location.state as { from?: string } | null)?.from ?? "/dashboard";
  const [statusNote, setStatusNote] = useState<string | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<LoginFormValues>({
    resolver: zodResolver(loginSchema),
    defaultValues: { email: "", password: "", remember: true },
  });

  useEffect(() => {
    wakeApi();
  }, []);

  useEffect(() => {
    if (status === "authenticated") navigate(from, { replace: true });
  }, [status, navigate, from]);

  const onSubmit = async (values: LoginFormValues) => {
    setStatusNote("Signing in…");
    try {
      await login(values);
      toast.success("Welcome back!");
      // Prefetch dashboard chunk so post-login navigation does not hit a stale hash.
      void import("@/features/dashboard/pages/DashboardPage").catch(() => undefined);
      navigate(from, { replace: true });
    } catch (error) {
      toast.error(getApiErrorMessage(error, "Invalid credentials"));
    } finally {
      setStatusNote(null);
    }
  };

  return (
    <div className="rounded-[1.75rem] border border-white/35 bg-white/25 p-7 shadow-[0_24px_60px_-28px_rgba(0,0,0,0.45)] backdrop-blur-xl sm:p-8">
      <div className="mb-7 space-y-1.5">
        <h1 className="font-display text-3xl font-semibold tracking-tight text-black">Welcome</h1>
        <p className="text-sm text-black/60">Sign in with your work email to continue.</p>
      </div>

      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
        <div className="space-y-1.5">
          <div className="relative">
            <input
              id="email"
              type="email"
              autoComplete="email"
              placeholder="Email"
              className={cn(fieldClass, errors.email && "border-red-600/50 focus:shadow-[0_0_0_4px_rgba(185,28,28,0.15)]")}
              {...register("email")}
            />
            <label htmlFor="email" className={labelClass}>
              Email
            </label>
          </div>
          {errors.email && <p className="px-1 text-xs font-medium text-red-700">{errors.email.message}</p>}
        </div>

        <div className="space-y-1.5">
          <div className="relative">
            <input
              id="password"
              type="password"
              autoComplete="current-password"
              placeholder="Password"
              className={cn(fieldClass, errors.password && "border-red-600/50 focus:shadow-[0_0_0_4px_rgba(185,28,28,0.15)]")}
              {...register("password")}
            />
            <label htmlFor="password" className={labelClass}>
              Password
            </label>
          </div>
          {errors.password && <p className="px-1 text-xs font-medium text-red-700">{errors.password.message}</p>}
        </div>

        <label className="flex items-center gap-2.5 pt-1 text-sm text-black/70">
          <input
            type="checkbox"
            className="size-4 rounded border-black/30 bg-white/50 accent-black"
            {...register("remember")}
          />
          Remember me
        </label>

        <Button
          type="submit"
          disabled={isSubmitting}
          className="mt-2 h-12 w-full rounded-2xl border border-black/15 bg-black text-[15px] font-semibold text-[hsl(48_100%_55%)] shadow-lg shadow-black/25 transition hover:bg-black/90 hover:text-[hsl(48_100%_62%)]"
        >
          {isSubmitting ? "Signing in…" : "Sign in"}
        </Button>
        {statusNote ? (
          <p className="px-1 text-center text-xs font-medium text-black/55">{statusNote}</p>
        ) : null}
      </form>
    </div>
  );
}
