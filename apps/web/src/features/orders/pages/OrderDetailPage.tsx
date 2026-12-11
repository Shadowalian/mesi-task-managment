import { useMemo, useState } from "react";
import { Link, useParams } from "react-router-dom";
import { useQuery } from "@tanstack/react-query";
import { toast } from "sonner";
import { ArrowRight, Check, Pencil, Factory, PackageCheck, Ban, Download, Paperclip } from "lucide-react";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { Timeline } from "@/components/timeline/Timeline";
import { FileDropzone } from "@/components/uploads/FileDropzone";
import { getApiErrorMessage } from "@/lib/api/client";
import { formatDateTime } from "@/lib/utils/format-date";
import { useAuth } from "@/lib/auth/AuthContext";
import { ORDER_PRIORITY_LABELS, ORDER_STATUS_LABELS, ORDER_STATUS_TONE, type OrderStatus } from "@/types/enums";
import { useOrder, useOrderActions, useOrderTimeline } from "@/features/orders/hooks";
import { assignOrderReceptionist, recordOrderAdvance, startOrder } from "@/features/orders/api";
import { formatCurrency } from "@/lib/utils/format-currency";
import { openAttachment, uploadOrderAttachment } from "@/features/orders/attachments-api";
import {
  assignDesignRequest,
  approveDesignVersion,
  fetchDesignVersions,
  requestDesignRevision,
} from "@/features/designs/api";
import { assignProductionJob } from "@/features/production/api";
import { apiClient } from "@/lib/api/client";
import type { User } from "@/types/models";
import { DueUrgencyBadge } from "@/components/feedback/DueUrgencyBadge";

