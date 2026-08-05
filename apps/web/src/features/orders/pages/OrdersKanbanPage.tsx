import { useMemo } from "react";
import { Link, useNavigate } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { KanbanBoard } from "@/components/kanban/KanbanBoard";
import { Card, CardContent } from "@/components/ui/card";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import {
  ORDER_BOARD_COLUMNS,
  ORDER_STATUS_LABELS,
  ORDER_STATUS_TONE,
  type OrderStatus,
} from "@/types/enums";
import type { Order } from "@/types/models";
import { fetchOrders } from "@/features/orders/api";

export function OrdersKanbanPage() {
  const navigate = useNavigate();
  const { data, isLoading } = useQuery({
    queryKey: ["orders", "kanban"],
    queryFn: () => fetchOrders({ per_page: 200 }),
  });

  const columns = useMemo(() => {
    const orders = (data?.data ?? []).filter((o) => o.status !== "cancelled");
    return ORDER_BOARD_COLUMNS.map((column) => ({
      id: column.id,
      title: column.title,
      items: orders.filter((o) => column.statuses.includes(o.status)),
    }));
  }, [data]);

  return (
    <PageContainer className="max-w-none">
      <PageHeader
        title="Jobs board"
        description="Not started → Assigned → Designer → Design approved → Workshop → Waiting for customer → Done."
        actions={
          <Link to="/orders" className="text-sm text-primary hover:underline">
            List view
          </Link>
        }
      />
      {isLoading ? (
        <TableSkeleton rows={3} cols={4} />
      ) : (
        <KanbanBoard<Order>
          columns={columns}
          onCardClick={(order) => navigate(`/orders/${order.id}`)}
          renderCard={(order) => (
            <Card className="shadow-sm">
              <CardContent className="space-y-2 p-3">
                <div className="flex items-start justify-between gap-2">
                  <p className="text-sm font-semibold">{order.number}</p>
                  <StatusBadge
                    label={ORDER_STATUS_LABELS[order.status]}
                    tone={ORDER_STATUS_TONE[order.status as OrderStatus]}
                  />
                </div>
                <p className="text-xs text-muted-foreground">{order.customer?.name}</p>
              </CardContent>
            </Card>
          )}
        />
      )}
    </PageContainer>
  );
}
