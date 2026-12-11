import { Link, useParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { useState } from "react";
import { Download, Paperclip } from "lucide-react";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { StatusBadge } from "@/components/feedback/StatusBadge";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { FileDropzone } from "@/components/uploads/FileDropzone";
import { getApiErrorMessage } from "@/lib/api/client";
import { formatDateTime } from "@/lib/utils/format-date";
import { useAuth } from "@/lib/auth/AuthContext";
import {
  DESIGN_REQUEST_STATUS_LABELS,
  DESIGN_REQUEST_STATUS_TONE,
  DESIGN_VERSION_STATUS_LABELS,
  type DesignRequestStatus,
} from "@/types/enums";
import {
  approveDesignVersion,
  fetchDesignRequest,
  fetchDesignVersions,
  requestDesignRevision,
  startDesignRequest,
  submitDesignVersion,
  uploadDesignVersion,
} from "@/features/designs/api";
import { openAttachment, openDesignVersion } from "@/features/orders/attachments-api";

export function DesignReviewPage() {
  const { id } = useParams<{ id: string }>();
  const { user } = useAuth();
  const qc = useQueryClient();
  const [files, setFiles] = useState<File[]>([]);
  const { data: request, isLoading } = useQuery({
    queryKey: ["design-requests", id],
    queryFn: () => fetchDesignRequest(id!),
    enabled: !!id,
  });
  const { data: versions } = useQuery({
    queryKey: ["design-requests", id, "versions"],
    queryFn: () => fetchDesignVersions(Number(id)),
    enabled: !!id,
  });

  const isDesigner =
    user?.roles?.includes("designer") ||
    user?.roles?.includes("super_admin") ||
    user?.roles?.includes("manager");
  // Receptionist checks day-to-day; managers / head office can always check too.
  const assignedReceptionistId = request?.order?.assigned_receptionist_id;
  const isManager =
    user?.roles?.includes("manager") || user?.roles?.includes("super_admin");
  const isChecker = isManager
    ? true
    : assignedReceptionistId
      ? Number(assignedReceptionistId) === Number(user?.id)
      : !!user?.roles?.includes("branch_receptionist");

  const canUpload =
    isDesigner &&
    !!request &&
    ["assigned", "in_progress", "changes_requested"].includes(request.status);

  const waitingOnReceptionist =
    isDesigner && request?.status === "submitted_for_review";

  const invalidate = () => {
    qc.invalidateQueries({ queryKey: ["design-requests", id] });
    qc.invalidateQueries({ queryKey: ["design-requests", id, "versions"] });
    qc.invalidateQueries({ queryKey: ["orders"] });
  };

  const start = useMutation({
    mutationFn: () => startDesignRequest(Number(id)),
    onSuccess: () => {
      toast.success("You started this design");
      invalidate();
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });
  const upload = useMutation({
    mutationFn: (file: File) => uploadDesignVersion(Number(id), file, { submit: true }),
    onSuccess: () => {
      toast.success("Design sent to receptionist for checking");
      setFiles([]);
      invalidate();
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });
  const submit = useMutation({
    mutationFn: (versionId: number) => submitDesignVersion(versionId),
    onSuccess: () => {
      toast.success("Sent to receptionist for checking");
      invalidate();
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });
  const approve = useMutation({
    mutationFn: (versionId: number) => approveDesignVersion(versionId),
    onSuccess: () => {
      toast.success("Design approved — next: send to workshop");
      invalidate();
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });
  const revision = useMutation({
    mutationFn: ({ versionId, note }: { versionId: number; note: string }) =>
      requestDesignRevision(versionId, note),
    onSuccess: () => {
      toast.success("Asked designer for changes");
      invalidate();
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  if (isLoading) {
    return (
      <PageContainer>
        <TableSkeleton />
      </PageContainer>
    );
  }
  if (!request) {
    return (
      <PageContainer>
        <p>Design job not found.</p>
      </PageContainer>
    );
  }

  const latest = versions?.[versions.length - 1];
  const showStart =
    isDesigner && (request.status === "assigned" || request.status === "changes_requested");
  const briefFiles = request.order?.attachments ?? [];

  return (
    <PageContainer>
      <PageHeader
        title={`Design for ${request.order?.number ?? request.order_id}`}
        description={request.brief ?? "No notes yet"}
        actions={
          <div className="flex flex-wrap gap-2">
            {request.order_id ? (
              <Link to={`/orders/${request.order_id}`}>
                <Button size="sm" variant="outline">
                  Back to job
                </Button>
              </Link>
            ) : null}
            {showStart ? (
              <Button size="sm" onClick={() => start.mutate()} disabled={start.isPending}>
                {request.status === "changes_requested" ? "Resume designing" : "Start designing"}
              </Button>
            ) : null}
          </div>
        }
      />
      <div className="mb-4">
        <StatusBadge
          label={DESIGN_REQUEST_STATUS_LABELS[request.status]}
          tone={DESIGN_REQUEST_STATUS_TONE[request.status as DesignRequestStatus]}
        />
      </div>

      {waitingOnReceptionist ? (
        <Card className="mb-6 border-primary/20 bg-secondary/40">
          <CardContent className="p-4 text-sm">
            Your design was sent. Waiting for the receptionist to approve it or ask for changes.
          </CardContent>
        </Card>
      ) : null}

      {briefFiles.length > 0 ? (
        <Card className="mb-6">
          <CardHeader>
            <CardTitle className="flex items-center gap-2 text-base">
              <Paperclip className="size-4" /> From the receptionist
            </CardTitle>
          </CardHeader>
          <CardContent className="space-y-2">
            <p className="mb-2 text-xs text-muted-foreground">
              Client files and references attached when the job was created.
            </p>
            {briefFiles.map((file) => (
              <div
                key={file.id}
                className="flex items-center justify-between gap-3 rounded-lg border border-border px-3 py-2 text-sm"
              >
                <span className="truncate font-medium">{file.original_name}</span>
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
              </div>
            ))}
          </CardContent>
        </Card>
      ) : null}

      <div className="grid gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader>
            <CardTitle className="text-base">Design versions</CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {(versions ?? []).length === 0 ? (
              <p className="text-sm text-muted-foreground">Nothing uploaded yet.</p>
            ) : (
              versions!.map((v) => (
                <div
                  key={v.id}
                  className="flex items-center justify-between rounded-lg border border-border p-3 text-sm"
                >
                  <div>
                    <p className="font-medium">
                      Version {v.version_number} · {v.original_name}
                    </p>
                    <p className="text-xs text-muted-foreground">
                      {DESIGN_VERSION_STATUS_LABELS[v.status]} · {formatDateTime(v.created_at)}
                    </p>
                  </div>
                  <div className="flex flex-wrap gap-1">
                    <Button
                      size="sm"
                      variant="outline"
                      onClick={async () => {
                        try {
                          await openDesignVersion(v);
                        } catch (error) {
                          toast.error(getApiErrorMessage(error));
                        }
                      }}
                    >
                      <Download className="size-4" /> Open
                    </Button>
                    {v.status === "draft" && isDesigner && (
                      <Button size="sm" variant="outline" onClick={() => submit.mutate(v.id)}>
                        Send for check
                      </Button>
                    )}
                    {(v.status === "submitted" || v.status === "under_review") && isChecker && (
                      <>
                        <Button size="sm" onClick={() => approve.mutate(v.id)}>
                          Approve
                        </Button>
                        <Button
                          size="sm"
                          variant="outline"
                          onClick={() => {
                            const note = window.prompt("What should change?");
                            if (note) revision.mutate({ versionId: v.id, note });
                          }}
                        >
                          Ask changes
                        </Button>
                      </>
                    )}
                  </div>
                </div>
              ))
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="text-base">
              {isDesigner ? "Upload & send your design" : "Waiting for designer upload"}
            </CardTitle>
          </CardHeader>
          <CardContent className="space-y-3">
            {canUpload ? (
              <>
                <p className="text-xs text-muted-foreground">
                  Drop your artwork here, then send it to the receptionist for approval.
                </p>
                <FileDropzone
                  files={files}
                  onChange={setFiles}
                  maxFiles={1}
                  accept={{
                    "application/pdf": [".pdf"],
                    "image/*": [".png", ".jpg", ".jpeg", ".webp", ".svg"],
                    "application/zip": [".zip"],
                    "application/postscript": [".ai", ".eps"],
                  }}
                />
                <Button
                  disabled={!files[0] || upload.isPending}
                  onClick={() => files[0] && upload.mutate(files[0])}
                >
                  {upload.isPending ? "Sending…" : "Send to receptionist"}
                </Button>
                {latest && (
                  <p className="text-xs text-muted-foreground">
                    Latest on file: version {latest.version_number}
                  </p>
                )}
              </>
            ) : waitingOnReceptionist ? (
              <p className="text-sm text-muted-foreground">
                You already sent a version. If they ask for changes, you can upload again here.
              </p>
            ) : (
              <p className="text-sm text-muted-foreground">
                When the designer sends a version, approve it here or ask for changes.
              </p>
            )}
          </CardContent>
        </Card>
      </div>
    </PageContainer>
  );
}
