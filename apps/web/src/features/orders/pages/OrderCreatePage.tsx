import { useState } from "react";
import { useForm } from "react-hook-form";
import { useNavigate } from "react-router-dom";
import { useMutation, useQuery } from "@tanstack/react-query";
import { toast } from "sonner";
import { PageContainer } from "@/components/layout/PageContainer";
import { PageHeader } from "@/components/layout/PageHeader";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Textarea } from "@/components/ui/textarea";
import { Card, CardContent } from "@/components/ui/card";
import { FileDropzone } from "@/components/uploads/FileDropzone";
import { getApiErrorMessage } from "@/lib/api/client";
import { createCustomer } from "@/features/customers/api";
import { fetchJobTypes } from "@/features/job-types/api";
import { uploadOrderAttachment } from "@/features/orders/attachments-api";
import { createOrder, startOrder } from "@/features/orders/api";

const selectClass =
  "flex h-10 w-full rounded-lg border border-input bg-card px-3 py-2 text-sm shadow-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring";

interface JobFormValues {
  customer_name: string;
  job_type_id: string;
  product_id: string;
  qty: string;
  needs_design: boolean;
  priority: string;
  due_date: string;
  notes: string;
}

export function OrderCreatePage() {
  const navigate = useNavigate();
  const [briefFiles, setBriefFiles] = useState<File[]>([]);
  const { data: jobTypesData } = useQuery({
    queryKey: ["job-types", "intake"],
    queryFn: () => fetchJobTypes({ with_products: true, active_only: true }),
  });
  const createCustomerMutation = useMutation({
    mutationFn: createCustomer,
  });

  const { register, handleSubmit, watch, setValue, formState } = useForm<JobFormValues>({
    defaultValues: {
      customer_name: "",
      job_type_id: "",
      product_id: "",
      qty: "1",
      needs_design: true,
      priority: "normal",
      due_date: "",
      notes: "",
    },
  });

  const jobTypeId = watch("job_type_id");
  const productId = watch("product_id");
  const jobTypes = (jobTypesData?.data ?? []).filter((t) => t.is_active !== false);
  const selectedType = jobTypes.find((t) => String(t.id) === jobTypeId);
  const products = (selectedType?.products ?? []).filter((p) => p.is_active !== false);
  const selectedProduct = products.find((p) => String(p.id) === productId);

  const onJobTypeChange = (value: string) => {
    setValue("job_type_id", value);
    setValue("product_id", "");
  };

  const onProductChange = (value: string) => {
    setValue("product_id", value);
    const product = products.find((p) => String(p.id) === value);
    if (product) setValue("needs_design", !!product.requires_design);
  };

  const onSubmit = async (values: JobFormValues) => {
    try {
      const product = products.find((p) => String(p.id) === values.product_id);

      const customer = await createCustomerMutation.mutateAsync({
        code: `CUS-${Date.now()}`,
        name: values.customer_name.trim(),
        type: "individual",
        credit_limit: 0,
        is_active: true,
      });

      const order = await createOrder({
        customer_id: customer.id,
        priority: values.priority,
        notes: values.notes || undefined,
        due_date: values.due_date || undefined,
        items: [
          {
            product_id: Number(values.product_id),
            qty: Number(values.qty),
            unit: product?.unit ?? "pcs",
            description: values.notes || product?.name,
            requires_design: values.needs_design,
          },
        ],
      });

      for (const file of briefFiles) {
        await uploadOrderAttachment(order.id, file);
      }

      await startOrder(order.id);
      toast.success(
        values.needs_design
          ? "Job started — next, send it to a designer"
          : "Job started — sent to the workshop"
      );
      navigate(`/orders/${order.id}`);
    } catch (error) {
      toast.error(getApiErrorMessage(error));
    }
  };

  return (
    <PageContainer>
      <PageHeader
        title="New job"
        description="Pick the job type, then the product under it. Attach client artwork for the designer."
      />
      <form onSubmit={handleSubmit(onSubmit)} className="max-w-xl space-y-6">
        <Card className="card-shadow">
          <CardContent className="grid gap-4 p-6">
            <div className="space-y-2">
              <Label>Customer</Label>
              <Input
                {...register("customer_name", { required: true })}
                placeholder="Client or company name"
                maxLength={160}
              />
            </div>

            <div className="space-y-2">
              <Label>Job type</Label>
              <select
                className={selectClass}
                value={jobTypeId}
                onChange={(e) => onJobTypeChange(e.target.value)}
                required
              >
                <option value="">Pick a job type</option>
                {jobTypes.map((t) => (
                  <option key={t.id} value={t.id}>
                    {t.name}
                  </option>
                ))}
              </select>
            </div>

            <div className="space-y-2">
              <Label>Product</Label>
              <select
                className={selectClass}
                value={productId}
                onChange={(e) => onProductChange(e.target.value)}
                required
                disabled={!jobTypeId}
              >
                <option value="">{jobTypeId ? "Pick a product" : "Choose a job type first"}</option>
                {products.map((p) => (
                  <option key={p.id} value={p.id}>
                    {p.name}
                  </option>
                ))}
              </select>
              {jobTypeId && products.length === 0 ? (
                <p className="text-xs text-muted-foreground">
                  No products under this type yet. Ask the manager to add some.
                </p>
              ) : null}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Label>How many?</Label>
                <Input type="number" min="1" step="1" {...register("qty", { required: true })} />
              </div>
              <div className="space-y-2">
                <Label>How urgent?</Label>
                <select className={selectClass} {...register("priority")}>
                  <option value="low">No rush</option>
                  <option value="normal">Normal</option>
                  <option value="high">Important</option>
                  <option value="urgent">Urgent</option>
                </select>
              </div>
            </div>

            <div className="space-y-2">
              <Label>When do they need it?</Label>
              <Input type="date" {...register("due_date")} />
            </div>

            <label className="flex items-start gap-3 rounded-xl border border-border bg-secondary/40 p-4">
              <input
                type="checkbox"
                className="mt-1 size-4 rounded border-border"
                {...register("needs_design")}
              />
              <span>
                <span className="block text-sm font-medium text-foreground">We need to design this</span>
                <span className="text-xs text-muted-foreground">
                  {selectedProduct?.requires_design
                    ? "This product usually needs design."
                    : "Turn on if your team must create the artwork."}
                </span>
              </span>
            </label>

            <div className="space-y-2">
              <Label>Notes for the team</Label>
              <Textarea rows={3} placeholder="Sizes, colors, special asks…" {...register("notes")} />
            </div>

            <div className="space-y-2">
              <Label>Files for the designer</Label>
              <p className="text-xs text-muted-foreground">
                Logos, references, or client artwork (PDF, PNG, JPG, ZIP…).
              </p>
              <FileDropzone files={briefFiles} onChange={setBriefFiles} maxFiles={8} />
            </div>
          </CardContent>
        </Card>

        <div className="flex gap-2">
          <Button type="submit" disabled={formState.isSubmitting} className="min-w-40">
            {formState.isSubmitting ? "Starting…" : "Create & start job"}
          </Button>
          <Button type="button" variant="outline" onClick={() => navigate("/orders")}>
            Back
          </Button>
        </div>
      </form>
    </PageContainer>
  );
}
