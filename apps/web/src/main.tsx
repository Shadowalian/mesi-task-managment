import { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import "@/styles/globals.css";
import { AppProviders } from "@/app/providers";
import App from "@/App";
import { wakeApi } from "@/features/auth/api";

// Wake the Railway API early so login is less likely to stall on cold start.
wakeApi();

createRoot(document.getElementById("root")!).render(
  <StrictMode>
    <AppProviders>
      <App />
    </AppProviders>
  </StrictMode>
);
