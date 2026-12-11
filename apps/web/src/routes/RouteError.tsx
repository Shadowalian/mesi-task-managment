import { isRouteErrorResponse, useNavigate, useRouteError } from "react-router-dom";
import { Button } from "@/components/ui/button";
import { PageContainer } from "@/components/layout/PageContainer";

function isChunkLoadError(error: unknown): boolean {
  const message =
    error instanceof Error
      ? error.message
      : typeof error === "string"
        ? error
        : "";
  return (
    message.includes("Failed to fetch dynamically imported module") ||
    message.includes("Importing a module script failed") ||
    message.includes("error loading dynamically imported module")
  );
}

export function RouteError() {
  const error = useRouteError();
  const navigate = useNavigate();

  if (isChunkLoadError(error)) {
    window.location.reload();
    return (
      <PageContainer>
        <p className="text-sm text-muted-foreground">Updating the app…</p>
      </PageContainer>
    );
  }

  const message = isRouteErrorResponse(error)
    ? error.statusText || "Something went wrong."
    : error instanceof Error
      ? error.message
      : "Something went wrong.";

  return (
    <PageContainer>
      <div className="mx-auto max-w-md space-y-4 py-16 text-center">
        <h1 className="font-display text-2xl font-semibold">Something went wrong</h1>
        <p className="text-sm text-muted-foreground">{message}</p>
        <div className="flex justify-center gap-2">
          <Button variant="outline" onClick={() => window.location.reload()}>
            Reload
          </Button>
          <Button onClick={() => navigate("/dashboard", { replace: true })}>Go home</Button>
        </div>
      </div>
    </PageContainer>
  );
}
