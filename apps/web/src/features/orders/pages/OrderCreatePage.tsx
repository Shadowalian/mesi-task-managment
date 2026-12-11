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
import { useAuth } from "@/lib/auth/AuthContext";
import { userHasRole } from "@/lib/auth/permissions";
import {
  isDueDateNotBeforeToday,
  parseDueDateToIso,
  todayInputValue,
} from "@/lib/utils/format-date";
import { createCustomer } from "@/features/customers/api";
import { fetchJobTypes } from "@/features/job-types/api";
import { uploadOrderAttachment } from "@/features/orders/attachments-api";
import { createOrder, startOrder } from "@/features/orders/api";
import { fetchUsers } from "@/features/users/api";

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
  due_time: string;
  notes: string;
  assigned_receptionist_id: string;
  quoted_total: string;
  advance_amount: string;
}

export function OrderCreatePage() {
  const navigate = useNavigate();
  const { user } = useAuth();
  const isManager = userHasRole(user, "manager") || userHasRole(user, "super_admin");
  const [briefFiles, setBriefFiles] = useState<File[]>([]);
  const { data: jobTypesData } = useQuery({
    queryKey: ["job-types", "intake"],
    queryFn: () => fetchJobTypes({ with_products: true, active_only: true }),
  });
  const { data: usersData } = useQuery({
    queryKey: ["users", "receptionists-for-assign"],
    queryFn: fetchUsers,
    enabled: isManager,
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
      due_time: "17:00",
      notes: "",
      assigned_receptionist_id: "",
      quoted_total: "",
      advance_amount: "",
    },
  });

  const jobTypeId = watch("job_type_id");
  const productId = watch("product_id");
  const jobTypes = (jobTypesData?.data ?? []).filter((t) => t.is_active !== false);
  const selectedType = jobTypes.find((t) => String(t.id) === jobTypeId);
  const products = (selectedType?.products ?? []).filter((p) => p.is_active !== false);
  const selectedProduct = products.find((p) => String(p.id) === productId);
  const receptionists = (usersData?.data ?? []).filter(
    (u) => u.is_active && u.roles.includes("branch_receptionist")
  );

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

      let dueDateIso: string | undefined;
      let promisedAtIso: string | undefined;
      if (values.due_date.trim()) {
        const parsed = parseDueDateToIso(values.due_date);
        if (!parsed) {
          toast.error("Use due date as dd/mm/yy");
          return;
        }
        if (!isDueDateNotBeforeToday(parsed)) {
          toast.error("Due date cannot be before today");
          return;
        }
        dueDateIso = parsed;
        const time = (values.due_time || "17:00").trim() || "17:00";
        promisedAtIso = `${parsed}T${time}:00`;
      }

      const customer = await createCustomerMutation.mutateAsync({
        code: `CUS-${Date.now()}`,
        name: values.customer_name.trim(),
        type: "individual",
        credit_limit: 0,
        is_active: true,
      });

      const quotedTotal = values.quoted_total.trim() ? Number(values.quoted_total) : undefined;
      const advanceAmount = values.advance_amount.trim() ? Number(values.advance_amount) : 0;
      if (quotedTotal !== undefined && Number.isNaN(quotedTotal)) {
        toast.error("Quoted total must be a number");
        return;
      }
      if (Number.isNaN(advanceAmount) || advanceAmount < 0) {
        toast.error("Advance payment must be a valid amount");
        return;
      }

      const order = await createOrder({
        customer_id: customer.id,
        priority: values.priority,
        notes: values.notes || undefined,
        due_date: dueDateIso,
        promised_at: promisedAtIso,
        currency: "ETB",
        advance_amount: advanceAmount || undefined,
        quoted_total: quotedTotal,
        assigned_receptionist_id: values.assigned_receptionist_id
          ? Number(values.assigned_receptionist_id)
          : undefined,
        items: [
          {
            product_id: Number(values.product_id),
            qty: Number(values.qty),
            unit: product?.unit ?? "pcs",
            description: values.notes || product?.name,
            requires_design: values.needs_design,
            unit_price: quotedTotal && Number(values.qty) > 0 ? quotedTotal / Number(values.qty) : undefined,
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

            {isManager ? (
              <div className="space-y-2">
                <Label>Receptionist to follow up</Label>
                <select className={selectClass} {...register("assigned_receptionist_id")}>
                  <option value="">Assign later</option>
                  {receptionists.map((r) => (
                    <option key={r.id} value={r.id}>
                      {r.name}
                      {r.branch?.name ? ` · ${r.branch.name}` : ""}
                    </option>
                  ))}
                </select>
                <p className="text-xs text-muted-foreground">
                  They will own follow-up for this job (design send-off, client updates).
                </p>
              </div>
            ) : null}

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

            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Label>Job total (ETB)</Label>
                <Input type="number" min="0" step="0.01" placeholder="Optional" {...register("quoted_total")} />
                <p className="text-xs text-muted-foreground">What the customer will pay for this job.</p>
              </div>
              <div className="space-y-2">
                <Label>Advance paid now (ETB)</Label>
                <Input type="number" min="0" step="0.01" placeholder="0" {...register("advance_amount")} />
                <p className="text-xs text-muted-foreground">Money taken at the desk today.</p>
              </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <div className="space-y-2">
                <Label htmlFor="due-date">Finish by date</Label>
                <Input
                  id="due-date"
                  type="date"
                  lang="en-GB"
                  min={todayInputValue()}
                  {...register("due_date", {
                    validate: (value) => {
                      if (!value?.trim()) return true;
                      const parsed = parseDueDateToIso(value);
                      if (!parsed) return "Invalid date";
                      if (!isDueDateNotBeforeToday(parsed)) return "Cannot be before today";
                      return true;
                    },
                  })}
                />
                {formState.errors.due_date?.message ? (
                  <p className="text-xs text-destructive">{String(formState.errors.due_date.message)}</p>
                ) : (
                  <p className="text-xs text-muted-foreground">Cannot pick before today</p>
                )}
              </div>
              <div className="space-y-2">
                <Label htmlFor="due-time">Finish by time</Label>
                <Input id="due-time" type="time" {...register("due_time")} />
                <p className="text-xs text-muted-foreground">Shown on the jobs calendar schedule</p>
              </div>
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
