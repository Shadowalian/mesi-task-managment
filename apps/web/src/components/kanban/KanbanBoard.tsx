import { cn } from "@/lib/utils/cn";

export interface KanbanColumn<T> {
  id: string;
  title: string;
  items: T[];
}

export interface KanbanBoardProps<T> {
  columns: KanbanColumn<T>[];
  renderCard: (item: T) => React.ReactNode;
  onCardClick?: (item: T) => void;
  className?: string;
}

export function KanbanBoard<T extends { id: number | string }>({
  columns,
  renderCard,
  onCardClick,
  className,
}: KanbanBoardProps<T>) {
  return (
    <div className={cn("flex gap-4 overflow-x-auto pb-4", className)}>
      {columns.map((column) => (
        <div key={column.id} className="flex w-72 shrink-0 flex-col rounded-xl border border-border bg-muted/40">
          <div className="flex items-center justify-between border-b border-border px-4 py-3">
            <h3 className="text-sm font-semibold text-foreground">{column.title}</h3>
            <span className="rounded-full bg-background px-2 py-0.5 text-xs font-medium text-muted-foreground">
              {column.items.length}
            </span>
          </div>
          <div className="flex flex-1 flex-col gap-2 p-3">
            {column.items.length === 0 ? (
              <p className="py-6 text-center text-xs text-muted-foreground">No items</p>
            ) : (
              column.items.map((item) => (
                <div
                  key={item.id}
                  className={cn(
                    "rounded-lg transition-transform duration-150 hover:-translate-y-0.5",
                    onCardClick && "cursor-pointer"
                  )}
                  onClick={() => onCardClick?.(item)}
                >
                  {renderCard(item)}
                </div>
              ))
            )}
          </div>
        </div>
      ))}
    </div>
  );
}
