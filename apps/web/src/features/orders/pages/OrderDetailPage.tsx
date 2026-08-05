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
import { startOrder } from "@/features/orders/api";
import { attachmentDownloadPath, uploadOrderAttachment } from "@/features/orders/attachments-api";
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
  const [extraFiles, setExtraFiles] = useState<File[]>([]);

  const designers = useQuery({
    queryKey: ["users", "designers"],
    queryFn: async () => {
      const { data } = await apiClient.get<{ data: User[] } | User[]>("/users", {
        params: { role: "designer", per_page: 50 },
      });
      return Array.isArray(data) ? data : data.data ?? [];
    },
  });

  const workshopUsers = useQuery({
    queryKey: ["users", "workshop"],
    queryFn: async () => {
      const { data } = await apiClient.get<{ data: User[] } | User[]>("/users", {
        params: { role: "workshop_receptionist", per_page: 50 },
      });
      return Array.isArray(data) ? data : data.data ?? [];
    },
  });

  const designRequest = order?.design_requests?.[0];
  const designId = designRequest?.id;
  const selectedDesigner = designers.data?.find((d) => String(d.id) === designerId);
  const selectedWorkshop = workshopUsers.data?.find((d) => String(d.id) === workshopUserId);
  const productionJob = order?.production_jobs?.[0];
  const needsWorkshopAssign =
    !!productionJob &&
    !productionJob.assigned_to &&
    ["design_approved", "waiting_production"].includes(order?.status ?? "");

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

  const isReceptionist =
    user?.roles?.includes("branch_receptionist") ||
    user?.roles?.includes("manager") ||
    user?.roles?.includes("super_admin");
  const isDesigner = user?.roles?.includes("designer");
  const isWorkshop = user?.roles?.includes("workshop_receptionist");

  const nextStep = (() => {
    if (["draft", "quotation", "pending_payment"].includes(order.status) && isReceptionist) {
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
      isReceptionist &&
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

    if (order.status === "waiting_design" && designRequest?.status === "assigned" && isReceptionist) {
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
      (isDesigner || isReceptionist)
    ) {
      if (latestSubmitted && isReceptionist) {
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

    if (latestSubmitted && isReceptionist && designRequest?.status === "submitted_for_review") {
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

    if (needsWorkshopAssign && isReceptionist && productionJob) {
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
            if (order.status === "waiting_production" || order.status === "design_approved") {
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
        help: isReceptionist
          ? `Assigned to ${productionJob?.assignee?.name ?? "workshop"}. After they finish, the job returns here for the client.`
          : "Advance production stages until the job is ready to return to the branch.",
        icon: Factory,
        label: productionJob ? "Open workshop job" : "View job",
        link: productionJob ? `/production/${productionJob.id}` : `/orders/${order.id}`,
      };
    }

    if (order.status === "ready_for_pickup" && isReceptionist) {
      return {
        title: "Give to customer",
        help: "Workshop sent this back. Hand it to the client at your office.",
        icon: PackageCheck,
        label: "Mark as given to customer",
        action: () =>
          run(() => actions.transition.mutateAsync({ status: "delivered" }), "Given to customer"),
      };
    }

    if (order.status === "delivered" && isReceptionist) {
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
        description={`${order.customer?.name ?? "Customer"} · ${order.branch?.name ?? "Office"} · started ${formatDateTime(order.created_at)}`}
        actions={
          !["cancelled", "completed", "delivered"].includes(order.status) && isReceptionist ? (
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
      </div>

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
                      <a href={attachmentDownloadPath(file)} target="_blank" rel="noreferrer">
                        <Button type="button" size="sm" variant="outline">
                          <Download className="size-4" /> Open
                        </Button>
                      </a>
                    </li>
                  ))}
                </ul>
              )}

              {isReceptionist && !["cancelled", "completed"].includes(order.status) ? (
                <div className="space-y-2 border-t border-border pt-4">
                  <p className="text-xs text-muted-foreground">Add more logos or references</p>
                  <FileDropzone files={extraFiles} onChange={setExtraFiles} maxFiles={5} />
                  <Button
                    type="button"
                    size="sm"
                    disabled={!extraFiles.length || busy}
                    onClick={() =>
                      run(async () => {
                        for (const file of extraFiles) {
                          await uploadOrderAttachment(order.id, file);
                        }
                        setExtraFiles([]);
                      }, "Files attached")
                    }
                  >
                    Upload files
                  </Button>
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
