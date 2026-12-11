import { useEffect, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Pencil, Plus, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Badge } from "@/components/ui/badge";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from "@/components/ui/table";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { EmptyState } from "@/components/feedback/EmptyState";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { ConfirmDialog } from "@/components/feedback/ConfirmDialog";
import { getApiErrorMessage } from "@/lib/api/client";
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasPermission } from "@/lib/auth/permissions";
import { BranchType, type BranchType as BranchTypeValue } from "@/types/enums";
import type { Branch } from "@/types/models";
import {
  createBranch,
  deleteBranch,
  fetchBranches,
  updateBranch,
} from "@/features/branches/api";

const selectClass =
  "flex h-10 w-full rounded-lg border border-input bg-card px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring";

const TYPE_LABELS: Record<BranchTypeValue, string> = {
  office: "Office",
  workshop: "Workshop",
};

type BranchFormState = {
  code: string;
  name: string;
  type: BranchTypeValue;
  city: string;
  phone: string;
  is_active: boolean;
};

const emptyForm = (): BranchFormState => ({
  code: "",
  name: "",
  type: BranchType.Office,
  city: "",
  phone: "",
  is_active: true,
});

function isCentralBranch(branch: Branch) {
  if (branch.is_central) return true;
  return branch.code?.toUpperCase() === "HO" || branch.name?.trim().toLowerCase() === "head office";
}

function formFromBranch(branch: Branch): BranchFormState {
  return {
    code: branch.code,
    name: branch.name,
    type: branch.type,
    city: branch.city ?? "",
    phone: branch.phone ?? "",
    is_active: branch.is_active,
  };
}

function makeCode(name: string) {
  const slug = name
    .trim()
    .toUpperCase()
    .replace(/[^A-Z0-9]+/g, "-")
    .replace(/^-|-$/g, "")
    .slice(0, 12);
  return `${slug || "LOC"}-${Date.now().toString(36).toUpperCase().slice(-4)}`;
}

