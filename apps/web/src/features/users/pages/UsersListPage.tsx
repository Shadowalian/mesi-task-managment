import { useEffect, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Pencil, Plus, Trash2, UserX, UserCheck } from "lucide-react";
import { toast } from "sonner";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Avatar } from "@/components/ui/avatar";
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
import { ROLE_LABELS, RoleName, type RoleName as RoleNameValue } from "@/types/enums";
import type { Branch, User } from "@/types/models";
import { fetchBranches } from "@/features/branches/api";
import {
  createUser,
  deleteUser,
  fetchUsers,
  updateUser,
  updateUserStatus,
} from "@/features/users/api";

const selectClass =
  "flex h-10 w-full rounded-lg border border-input bg-card px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring";

/** Manager is the company admin — assign staff under them. */
const ASSIGNABLE_ROLES: RoleNameValue[] = [
  RoleName.Manager,
  RoleName.BranchReceptionist,
  RoleName.Designer,
  RoleName.WorkshopReceptionist,
];

type UserFormState = {
  name: string;
  email: string;
  phone: string;
  password: string;
  branch_id: string;
  branch_ids: number[];
  role: RoleNameValue;
  is_active: boolean;
};

const emptyForm = (): UserFormState => ({
  name: "",
  email: "",
  phone: "",
  password: "",
  branch_id: "",
  branch_ids: [],
  role: RoleName.BranchReceptionist,
  is_active: true,
});

function formFromUser(user: User): UserFormState {
  const ids =
    user.branch_ids?.length
      ? user.branch_ids
      : user.branches?.map((b) => b.id) ?? (user.branch_id ? [user.branch_id] : []);

  return {
    name: user.name,
    email: user.email,
    phone: user.phone ?? "",
    password: "",
    branch_id: user.branch_id ? String(user.branch_id) : "",
    branch_ids: ids,
    role: user.roles[0] ?? RoleName.BranchReceptionist,
    is_active: user.is_active,
  };
}

function locationLabel(branch: Branch) {
  const kind = branch.type === "workshop" ? "Workshop" : "Office";
  return `${branch.name}${branch.city ? ` · ${branch.city}` : ""} (${kind})`;
}

function assignedLocationSummary(user: User) {
  const names = user.branches?.map((b) => b.name) ?? (user.branch ? [user.branch.name] : []);
  if (!names.length) return "—";
  if (names.length === 1) return names[0];
  return `${names[0]} +${names.length - 1}`;
}

