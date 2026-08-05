import Echo from "laravel-echo";
import Pusher from "pusher-js";
import { env } from "@/config/env";

// @ts-expect-error laravel-echo expects Pusher on window for the pusher broadcaster
window.Pusher = Pusher;

let echoInstance: Echo<"reverb"> | null = null;

/**
 * Lazily creates the Echo/Reverb connection. Any failure to connect is
 * swallowed so the rest of the demo UI keeps working without live updates.
 */
export function getEcho(): Echo<"reverb"> | null {
  if (echoInstance) return echoInstance;

  try {
    echoInstance = new Echo({
      broadcaster: "reverb",
      key: env.echo.key,
      wsHost: env.echo.wsHost,
      wsPort: env.echo.wsPort,
      wssPort: env.echo.wsPort,
      forceTLS: env.echo.forceTLS,
      enabledTransports: ["ws", "wss"],
      authEndpoint: "/broadcasting/auth",
    });
    return echoInstance;
  } catch {
    return null;
  }
}

export function disconnectEcho(): void {
  echoInstance?.disconnect();
  echoInstance = null;
}