export function OrderDetailPage() {
  const { id } = useParams<{ id: string }>();
  const orderId = Number(id);
  const { user } = useAuth();
  const { data: order, isLoading, refetch } = useOrder(id);
  const { data: timeline } = useOrderTimeline(orderId);
  const actions = useOrderActions(orderId);
  const [busy, setBusy] = useState(false);
  const [designerId, setDesignerId] = useState("");
  const [workshopUserId, setWorkshopUserId] = useState("");
  const [receptionistId, setReceptionistId] = useState("");
  const [advanceAmount, setAdvanceAmount] = useState("");
  const [advanceNotes, setAdvanceNotes] = useState("");
  const [uploadingFiles, setUploadingFiles] = useState(false);

  const designRequest = order?.design_requests?.[0];
  const designId = designRequest?.id;
  const productionJob = order?.production_jobs?.[0];
  const needsWorkshopAssign =
    !!productionJob &&
    !productionJob.assigned_to &&
    ["design_approved", "waiting_production", "printing"].includes(order?.status ?? "");

  const isManagerEarly =
    user?.roles?.includes("manager") || user?.roles?.includes("super_admin");
  const isAssignedReceptionistEarly =
    !!order?.assigned_receptionist_id &&
    Number(order.assigned_receptionist_id) === Number(user?.id);
  // Only desk roles may list teammates. Designers/workshop get 403 on /users otherwise.
  const canLoadAssignees =
    !!order &&
    (isManagerEarly ||
      isAssignedReceptionistEarly ||
      (!order.assigned_receptionist_id &&
        !!user?.roles?.includes("branch_receptionist")));

  const designers = useQuery({
    queryKey: ["users", "designers"],
    enabled: canLoadAssignees,
    queryFn: async () => {
      const { data } = await apiClient.get<{ data: User[] } | User[]>("/users", {
        params: { role: "designer", per_page: 50 },
      });
      return Array.isArray(data) ? data : data.data ?? [];
    },
  });

  const workshopUsers = useQuery({
    queryKey: ["users", "workshop"],
    enabled: canLoadAssignees,
    queryFn: async () => {
      const { data } = await apiClient.get<{ data: User[] } | User[]>("/users", {
        params: { role: "workshop_receptionist", per_page: 50 },
      });
      return Array.isArray(data) ? data : data.data ?? [];
    },
  });

  const receptionists = useQuery({
    queryKey: ["users", "receptionists"],
    enabled: !!order && !!isManagerEarly,
    queryFn: async () => {
      const { data } = await apiClient.get<{ data: User[] } | User[]>("/users", {
        params: { role: "branch_receptionist", per_page: 50 },
      });
      return Array.isArray(data) ? data : data.data ?? [];
    },
  });

  const selectedDesigner = designers.data?.find((d) => String(d.id) === designerId);
  const selectedWorkshop = workshopUsers.data?.find((d) => String(d.id) === workshopUserId);

  const versions = useQuery({
    queryKey: ["design-requests", designId, "versions"],
    queryFn: () => fetchDesignVersions(designId!),
    enabled: !!designId,
  });

  const latestSubmitted = useMemo(
    () =>
      [...(versions.data ?? [])]
        .reverse()
        .find((v) => v.status === "submitted" || v.status === "under_review"),
    [versions.data]
  );

  const run = async (fn: () => Promise<unknown>, label: string) => {
    setBusy(true);
    try {
      await fn();
      toast.success(label);
      await refetch();
    } catch (error) {
      toast.error(getApiErrorMessage(error));
    } finally {
      setBusy(false);
    }
  };

  if (isLoading) {
    return (
      <PageContainer>
        <TableSkeleton />
      </PageContainer>
    );
  }

  if (!order) {
    return (
      <PageContainer>
        <p className="text-muted-foreground">Job not found.</p>
      </PageContainer>
    );
  }

  const isManager = user?.roles?.includes("manager") || user?.roles?.includes("super_admin");
  const isDesigner = user?.roles?.includes("designer");
  const isWorkshop = user?.roles?.includes("workshop_receptionist");
  const isAssignedReceptionist =
    !!order.assigned_receptionist_id && Number(order.assigned_receptionist_id) === Number(user?.id);

  // Receptionist runs day-to-day after handoff; managers can always oversee and act.
  const isDeskOwner =
    isManager ||
    (order.assigned_receptionist_id
      ? isAssignedReceptionist
      : !!user?.roles?.includes("branch_receptionist"));
  // Designers and workshop staff never see prices or advances.
  const canSeeMoney = order.can_see_money ?? (isManager || !!user?.roles?.includes("branch_receptionist"));
  const canHandOff =
    isManager && !["cancelled", "completed", "delivered"].includes(order.status);

  const flowWhere = (() => {
    const receptionist = order.assigned_receptionist?.name;
    const designer = designRequest?.assigned_designer?.name;
    const workshop = productionJob?.assignee?.name;
    if (["draft", "quotation", "pending_payment", "confirmed"].includes(order.status)) {
      return {
        stage: "Not started",
        detail: receptionist
          ? `${receptionist} should start this job.`
          : "Needs a receptionist follow-up, then start.",
      };
    }
    if (order.status === "waiting_design") {
      if (!designRequest?.assigned_designer_id) {
        return {
          stage: "Waiting for designer",
          detail: receptionist
            ? `${receptionist} needs to pick a designer.`
            : "Send this job to a designer.",
        };
      }
      return {
        stage: "With designer",
        detail: `${designer ?? "Designer"} has it — waiting for artwork.`,
      };
    }
    if (order.status === "designing" || order.status === "revision_requested") {
      if (designRequest?.status === "submitted_for_review" || latestSubmitted) {
        return {
          stage: "Design ready to check",
          detail: receptionist
            ? `${receptionist} should approve or ask for changes.`
            : "Approve the design or ask for changes.",
        };
      }
      return {
        stage: "Designer working",
        detail:
          order.status === "revision_requested"
            ? `${designer ?? "Designer"} is fixing changes.`
            : `${designer ?? "Designer"} is working on artwork.`,
      };
    }
    if (order.status === "design_approved" || order.status === "waiting_production") {
      if (!productionJob?.assigned_to) {
        return {
          stage: "Ready for workshop",
          detail: receptionist
            ? `${receptionist} needs to send it to a workshop person.`
            : "Send this job to someone in the workshop.",
        };
      }
      return {
        stage: "In workshop",
        detail: `Assigned to ${workshop}.`,
      };
    }
    if (["printing", "finishing", "quality_check", "packaging"].includes(order.status)) {
      if (!productionJob?.assigned_to) {
        return {
          stage: "Workshop (unassigned)",
          detail: receptionist
            ? `${receptionist} still needs to assign a workshop person.`
            : "Assign a workshop person so they can see it.",
        };
      }
      return {
        stage: "In workshop",
        detail: `${workshop} is making it (${ORDER_STATUS_LABELS[order.status]}).`,
      };
    }
    if (order.status === "ready_for_pickup") {
      return {
        stage: "Ready for customer",
        detail: receptionist
          ? `${receptionist} can give it to the customer.`
          : "Ready to hand to the customer.",
      };
    }
    if (order.status === "delivered" || order.status === "completed") {
      return { stage: "Done", detail: ORDER_STATUS_LABELS[order.status] };
    }
    if (order.status === "cancelled") {
      return { stage: "Cancelled", detail: "This job was cancelled." };
    }
    return {
      stage: ORDER_STATUS_LABELS[order.status] ?? order.status,
      detail: receptionist ? `Follow-up: ${receptionist}` : "No receptionist assigned yet.",
    };
  })();

  const nextStep = (() => {
    if (["draft", "quotation", "pending_payment"].includes(order.status) && isDeskOwner) {
      return {
        title: "Start this job",
        help: order.items?.some((i) => i.requires_design)
          ? "Client brief is ready — next you will send it to a designer."
          : "No design needed — next you will send it to the workshop.",
        icon: ArrowRight,
        action: () => run(() => startOrder(order.id), "Job started"),
        label: "Start job",
      };
    }

    if (
      order.status === "waiting_design" &&
      designId &&
      isDeskOwner &&
      (!designRequest?.status || designRequest.status === "pending")
    ) {
      return {
        title: "Send to a designer",
        help: "Pick who should design this job. Only that designer will see it.",
        icon: Pencil,
        label: "Send to designer",
        showDesignerPicker: true,
        action: async () => {
          if (!selectedDesigner) {
            toast.error("Pick a designer first");
            return;
          }
          await run(() => assignDesignRequest(designId, selectedDesigner.id), "Sent to designer");
        },
      };
    }

    if (
      order.status === "waiting_design" &&
      designRequest?.status === "assigned" &&
      isDesigner &&
      designId
    ) {
      return {
        title: "Design this job",
        help: "Open the design page to upload your artwork and send it for approval.",
        icon: Pencil,
        label: "Open design & upload",
        link: `/designs/${designId}`,
      };
    }

    if (order.status === "waiting_design" && designRequest?.status === "assigned" && isDeskOwner) {
      return {
        title: "Waiting on designer",
        help: "Designer has the job. Open the design page when they send artwork.",
        icon: Pencil,
        label: "Open design",
        link: `/designs/${designId}`,
      };
    }

    if (
      (order.status === "designing" || order.status === "revision_requested") &&
      designId &&
      (isDesigner || isDeskOwner)
    ) {
      if (latestSubmitted && isDeskOwner) {
        return {
          title: "Check the design",
          help: "Approve when it looks right, then assign someone in the workshop.",
          icon: Check,
          label: "Approve design",
          secondaryLabel: "Ask for changes",
          action: () => run(() => approveDesignVersion(latestSubmitted.id), "Design approved"),
          secondaryAction: async () => {
            const note = window.prompt("What should the designer change?");
            if (!note) return;
            await run(() => requestDesignRevision(latestSubmitted.id, note), "Asked designer for changes");
          },
        };
      }

      return {
        title: isDesigner ? "Design this job" : "Designer is working",
        help: isDesigner
          ? "Upload your design and send it to the receptionist for approval."
          : "Open the design page to review when the designer submits.",
        icon: Pencil,
        label: "Open design",
        link: `/designs/${designId}`,
      };
    }

    if (latestSubmitted && isDeskOwner && designRequest?.status === "submitted_for_review") {
      return {
        title: "Check the design",
        help: "Approve when it looks right, then assign someone in the workshop.",
        icon: Check,
        label: "Approve design",
        secondaryLabel: "Ask for changes",
        action: () => run(() => approveDesignVersion(latestSubmitted.id), "Design approved"),
        secondaryAction: async () => {
          const note = window.prompt("What should the designer change?");
          if (!note) return;
          await run(() => requestDesignRevision(latestSubmitted.id, note), "Asked designer for changes");
        },
      };
    }

    if (needsWorkshopAssign && isDeskOwner && productionJob) {
      return {
        title: "Send to workshop",
        help: "Pick who in the workshop should make this. Only they will see it on their board.",
        icon: Factory,
        label: "Send to workshop",
        showWorkshopPicker: true,
        action: async () => {
          if (!selectedWorkshop) {
            toast.error("Pick a workshop person first");
            return;
          }
          await run(async () => {
            await assignProductionJob(productionJob.id, selectedWorkshop.id);
            // Only waiting_production → printing is allowed. design_approved is
            // moved to waiting_production when production jobs are generated.
            if (order.status === "waiting_production") {
              await actions.transition.mutateAsync({ status: "printing" });
            } else if (order.status === "design_approved") {
              await actions.transition.mutateAsync({ status: "waiting_production" });
              await actions.transition.mutateAsync({ status: "printing" });
            }
          }, "Sent to workshop");
        },
      };
    }

    if (
      ["design_approved", "waiting_production", "printing", "finishing", "quality_check", "packaging"].includes(
        order.status
      )
    ) {
      if (isWorkshop && productionJob) {
        return {
          title: "Make this job",
          help: "Work from the approved design, then send the finished work back to the branch receptionist.",
          icon: Factory,
          label: "Open workshop job",
          link: `/production/${productionJob.id}`,
        };
      }

      return {
        title: "Workshop is making it",
        help: isDeskOwner
          ? `Assigned to ${productionJob?.assignee?.name ?? "workshop"}. After they finish, the job returns here for the client.`
          : "Advance production stages until the job is ready to return to the branch.",
        icon: Factory,
        label: productionJob ? "Open workshop job" : "View job",
        link: productionJob ? `/production/${productionJob.id}` : `/orders/${order.id}`,
      };
    }

    if (order.status === "ready_for_pickup" && isDeskOwner) {
      return {
        title: "Give to customer",
        help: "Workshop sent this back. Hand it to the client at your office.",
        icon: PackageCheck,
        label: "Mark as given to customer",
        action: () =>
          run(() => actions.transition.mutateAsync({ status: "delivered" }), "Given to customer"),
      };
    }

    if (order.status === "delivered" && isDeskOwner) {
      return {
        title: "Almost done",
        help: "Mark the job finished when everything is settled.",
        icon: Check,
        label: "Mark as done",
        action: () => run(() => actions.transition.mutateAsync({ status: "completed" }), "Job done"),
      };
    }

    return null;
  })();

  return (
    <PageContainer>
      <PageHeader
        title={order.number}
        description={`${order.customer?.name ?? "Customer"} · ${order.branch?.name ?? "Office"}${
          order.assigned_receptionist?.name ? ` · follow-up ${order.assigned_receptionist.name}` : ""
        } · started ${formatDateTime(order.created_at)}`}
        actions={
          !["cancelled", "completed", "delivered"].includes(order.status) && (isDeskOwner || isManager) ? (
            <Button
              size="sm"
              variant="destructive"
              disabled={busy}
              onClick={() => {
                const reason = window.prompt("Why cancel this job?");
                if (reason) run(() => actions.cancel.mutateAsync(reason), "Job cancelled");
              }}
            >
              <Ban className="size-4" /> Cancel job
            </Button>
          ) : null
        }
      />

      <div className="mb-6 flex flex-wrap gap-3">
        <StatusBadge
          label={ORDER_STATUS_LABELS[order.status]}
          tone={ORDER_STATUS_TONE[order.status as OrderStatus]}
        />
        <span className="rounded-full bg-secondary px-3 py-1 text-xs font-medium text-secondary-foreground">
          {ORDER_PRIORITY_LABELS[order.priority]}
        </span>
        <DueUrgencyBadge dueDate={order.due_date} />
        {designRequest?.assigned_designer?.name ? (
          <span className="rounded-full bg-muted px-3 py-1 text-xs font-medium">
            Designer: {designRequest.assigned_designer.name}
          </span>
        ) : null}
        {productionJob?.assignee?.name ? (
          <span className="rounded-full bg-muted px-3 py-1 text-xs font-medium">
            Workshop: {productionJob.assignee.name}
          </span>
        ) : null}
        {order.assigned_receptionist?.name ? (
          <span className="rounded-full bg-muted px-3 py-1 text-xs font-medium">
            Follow-up: {order.assigned_receptionist.name}
          </span>
        ) : (
          <span className="rounded-full bg-warning/20 px-3 py-1 text-xs font-medium text-foreground">
            No receptionist assigned
          </span>
        )}
      </div>

      {canHandOff ? (
        <Card className="mb-6 card-shadow">
          <CardContent className="flex flex-col gap-3 p-5 sm:flex-row sm:items-end sm:justify-between">
            <div className="min-w-0 flex-1 space-y-2">
              <p className="text-sm font-semibold text-foreground">Hand off to a receptionist</p>
              <p className="text-xs text-muted-foreground">
                Assign or change who follows up on this job (design send-off, client updates, pickup).
              </p>
              <select
                className="h-10 w-full max-w-md rounded-lg border border-input bg-background px-3 text-sm"
                value={receptionistId || (order.assigned_receptionist_id ? String(order.assigned_receptionist_id) : "")}
                onChange={(e) => setReceptionistId(e.target.value)}
              >
                <option value="">Pick receptionist…</option>
                {(receptionists.data ?? [])
                  .filter((r) => r.is_active)
                  .map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.name}
                      {r.branch?.name ? ` · ${r.branch.name}` : ""}
                    </option>
                  ))}
              </select>
            </div>
            <div className="flex flex-wrap gap-2">
              <Button
                disabled={busy || !(receptionistId || order.assigned_receptionist_id)}
                onClick={() => {
                  const idToAssign = Number(receptionistId || order.assigned_receptionist_id);
                  if (!idToAssign) {
                    toast.error("Pick a receptionist first");
                    return;
                  }
                  run(
                    () => assignOrderReceptionist(order.id, idToAssign),
                    "Receptionist assigned to follow up"
                  );
                }}
              >
                {order.assigned_receptionist_id ? "Update follow-up" : "Assign follow-up"}
              </Button>
              {order.assigned_receptionist_id ? (
                <Button
                  variant="outline"
                  disabled={busy}
                  onClick={() =>
                    run(() => assignOrderReceptionist(order.id, null), "Follow-up cleared")
                  }
                >
                  Clear
                </Button>
              ) : null}
            </div>
          </CardContent>
        </Card>
      ) : null}

      <Card className="mb-6 border-primary/20 bg-gradient-to-br from-secondary/80 to-accent/20 card-shadow">
        <CardContent className="p-5">
          <p className="text-xs font-medium uppercase tracking-wide text-muted-foreground">
            Where this job is
          </p>
          <p className="mt-1 font-display text-lg font-semibold text-foreground">{flowWhere.stage}</p>
          <p className="mt-1 text-sm text-muted-foreground">{flowWhere.detail}</p>
        </CardContent>
      </Card>

      {isManager && order.assigned_receptionist?.name && !isAssignedReceptionist ? (
        <Card className="mb-6 card-shadow">
          <CardContent className="p-5">
            <p className="text-sm font-semibold text-foreground">
              Follow-up: {order.assigned_receptionist.name}
            </p>
            <p className="text-xs text-muted-foreground">
              They handle day-to-day steps. As manager you can still see the job and act if needed.
            </p>
          </CardContent>
        </Card>
      ) : null}

      {canSeeMoney ? (
      <Card className="mb-6 card-shadow">
        <CardHeader>
          <CardTitle className="text-base">Money / advance</CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="grid gap-3 sm:grid-cols-3">
            <div className="rounded-xl border border-border bg-secondary/30 p-3">
              <p className="text-xs text-muted-foreground">Job total</p>
              <p className="font-display text-lg font-semibold">
                {formatCurrency(order.total ?? 0, order.currency || "ETB")}
              </p>
            </div>
            <div className="rounded-xl border border-border bg-secondary/30 p-3">
              <p className="text-xs text-muted-foreground">Advance paid</p>
              <p className="font-display text-lg font-semibold">
                {formatCurrency(order.paid_amount ?? 0, order.currency || "ETB")}
              </p>
            </div>
            <div className="rounded-xl border border-border bg-secondary/30 p-3">
              <p className="text-xs text-muted-foreground">Still owed</p>
              <p className="font-display text-lg font-semibold">
                {formatCurrency(
                  order.balance_due ?? Math.max(0, Number(order.total) - Number(order.paid_amount)),
                  order.currency || "ETB"
                )}
              </p>
            </div>
          </div>

          {(isDeskOwner || isManager) && !["cancelled", "delivered", "completed"].includes(order.status) ? (
            <div className="flex flex-col gap-2 sm:flex-row sm:items-end">
              <div className="space-y-1 sm:w-40">
                <label className="text-xs font-medium text-muted-foreground">Add advance (ETB)</label>
                <input
                  type="number"
                  min="0.01"
                  step="0.01"
                  value={advanceAmount}
                  onChange={(e) => setAdvanceAmount(e.target.value)}
                  className="flex h-10 w-full rounded-lg border border-input bg-card px-3 text-sm"
                  placeholder="0.00"
                />
              </div>
              <div className="flex-1 space-y-1">
                <label className="text-xs font-medium text-muted-foreground">Note (optional)</label>
                <input
                  value={advanceNotes}
                  onChange={(e) => setAdvanceNotes(e.target.value)}
                  className="flex h-10 w-full rounded-lg border border-input bg-card px-3 text-sm"
                  placeholder="Cash / transfer / receipt no."
                />
              </div>
              <Button
                disabled={busy || !advanceAmount}
                onClick={() =>
                  run(async () => {
                    const amount = Number(advanceAmount);
                    if (!amount || amount <= 0) throw new Error("Enter a valid advance amount");
                    await recordOrderAdvance(order.id, {
                      amount,
                      notes: advanceNotes.trim() || undefined,
                    });
                    setAdvanceAmount("");
                    setAdvanceNotes("");
                  }, "Advance payment saved")
                }
              >
                Save advance
              </Button>
            </div>
          ) : null}
        </CardContent>
      </Card>
      ) : null}

      {nextStep && (
        <Card className="mb-6 border-primary/20 bg-gradient-to-br from-secondary/80 to-accent/20 card-shadow">
          <CardContent className="flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
            <div className="flex items-start gap-3">
              <div className="flex size-11 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                <nextStep.icon className="size-5" />
              </div>
              <div>
                <p className="font-display text-lg font-semibold text-foreground">{nextStep.title}</p>
                <p className="text-sm text-muted-foreground">{nextStep.help}</p>
              </div>
            </div>
            <div className="flex flex-wrap items-center gap-2">
              {"showDesignerPicker" in nextStep && nextStep.showDesignerPicker ? (
                <select
                  className="h-9 rounded-lg border border-input bg-background px-3 text-sm"
                  value={designerId}
                  onChange={(e) => setDesignerId(e.target.value)}
                >
                  <option value="">Pick designer...</option>
                  {(designers.data ?? []).map((d) => (
                    <option key={d.id} value={d.id}>
                      {d.name}
                    </option>
                  ))}
                </select>
              ) : null}
              {"showWorkshopPicker" in nextStep && nextStep.showWorkshopPicker ? (
                <select
                  className="h-9 rounded-lg border border-input bg-background px-3 text-sm"
                  value={workshopUserId}
                  onChange={(e) => setWorkshopUserId(e.target.value)}
                >
                  <option value="">Pick workshop...</option>
                  {(workshopUsers.data ?? []).map((d) => (
                    <option key={d.id} value={d.id}>
                      {d.name}
                    </option>
                  ))}
                </select>
              ) : null}
              {nextStep.link ? (
                <Link to={nextStep.link}>
                  <Button disabled={busy}>{nextStep.label}</Button>
                </Link>
              ) : (
                <Button onClick={() => nextStep.action?.()} disabled={busy}>
                  {nextStep.label}
                </Button>
              )}
              {nextStep.secondaryLabel && nextStep.secondaryAction && (
                <Button variant="outline" onClick={() => nextStep.secondaryAction?.()} disabled={busy}>
                  {nextStep.secondaryLabel}
                </Button>
              )}
            </div>
          </CardContent>
        </Card>
      )}

      <div className="grid gap-6 lg:grid-cols-3">
        <div className="space-y-6 lg:col-span-2">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">What they ordered</CardTitle>
            </CardHeader>
            <CardContent className="p-0">
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Item</TableHead>
                    <TableHead>How many</TableHead>
                    <TableHead>Needs design?</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {(order.items ?? []).map((item) => (
                    <TableRow key={item.id}>
                      <TableCell>{item.product?.name ?? item.description ?? `#${item.product_id}`}</TableCell>
                      <TableCell>
                        {item.qty} {item.unit}
                      </TableCell>
                      <TableCell>{item.requires_design ? "Yes" : "No"}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle className="flex items-center gap-2 text-base">
                <Paperclip className="size-4" /> Files for the designer
              </CardTitle>
            </CardHeader>
            <CardContent className="space-y-4">
              {(order.attachments ?? []).length === 0 ? (
                <p className="text-sm text-muted-foreground">No files attached yet.</p>
              ) : (
                <ul className="space-y-2">
                  {(order.attachments ?? []).map((file) => (
                    <li
                      key={file.id}
                      className="flex items-center justify-between gap-3 rounded-lg border border-border px-3 py-2 text-sm"
                    >
                      <div className="min-w-0">
                        <p className="truncate font-medium">{file.original_name}</p>
                        <p className="text-xs text-muted-foreground">
                          {file.uploader?.name ?? "Uploaded"} · {formatDateTime(file.created_at)}
                        </p>
                      </div>
                      <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        onClick={async () => {
                          try {
                            await openAttachment(file);
                          } catch (error) {
                            toast.error(getApiErrorMessage(error));
                          }
                        }}
                      >
                        <Download className="size-4" /> Open
                      </Button>
                    </li>
                  ))}
                </ul>
              )}

              {isDeskOwner && !["cancelled", "completed"].includes(order.status) ? (
                <div className="space-y-2 border-t border-border pt-4">
                  <p className="text-xs text-muted-foreground">
                    {uploadingFiles
                      ? "Uploading…"
                      : "Add more logos or references — files upload as soon as you pick them."}
                  </p>
                  <FileDropzone
                    files={[]}
                    maxFiles={5}
                    onChange={(picked) => {
                      if (!picked.length || uploadingFiles || busy) return;
                      void (async () => {
                        setUploadingFiles(true);
                        try {
                          for (const file of picked) {
                            await uploadOrderAttachment(order.id, file);
                          }
                          toast.success(picked.length === 1 ? "File attached" : "Files attached");
                          await refetch();
                        } catch (error) {
                          toast.error(getApiErrorMessage(error));
                        } finally {
                          setUploadingFiles(false);
                        }
                      })();
                    }}
                  />
                </div>
              ) : null}
            </CardContent>
          </Card>
        </div>

        <div className="space-y-6">
          <Card>
            <CardHeader>
              <CardTitle className="text-base">What happened</CardTitle>
            </CardHeader>
            <CardContent>
              <Timeline
                items={(timeline ?? []).map((e, index) => ({
                  id: e.id ?? index,
                  title: e.title ?? "Update",
                  description: e.description,
                  timestamp: e.created_at,
                }))}
              />
            </CardContent>
          </Card>
        </div>
      </div>
    </PageContainer>
  );
}
