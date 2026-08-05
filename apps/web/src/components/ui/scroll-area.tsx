import * as React from "react";
import { cn } from "@/lib/utils/cn";

export function ScrollArea({ className, children, ...props }: React.HTMLAttributes<HTMLDivElement>) {
  return (
    <div className={cn("scrollbar-thin overflow-auto", className)} {...props}>
      {children}
    </div>
  );
}