export function UsersListPage() {
  const { user: me } = useAuth();
  const canManage = userHasPermission(me, "users.manage");
  const qc = useQueryClient();
  const { data, isLoading } = useQuery({ queryKey: ["users"], queryFn: fetchUsers });
  const { data: branches, isLoading: branchesLoading } = useQuery({
    queryKey: ["branches"],
    queryFn: fetchBranches,
    enabled: canManage,
  });

  const [formOpen, setFormOpen] = useState(false);
  const [editing, setEditing] = useState<User | null>(null);
  const [form, setForm] = useState<UserFormState>(emptyForm);
  const [deleteTarget, setDeleteTarget] = useState<User | null>(null);

  useEffect(() => {
    if (!formOpen) return;
    setForm(editing ? formFromUser(editing) : emptyForm());
  }, [formOpen, editing]);

  const saveMutation = useMutation({
    mutationFn: async () => {
      const branchIds = [...form.branch_ids];
      const primary = form.branch_id ? Number(form.branch_id) : null;
      if (primary && !branchIds.includes(primary)) branchIds.push(primary);

      if (branchIds.length === 0) {
        throw new Error("Assign at least one location (office or workshop).");
      }

      const payload = {
        name: form.name.trim(),
        email: form.email.trim(),
        phone: form.phone.trim() || null,
        branch_id: primary ?? branchIds[0],
        branch_ids: branchIds,
        roles: [form.role],
        is_active: form.is_active,
        ...(form.password.trim() ? { password: form.password.trim() } : {}),
      };

      if (editing) {
        return updateUser(editing.id, payload);
      }
      if (!form.password.trim()) {
        throw new Error("Password is required for new people.");
      }
      return createUser({ ...payload, password: form.password.trim() });
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["users"] });
      toast.success(editing ? "Person updated" : "Person added");
      setFormOpen(false);
      setEditing(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e, e instanceof Error ? e.message : undefined)),
  });

  const deleteMutation = useMutation({
    mutationFn: (id: number) => deleteUser(id),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["users"] });
      toast.success("Person removed");
      setDeleteTarget(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const statusMutation = useMutation({
    mutationFn: ({ id, is_active }: { id: number; is_active: boolean }) =>
      updateUserStatus(id, is_active),
    onSuccess: (_, vars) => {
      qc.invalidateQueries({ queryKey: ["users"] });
      toast.success(vars.is_active ? "Person reactivated" : "Person deactivated");
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const openCreate = () => {
    setEditing(null);
    setFormOpen(true);
  };

  const openEdit = (person: User) => {
    setEditing(person);
    setFormOpen(true);
  };

  const branchOptions = branches?.data ?? [];
  const offices = branchOptions.filter((b) => b.type === "office");
  const workshops = branchOptions.filter((b) => b.type === "workshop");

  const toggleAssigned = (id: number) => {
    setForm((f) => {
      const has = f.branch_ids.includes(id);
      if (has) {
        if (f.branch_id === String(id) && f.branch_ids.length <= 1) {
          toast.error("Keep at least one assigned location");
          return f;
        }
        const next = f.branch_ids.filter((x) => x !== id);
        const nextPrimary =
          f.branch_id === String(id) ? (next[0] ? String(next[0]) : "") : f.branch_id;
        return { ...f, branch_ids: next, branch_id: nextPrimary };
      }
      return { ...f, branch_ids: [...f.branch_ids, id] };
    });
  };

  const setPrimary = (id: string) => {
    setForm((f) => {
      const num = Number(id);
      const ids = f.branch_ids.includes(num) ? f.branch_ids : [...f.branch_ids, num];
      return { ...f, branch_id: id, branch_ids: ids };
    });
  };

  return (
    <PageContainer>
      <PageHeader
        title="Team"
        description="Add people, set roles, and assign them to offices and workshops."
        actions={
          canManage ? (
            <Button
              size="sm"
              onClick={openCreate}
              disabled={branchesLoading || branchOptions.length === 0}
            >
              <Plus className="size-4" /> Add person
            </Button>
          ) : undefined
        }
      />

      {canManage && !isLoading && branchOptions.length === 0 ? (
        <p className="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-100">
          Create a location first — then assign people and roles.
        </p>
      ) : null}

      {isLoading ? (
        <TableSkeleton />
      ) : !data?.data.length ? (
        <EmptyState
          title="No people yet"
          description="Add receptionists, designers, and workshop staff."
          actionLabel={canManage && branchOptions.length > 0 ? "Add person" : undefined}
          onAction={canManage && branchOptions.length > 0 ? openCreate : undefined}
        />
      ) : (
        <div className="overflow-hidden rounded-xl border border-border">
          <Table>
            <TableHeader>
              <TableRow>
                <TableHead>Person</TableHead>
                <TableHead>Email</TableHead>
                <TableHead>Locations</TableHead>
                <TableHead>Roles</TableHead>
                <TableHead>Status</TableHead>
                {canManage ? <TableHead className="w-36 text-right">Actions</TableHead> : null}
              </TableRow>
            </TableHeader>
            <TableBody>
              {data.data.map((u) => {
                const isSelf = u.id === me?.id;
                const isProtectedManager =
                  u.roles.includes("manager") || u.roles.includes("super_admin");
                return (
                  <TableRow key={u.id}>
                    <TableCell>
                      <div className="flex items-center gap-2">
                        <Avatar name={u.name} size="sm" />
                        <span className="font-medium">{u.name}</span>
                      </div>
                    </TableCell>
                    <TableCell>{u.email}</TableCell>
                    <TableCell>
                      <span className="text-sm" title={(u.branches ?? []).map((b) => b.name).join(", ")}>
                        {assignedLocationSummary(u)}
                      </span>
                    </TableCell>
                    <TableCell>
                      <div className="flex flex-wrap gap-1">
                        {u.roles.map((r) => (
                          <Badge key={r} variant="outline">
                            {ROLE_LABELS[r]}
                          </Badge>
                        ))}
                      </div>
                    </TableCell>
                    <TableCell>
                      <Badge variant={u.is_active ? "success" : "muted"}>
                        {u.is_active ? "Active" : "Inactive"}
                      </Badge>
                    </TableCell>
                    {canManage ? (
                      <TableCell className="text-right">
                        <div className="flex justify-end gap-1">
                          <Button size="icon" variant="ghost" onClick={() => openEdit(u)} aria-label="Edit person">
                            <Pencil className="size-4" />
                          </Button>
                          <Button
                            size="icon"
                            variant="ghost"
                            disabled={isSelf || isProtectedManager || statusMutation.isPending}
                            title={isProtectedManager ? "Manager cannot be deactivated" : undefined}
                            onClick={() =>
                              statusMutation.mutate({ id: u.id, is_active: !u.is_active })
                            }
                            aria-label={u.is_active ? "Deactivate" : "Reactivate"}
                          >
                            {u.is_active ? (
                              <UserX className="size-4" />
                            ) : (
                              <UserCheck className="size-4" />
                            )}
                          </Button>
                          {!isProtectedManager ? (
                            <Button
                              size="icon"
                              variant="ghost"
                              disabled={isSelf}
                              onClick={() => setDeleteTarget(u)}
                              aria-label="Delete person"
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
        <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>{editing ? "Edit person" : "Add person"}</DialogTitle>
            <DialogDescription>
              Receptionists can be assigned to multiple offices and workshops. Pick a home location,
              then tick every site they cover.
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
              <div className="space-y-2">
                <Label htmlFor="user-name">Full name</Label>
                <Input
                  id="user-name"
                  required
                  maxLength={120}
                  value={form.name}
                  onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
                  placeholder="e.g. Jane Doe"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="user-email">Email</Label>
                <Input
                  id="user-email"
                  type="email"
                  required
                  value={form.email}
                  onChange={(e) => setForm((f) => ({ ...f, email: e.target.value }))}
                  placeholder="jane@printpress.local"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="user-role">Role</Label>
                <select
                  id="user-role"
                  className={selectClass}
                  value={form.role}
                  onChange={(e) => setForm((f) => ({ ...f, role: e.target.value as RoleNameValue }))}
                  disabled={editing?.id === me?.id}
                >
                  {ASSIGNABLE_ROLES.map((role) => (
                    <option key={role} value={role}>
                      {ROLE_LABELS[role]}
                    </option>
                  ))}
                </select>
              </div>
              <div className="space-y-2">
                <Label htmlFor="user-branch">Home location</Label>
                <select
                  id="user-branch"
                  className={selectClass}
                  required
                  value={form.branch_id}
                  onChange={(e) => setPrimary(e.target.value)}
                >
                  <option value="" disabled>
                    Select home…
                  </option>
                  {branchOptions.map((b) => (
                    <option key={b.id} value={b.id}>
                      {locationLabel(b)}
                    </option>
                  ))}
                </select>
              </div>
              <div className="space-y-2">
                <Label htmlFor="user-phone">Phone</Label>
                <Input
                  id="user-phone"
                  value={form.phone}
                  onChange={(e) => setForm((f) => ({ ...f, phone: e.target.value }))}
                  placeholder="Optional"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="user-password">
                  {editing ? "New password (optional)" : "Temporary password"}
                </Label>
                <Input
                  id="user-password"
                  type="text"
                  required={!editing}
                  minLength={8}
                  value={form.password}
                  onChange={(e) => setForm((f) => ({ ...f, password: e.target.value }))}
                  placeholder="At least 8 characters"
                />
              </div>
            </div>

            <div className="space-y-3 rounded-lg border border-border p-3">
              <div>
                <p className="text-sm font-medium">Assigned locations</p>
                <p className="text-xs text-muted-foreground">
                  Select two or more offices and/or workshops this person covers.
                </p>
              </div>
              {offices.length > 0 && (
                <div className="space-y-2">
                  <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    Offices
                  </p>
                  <div className="grid gap-2 sm:grid-cols-2">
                    {offices.map((b) => (
                      <label key={b.id} className="flex items-center gap-2 text-sm">
                        <input
                          type="checkbox"
                          className="size-4 rounded border-border"
                          checked={form.branch_ids.includes(b.id)}
                          onChange={() => toggleAssigned(b.id)}
                        />
                        <span>
                          {b.name}
                          {b.city ? ` · ${b.city}` : ""}
                        </span>
                      </label>
                    ))}
                  </div>
                </div>
              )}
              {workshops.length > 0 && (
                <div className="space-y-2">
                  <p className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    Workshops
                  </p>
                  <div className="grid gap-2 sm:grid-cols-2">
                    {workshops.map((b) => (
                      <label key={b.id} className="flex items-center gap-2 text-sm">
                        <input
                          type="checkbox"
                          className="size-4 rounded border-border"
                          checked={form.branch_ids.includes(b.id)}
                          onChange={() => toggleAssigned(b.id)}
                        />
                        <span>
                          {b.name}
                          {b.city ? ` · ${b.city}` : ""}
                        </span>
                      </label>
                    ))}
                  </div>
                </div>
              )}
            </div>

            {editing && editing.id !== me?.id ? (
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
                {editing ? "Save changes" : "Create user"}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!deleteTarget}
        onOpenChange={(open) => !open && setDeleteTarget(null)}
        title="Remove person?"
        description={
          deleteTarget
            ? `Delete “${deleteTarget.name}”. They will no longer be able to sign in.`
            : undefined
        }
        confirmLabel="Delete"
        destructive
        isLoading={deleteMutation.isPending}
        onConfirm={() => deleteTarget && deleteMutation.mutate(deleteTarget.id)}
      />
    </PageContainer>
  );
}
