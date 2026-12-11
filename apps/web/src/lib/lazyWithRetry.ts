import { lazy, type ComponentType, type LazyExoticComponent } from "react";

const RELOAD_KEY = "mesi:chunk-reload";

/**
 * After a Vercel deploy, cached tabs can request old hashed chunks that no longer
 * exist. The SPA rewrite then returns index.html and React shows
 * "Failed to fetch dynamically imported module". Reload once to pick up the new build.
 */
export function lazyWithRetry<T extends ComponentType<unknown>>(
  factory: () => Promise<{ default: T }>
): LazyExoticComponent<T> {
  return lazy(async () => {
    try {
      const mod = await factory();
      sessionStorage.removeItem(RELOAD_KEY);
      return mod;
    } catch (error) {
      const alreadyReloaded = sessionStorage.getItem(RELOAD_KEY) === "1";
      if (!alreadyReloaded) {
        sessionStorage.setItem(RELOAD_KEY, "1");
        window.location.reload();
        // Keep suspense pending while the reload happens.
        return new Promise(() => undefined);
      }
      sessionStorage.removeItem(RELOAD_KEY);
      throw error;
    }
  });
}