export function BranchesListPage() {
  const { user } = useAuth();
  const canManage = userHasPermission(user, "branches.manage");
  const qc = useQueryClient();
  const { data, isLoading } = useQuery({ queryKey: ["branches"], queryFn: fetchBranches });

  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState<Branch | null>(null);
  const [form, setForm] = useState<BranchFormState>(emptyForm);
  const [deleteTarget, setDeleteTarget] = useState<Branch | null>(null);

  useEffect(() => {
    if (!formOpen) return;
    setForm(editing ? formFromBranch(editing) : emptyForm());
  }, [formOpen, editing]);

  const saveMutation = useMutation({
    mutationFn: async () => {
      const payload = {
        code: form.code.trim() || makeCode(form.name),
        name: form.name.trim(),
        type: form.type,
        city: form.city.trim() || null,
        phone: form.phone.trim() || null,
        is_active: form.is_active,
        timezone: "UTC",
      };
      if (editing) {
        return updateBranch(editing.id, payload);
      }
      return createBranch(payload);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["branches"] });
      toast.success(editing ? "Location updated" : "Location created");
      setFormOpen(false);
      setEditing(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => deleteBranch(id),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["branches"] });
      toast.success("Location deleted");
      setDeleteTarget(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const openCreate = () => {
    setEditing(null);
    setFormOpen(true);
  };

  const openEdit = (branch: Branch) => {
    setEditing(branch);
    setFormOpen(true);
  };

  return (
    <PageContainer>
      <PageHeader
        title="Locations"
        description="Offices and job sites across the company."
        actions={
          canManage ? (
            <Button size="sm" onClick={openCreate}>
              <Plus className="size-4" /> New location
            </Button>
          ) : undefined
        }
      />

      {isLoading ? (
        <TableSkeleton />
      ) : !data?.data.length ? (
        <EmptyState
          title="No locations yet"
          description="Create your first office or job site to assign people."
          actionLabel={canManage ? "New location" : undefined}
          onAction={canManage ? openCreate : undefined}
        />
      ) : (
        <div className="overflow-hidden rounded-xl border border-border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Code</TableHead>
                <TableHead>Name</TableHead>
                <TableHead>Type</TableHead>
                <TableHead>City</TableHead>
                <TableHead>Status</TableHead>
                {canManage ? <TableHead className="w-28 text-right">Actions</TableHead> : null}
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.data.map((b) => {
                const central = isCentralBranch(b);
                return (
                  <TableRow key={b.id}>
                    <TableCell className="font-medium">
                      {b.code}
                      {central ? (
                        <Badge variant="outline" className="ml-2">
                          Central
                        </Badge>
                      ) : null}
                    </TableCell>
                    <TableCell>{b.name}</TableCell>
                    <TableCell>{TYPE_LABELS[b.type] ?? b.type}</TableCell>
                    <TableCell>{b.city ?? "—"}</TableCell>
                    <TableCell>
                      <Badge variant={b.is_active ? "success" : "muted"}>
                        {b.is_active ? "Active" : "Inactive"}
                      </Badge>
                    </TableCell>
                    {canManage ? (
                      <TableCell className="text-right">
                        <div className="flex justify-end gap-1">
                          <Button size="icon" variant="ghost" onClick={() => openEdit(b)} aria-label="Edit location">
                            <Pencil className="size-4" />
                          </Button>
                          {!central ? (
                            <Button
                              size="icon"
                              variant="ghost"
                              onClick={() => setDeleteTarget(b)}
                              aria-label="Delete location"
                            >
                              <Trash2 className="size-4 text-destructive" />
                            </Button>
                          ) : null}
                        </div>
                      </TableCell>
                    ) : null}
                  </TableRow>
                );
              })}
            </TableBody>
          </Table>
        </div>
      )}

      <Dialog
        open={formOpen}
        onOpenChange={(open) => {
          setFormOpen(open);
          if (!open) setEditing(null);
        }}
      >
        <DialogContent>
          <DialogHeader>
            <DialogTitle>{editing ? "Edit location" : "New location"}</DialogTitle>
            <DialogDescription>
              Offices handle intake and client handoff. Workshops run production.
            </DialogDescription>
          </DialogHeader>
          <form
            className="grid gap-4"
            onSubmit={(e) => {
              e.preventDefault();
              saveMutation.mutate();
            }}
          >
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2 sm:col-span-2">
                <Label htmlFor="branch-name">Name</Label>
                <Input
                  id="branch-name"
                  required
                  maxLength={120}
                  value={form.name}
                  onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
                  placeholder="e.g. Head Office"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="branch-city">City / area</Label>
                <Input
                  id="branch-city"
                  maxLength={100}
                  value={form.city}
                  onChange={(e) => setForm((f) => ({ ...f, city: e.target.value }))}
                  placeholder="e.g. Downtown"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="branch-type">Type</Label>
                <select
                  id="branch-type"
                  className={selectClass}
                  value={form.type}
                  onChange={(e) => setForm((f) => ({ ...f, type: e.target.value as BranchTypeValue }))}
                >
                  <option value={BranchType.Office}>Office</option>
                  <option value={BranchType.Workshop}>Workshop</option>
                </select>
              </div>
              <div className="space-y-2">
                <Label htmlFor="branch-phone">Phone</Label>
                <Input
                  id="branch-phone"
                  value={form.phone}
                  onChange={(e) => setForm((f) => ({ ...f, phone: e.target.value }))}
                  placeholder="Optional"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="branch-code">Code</Label>
                <Input
                  id="branch-code"
                  maxLength={20}
                  value={form.code}
                  disabled={!!editing && isCentralBranch(editing)}
                  onChange={(e) => setForm((f) => ({ ...f, code: e.target.value }))}
                  placeholder="Auto if blank"
                />
                {editing && isCentralBranch(editing) ? (
                  <p className="text-xs text-muted-foreground">Central branch code cannot be changed.</p>
                ) : null}
              </div>
            </div>
            {editing ? (
              <label className="flex items-center gap-2 text-sm">
                <input
                  type="checkbox"
                  className="size-4 rounded border-border"
                  checked={form.is_active}
                  onChange={(e) => setForm((f) => ({ ...f, is_active: e.target.checked }))}
                />
                Active
              </label>
            ) : null}
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setFormOpen(false)}>
                Cancel
              </Button>
              <Button type="submit" isLoading={saveMutation.isPending}>
                {editing ? "Save changes" : "Create location"}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!deleteTarget}
        onOpenChange={(open) => !open && setDeleteTarget(null)}
        title="Delete location?"
        description={
          deleteTarget
            ? `Remove “${deleteTarget.name}”. People assigned here will keep their accounts but lose this location.`
            : undefined
        }
        confirmLabel="Delete"
        destructive
        isLoading={deleteMutation.isPending}
        onConfirm={() => {
          if (!deleteTarget || isCentralBranch(deleteTarget)) {
            toast.error("The central branch cannot be deleted.");
            setDeleteTarget(null);
            return;
          }
          deleteMutation.mutate(deleteTarget.id);
        }}
      />
    </PageContainer>
  );
}
