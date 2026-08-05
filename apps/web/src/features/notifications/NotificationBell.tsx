import { Bell, CheckCheck } from "lucide-react";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import { Button } from "@/components/ui/button";
import { EmptyState } from "@/components/feedback/EmptyState";
import { formatRelative } from "@/lib/utils/format-date";
import { useMarkAllNotificationsRead, useMarkNotificationRead, useNotifications } from "./useNotifications";

export function NotificationBell() {
  const { data: notifications = [] } = useNotifications();
  const markRead = useMarkNotificationRead();
  const markAllRead = useMarkAllNotificationsRead();
  const unreadCount = notifications.filter((n) => !n.read_at).length;

  const getNotificationText = (n: (typeof notifications)[number]): string => {
    const payload = n.data as Record<string, unknown> | null | undefined;
    const message = payload?.message;
    if (typeof message === "string" && message.length > 0) return message;
    const title = payload?.title;
    if (typeof title === "string" && title.length > 0) return title;
    return "Notification";
  };

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <button
          type="button"
          className="relative flex size-10 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
          aria-label="Notifications"
        >
          <Bell className="size-5" />
          {unreadCount > 0 && (
            <span className="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-bold text-primary-foreground">
              {unreadCount > 9 ? "9+" : unreadCount}
            </span>
          )}
        </button>
      </DropdownMenuTrigger>
      <DropdownMenuContent className="w-80 p-0">
        <div className="flex items-center justify-between px-3 py-2.5">
          <DropdownMenuLabel className="p-0">Notifications</DropdownMenuLabel>
          {unreadCount > 0 && (
            <Button
              variant="ghost"
              size="sm"
              className="h-7 gap-1 px-2 text-xs"
              onClick={() => markAllRead.mutate()}
            >
              <CheckCheck className="size-3.5" /> Mark all
            </Button>
          )}
        </div>
        <DropdownMenuSeparator className="m-0" />
        <div className="max-h-80 overflow-y-auto">
          {notifications.length === 0 ? (
            <div className="p-4">
              <EmptyState title="You're all caught up" description="No notifications yet." />
            </div>
          ) : (
            notifications.slice(0, 12).map((n) => (
              <DropdownMenuItem
                key={n.id}
                className="flex cursor-pointer flex-col items-start gap-0.5 rounded-none px-3 py-2.5"
                onSelect={() => {
                  if (!n.read_at) markRead.mutate(n.id);
                }}
              >
                <span className={`text-sm ${n.read_at ? "text-muted-foreground" : "font-medium text-foreground"}`}>
                  {getNotificationText(n)}
                </span>
                <span className="text-xs text-muted-foreground">{formatRelative(n.created_at)}</span>
              </DropdownMenuItem>
            ))
          )}
        </div>
      </DropdownMenuContent>
    </DropdownMenu>
  );
}
