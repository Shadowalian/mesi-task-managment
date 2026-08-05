import { useEffect, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Link } from "react-router-dom";
import { toast } from "sonner";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Label } from "@/components/ui/label";
import { Input } from "@/components/ui/input";
import { useAuth } from "@/lib/auth/AuthContext";
import { useTheme } from "@/lib/theme/ThemeContext";
import { ROLE_LABELS } from "@/types/enums";
import { getApiErrorMessage } from "@/lib/api/client";
import { fetchSettings, saveSettings } from "@/features/settings/api";

export function SettingsPage() {
  const { user } = useAuth();
  const { theme, toggleTheme } = useTheme();
  const qc = useQueryClient();
  const canManageShop = user?.roles?.includes("super_admin") || user?.roles?.includes("manager");

  const { data: settings } = useQuery({
    queryKey: ["settings", "flat"],
    queryFn: fetchSettings,
    retry: 0,
    enabled: canManageShop,
  });

  const [companyName, setCompanyName] = useState("");
  const [yellowDays, setYellowDays] = useState(3);
  const [redDays, setRedDays] = useState(1);

  useEffect(() => {
    if (!settings) return;
    setCompanyName(String(settings.company_name ?? ""));
    setYellowDays(Number(settings.due_yellow_days ?? 3));
    setRedDays(Number(settings.due_red_days ?? 1));
  }, [settings]);

  const save = useMutation({
    mutationFn: () =>
      saveSettings({
        company_name: companyName,
        due_yellow_days: yellowDays,
        due_red_days: redDays,
      }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["settings"] });
      toast.success("Settings saved");
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  return (
    <PageContainer>
      <PageHeader title="Settings" description="Profile and application preferences." />
      <div className="grid max-w-2xl gap-6">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Profile</CardTitle>
          </CardHeader>
          <CardContent className="space-y-2 text-sm">
            <div className="flex justify-between">
              <span className="text-muted-foreground">Name</span>
              <span>{user?.name}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-muted-foreground">Email</span>
              <span>{user?.email}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-muted-foreground">Role</span>
              <span>{user?.roles?.map((r) => ROLE_LABELS[r]).join(", ")}</span>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">Appearance</CardTitle>
          </CardHeader>
          <CardContent>
            <Button variant="outline" onClick={toggleTheme}>
              Switch to {theme === "dark" ? "light" : "dark"} mode
            </Button>
          </CardContent>
        </Card>

        {canManageShop ? (
          <>
            <Card>
              <CardHeader>
                <CardTitle className="text-base">Job settings</CardTitle>
              </CardHeader>
              <CardContent className="space-y-3">
                <div className="space-y-1">
                  <Label htmlFor="company_name">Company name</Label>
                  <Input
                    id="company_name"
                    value={companyName}
                    onChange={(e) => setCompanyName(e.target.value)}
                  />
                </div>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle className="text-base">Due date colors</CardTitle>
              </CardHeader>
              <CardContent className="space-y-4">
                <p className="text-sm text-muted-foreground">
                  Jobs turn yellow and red as the due date gets closer. Green is normal.
                </p>
                <div className="grid gap-3 sm:grid-cols-2">
                  <div className="space-y-1">
                    <Label htmlFor="due_yellow_days">Yellow within (days)</Label>
                    <Input
                      id="due_yellow_days"
                      type="number"
                      min={0}
                      value={yellowDays}
                      onChange={(e) => setYellowDays(Number(e.target.value))}
                    />
                  </div>
                  <div className="space-y-1">
                    <Label htmlFor="due_red_days">Red within (days)</Label>
                    <Input
                      id="due_red_days"
                      type="number"
                      min={0}
                      value={redDays}
                      onChange={(e) => setRedDays(Number(e.target.value))}
                    />
                  </div>
                </div>
                <div className="flex flex-wrap gap-2 text-xs">
                  <span className="rounded-full bg-emerald-500/15 px-2.5 py-1 text-emerald-700 dark:text-emerald-300">
                    Green = more than {yellowDays} days left
                  </span>
                  <span className="rounded-full bg-amber-500/15 px-2.5 py-1 text-amber-700 dark:text-amber-300">
                    Yellow = {redDays + 1}–{yellowDays} days left
                  </span>
                  <span className="rounded-full bg-destructive/15 px-2.5 py-1 text-destructive">
                    Red = {redDays} days left or overdue
                  </span>
                </div>
                <Button size="sm" onClick={() => save.mutate()} disabled={save.isPending}>
                  Save settings
                </Button>
              </CardContent>
            </Card>

            <Card>
              <CardHeader>
                <CardTitle className="text-base">Job types & products</CardTitle>
              </CardHeader>
              <CardContent className="space-y-3">
                <p className="text-sm text-muted-foreground">
                  Managers create job types and assign products under each type. Reception picks type
                  → product when starting a job.
                </p>
                <Link to="/job-types">
                  <Button size="sm" variant="outline">
                    Manage job types
                  </Button>
                </Link>
              </CardContent>
            </Card>
          </>
        ) : (
          <Card>
            <CardHeader>
              <CardTitle className="text-base">Shop setup</CardTitle>
            </CardHeader>
            <CardContent>
              <p className="text-sm text-muted-foreground">
                Only the manager can change job settings, due date colors, job types, and products.
              </p>
            </CardContent>
          </Card>
        )}
      </div>
    </PageContainer>
  );
}
