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
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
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
import type { JobType, Product } from "@/types/models";
import {
  createJobType,
  createProduct,
  deleteJobType,
  deleteProduct,
  fetchJobTypes,
  updateJobType,
  updateProduct,
} from "@/features/job-types/api";

function makeCode(name: string, prefix: string) {
  const slug = name
    .trim()
    .toUpperCase()
    .replace(/[^A-Z0-9]+/g, "-")
    .replace(/^-|-$/g, "")
    .slice(0, 10);
  return `${prefix}-${slug || "ITEM"}-${Date.now().toString(36).toUpperCase().slice(-3)}`;
}

export function JobTypesPage() {
  const { user } = useAuth();
  const isManager = !!user?.roles?.some((r) => r === "manager" || r === "super_admin");
  const qc = useQueryClient();

  const { data, isLoading } = useQuery({
    queryKey: ["job-types"],
    queryFn: () => fetchJobTypes({ with_products: true }),
  });

  const [typeOpen, setTypeOpen] = useState(false);
  const [editingType, setEditingType] = useState<JobType | null>(null);
  const [typeName, setTypeName] = useState("");
  const [typeCode, setTypeCode] = useState("");
  const [typeDescription, setTypeDescription] = useState("");
  const [deleteTypeTarget, setDeleteTypeTarget] = useState<JobType | null>(null);

  const [productOpen, setProductOpen] = useState(false);
  const [productJobType, setProductJobType] = useState<JobType | null>(null);
  const [editingProduct, setEditingProduct] = useState<Product | null>(null);
  const [productName, setProductName] = useState("");
  const [productCode, setProductCode] = useState("");
  const [productUnit, setProductUnit] = useState("pcs");
  const [productNeedsDesign, setProductNeedsDesign] = useState(true);
  const [deleteProductTarget, setDeleteProductTarget] = useState<Product | null>(null);

  useEffect(() => {
    if (!typeOpen) return;
    setTypeName(editingType?.name ?? "");
    setTypeCode(editingType?.code ?? "");
    setTypeDescription(editingType?.description ?? "");
  }, [typeOpen, editingType]);

  useEffect(() => {
    if (!productOpen) return;
    setProductName(editingProduct?.name ?? "");
    setProductCode(editingProduct?.code ?? "");
    setProductUnit(editingProduct?.unit ?? "pcs");
    setProductNeedsDesign(editingProduct?.requires_design ?? true);
  }, [productOpen, editingProduct]);

  const saveType = useMutation({
    mutationFn: async () => {
      const payload = {
        name: typeName.trim(),
        code: typeCode.trim() || makeCode(typeName, "TYPE"),
        description: typeDescription.trim() || null,
        is_active: true,
      };
      if (editingType) return updateJobType(editingType.id, payload);
      return createJobType(payload);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["job-types"] });
      toast.success(editingType ? "Job type updated" : "Job type created");
      setTypeOpen(false);
      setEditingType(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const removeType = useMutation({
    mutationFn: (id: number) => deleteJobType(id),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["job-types"] });
      toast.success("Job type deleted");
      setDeleteTypeTarget(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const saveProduct = useMutation({
    mutationFn: async () => {
      if (!productJobType) throw new Error("Pick a job type first");
      const payload = {
        job_type_id: productJobType.id,
        name: productName.trim(),
        code: productCode.trim() || makeCode(productName, "PRD"),
        unit: productUnit.trim() || "pcs",
        requires_design: productNeedsDesign,
        is_active: true,
      };
      if (editingProduct) return updateProduct(editingProduct.id, payload);
      return createProduct(payload);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["job-types"] });
      qc.invalidateQueries({ queryKey: ["products"] });
      toast.success(editingProduct ? "Product updated" : "Product added");
      setProductOpen(false);
      setEditingProduct(null);
      setProductJobType(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const removeProduct = useMutation({
    mutationFn: (id: number) => deleteProduct(id),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["job-types"] });
      qc.invalidateQueries({ queryKey: ["products"] });
      toast.success("Product deleted");
      setDeleteProductTarget(null);
    },
    onError: (e) => toast.error(getApiErrorMessage(e)),
  });

  const openCreateType = () => {
    setEditingType(null);
    setTypeOpen(true);
  };

  const openEditType = (type: JobType) => {
    setEditingType(type);
    setTypeOpen(true);
  };

  const openCreateProduct = (type: JobType) => {
    setProductJobType(type);
    setEditingProduct(null);
    setProductOpen(true);
  };

  const openEditProduct = (type: JobType, product: Product) => {
    setProductJobType(type);
    setEditingProduct(product);
    setProductOpen(true);
  };

  if (!isManager) {
    return (
      <PageContainer>
        <PageHeader title="Job types" description="Only the manager can set job types and products." />
        <EmptyState title="No access" description="Ask your manager to manage the catalog." />
      </PageContainer>
    );
  }

  return (
    <PageContainer>
      <PageHeader
        title="Job types"
        description="Manager sets job types. Under each type, add the products reception can sell."
        actions={
          <Button size="sm" onClick={openCreateType}>
            <Plus className="size-4" /> New job type
          </Button>
        }
      />

      {isLoading ? (
        <TableSkeleton />
      ) : !data?.data.length ? (
        <EmptyState
          title="No job types yet"
          description="Create a type like Stationery or Marketing, then add products under it."
          actionLabel="New job type"
          onAction={openCreateType}
        />
      ) : (
        <div className="grid gap-4 lg:grid-cols-2">
          {data.data.map((type) => (
            <Card key={type.id}>
              <CardHeader className="flex flex-row items-start justify-between gap-3 space-y-0">
                <div>
                  <CardTitle className="text-base">{type.name}</CardTitle>
                  <p className="mt-1 text-xs text-muted-foreground">
                    {type.code}
                    {type.description ? ` · ${type.description}` : ""}
                  </p>
                </div>
                <div className="flex items-center gap-1">
                  <Badge variant="outline">{type.products?.length ?? type.products_count ?? 0} products</Badge>
                  <Button size="icon" variant="ghost" onClick={() => openEditType(type)} aria-label="Edit job type">
                    <Pencil className="size-4" />
                  </Button>
                  <Button
                    size="icon"
                    variant="ghost"
                    onClick={() => setDeleteTypeTarget(type)}
                    aria-label="Delete job type"
                  >
                    <Trash2 className="size-4 text-destructive" />
                  </Button>
                </div>
              </CardHeader>
              <CardContent className="space-y-3">
                {(type.products ?? []).length === 0 ? (
                  <p className="text-sm text-muted-foreground">No products under this type yet.</p>
                ) : (
                  <ul className="space-y-2">
                    {(type.products ?? []).map((product) => (
                      <li
                        key={product.id}
                        className="flex items-center justify-between gap-2 rounded-lg border border-border px-3 py-2 text-sm"
                      >
                        <div>
                          <p className="font-medium">{product.name}</p>
                          <p className="text-xs text-muted-foreground">
                            {product.code} · {product.unit} ·{" "}
                            {product.requires_design ? "Needs design" : "No design"}
                          </p>
                        </div>
                        <div className="flex items-center gap-1">
                          <Button
                            size="icon"
                            variant="ghost"
                            onClick={() => openEditProduct(type, product)}
                            aria-label="Edit product"
                          >
                            <Pencil className="size-4" />
                          </Button>
                          <Button
                            size="icon"
                            variant="ghost"
                            onClick={() => setDeleteProductTarget(product)}
                            aria-label="Delete product"
                          >
                            <Trash2 className="size-4 text-destructive" />
                          </Button>
                        </div>
                      </li>
                    ))}
                  </ul>
                )}
                <Button size="sm" variant="outline" onClick={() => openCreateProduct(type)}>
                  <Plus className="size-4" /> Add product
                </Button>
              </CardContent>
            </Card>
          ))}
        </div>
      )}

      <Dialog
        open={typeOpen}
        onOpenChange={(open) => {
          setTypeOpen(open);
          if (!open) setEditingType(null);
        }}
      >
        <DialogContent>
          <DialogHeader>
            <DialogTitle>{editingType ? "Edit job type" : "New job type"}</DialogTitle>
            <DialogDescription>Examples: Stationery, Marketing print, Signage.</DialogDescription>
          </DialogHeader>
          <form
            className="grid gap-4"
            onSubmit={(e) => {
              e.preventDefault();
              saveType.mutate();
            }}
          >
            <div className="space-y-2">
              <Label htmlFor="type-name">Name</Label>
              <Input
                id="type-name"
                required
                value={typeName}
                onChange={(e) => setTypeName(e.target.value)}
                placeholder="e.g. Stationery"
              />
            </div>
            <div className="space-y-2">
              <Label htmlFor="type-code">Code</Label>
              <Input
                id="type-code"
                value={typeCode}
                onChange={(e) => setTypeCode(e.target.value)}
                placeholder="Auto if blank"
              />
            </div>
            <div className="space-y-2">
              <Label htmlFor="type-description">Description</Label>
              <Input
                id="type-description"
                value={typeDescription}
                onChange={(e) => setTypeDescription(e.target.value)}
                placeholder="Optional"
              />
            </div>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setTypeOpen(false)}>
                Cancel
              </Button>
              <Button type="submit" isLoading={saveType.isPending}>
                {editingType ? "Save changes" : "Create job type"}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      <Dialog
        open={productOpen}
        onOpenChange={(open) => {
          setProductOpen(open);
          if (!open) {
            setEditingProduct(null);
            setProductJobType(null);
          }
        }}
      >
        <DialogContent>
          <DialogHeader>
            <DialogTitle>{editingProduct ? "Edit product" : "Add product"}</DialogTitle>
            <DialogDescription>
              Under {productJobType?.name ?? "this job type"}. Reception picks this when creating a job.
            </DialogDescription>
          </DialogHeader>
          <form
            className="grid gap-4"
            onSubmit={(e) => {
              e.preventDefault();
              saveProduct.mutate();
            }}
          >
            <div className="space-y-2">
              <Label htmlFor="product-name">Product name</Label>
              <Input
                id="product-name"
                required
                value={productName}
                onChange={(e) => setProductName(e.target.value)}
                placeholder="e.g. Business cards"
              />
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Label htmlFor="product-code">Code</Label>
                <Input
                  id="product-code"
                  value={productCode}
                  onChange={(e) => setProductCode(e.target.value)}
                  placeholder="Auto if blank"
                />
              </div>
              <div className="space-y-2">
                <Label htmlFor="product-unit">Unit</Label>
                <Input
                  id="product-unit"
                  value={productUnit}
                  onChange={(e) => setProductUnit(e.target.value)}
                  placeholder="pcs"
                />
              </div>
              <label className="flex items-center gap-2 text-sm sm:col-span-2">
                <input
                  type="checkbox"
                  className="size-4 rounded border-border"
                  checked={productNeedsDesign}
                  onChange={(e) => setProductNeedsDesign(e.target.checked)}
                />
                Needs design
              </label>
            </div>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setProductOpen(false)}>
                Cancel
              </Button>
              <Button type="submit" isLoading={saveProduct.isPending}>
                {editingProduct ? "Save changes" : "Add product"}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      <ConfirmDialog
        open={!!deleteTypeTarget}
        onOpenChange={(open) => !open && setDeleteTypeTarget(null)}
        title="Delete job type?"
        description={
          deleteTypeTarget
            ? `Remove “${deleteTypeTarget.name}” and its products from the catalog.`
            : undefined
        }
        confirmLabel="Delete"
        destructive
        isLoading={removeType.isPending}
        onConfirm={() => deleteTypeTarget && removeType.mutate(deleteTypeTarget.id)}
      />

      <ConfirmDialog
        open={!!deleteProductTarget}
        onOpenChange={(open) => !open && setDeleteProductTarget(null)}
        title="Delete product?"
        description={
          deleteProductTarget ? `Remove “${deleteProductTarget.name}” from this job type.` : undefined
        }
        confirmLabel="Delete"
        destructive
        isLoading={removeProduct.isPending}
        onConfirm={() => deleteProductTarget && removeProduct.mutate(deleteProductTarget.id)}
      />
    </PageContainer>
  );
}
