import type {
  BranchType,
  DeliveryStatus,
  DeliveryType,
  DesignRequestStatus,
  DesignVersionStatus,
  InvoiceStatus,
  MachineStatus,
  MachineType,
  OrderPriority,
  OrderStatus,
  PaymentMethod,
  PaymentStatus,
  ProductionJobStatus,
  ProductionStage,
  QuotationStatus,
  RoleName,
} from "./enums";

export interface Branch {
  id: number;
  code: string;
  name: string;
  type: BranchType;
  phone?: string | null;
  address?: string | null;
  city?: string | null;
  timezone: string;
  is_active: boolean;
  is_central?: boolean;
  manager_user_id?: number | null;
  manager?: User | null;
  created_at: string;
  updated_at: string;
}

export interface User {
  id: number;
  branch_id?: number | null;
  branch?: Branch | null;
  branch_ids?: number[];
  branches?: Branch[];
  name: string;
  email: string;
  phone?: string | null;
  avatar_path?: string | null;
  is_active: boolean;
  roles: RoleName[];
  last_login_at?: string | null;
  created_at: string;
  updated_at: string;
}

export interface Customer {
  id: number;
  branch_id: number;
  branch?: Branch | null;
  code: string;
  name: string;
  type: "individual" | "company";
  phone?: string | null;
  email?: string | null;
  tax_number?: string | null;
  address?: string | null;
  credit_limit: number;
  balance: number;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface JobType {
  id: number;
  code: string;
  name: string;
  description?: string | null;
  is_active: boolean;
  products_count?: number;
  products?: Product[];
  created_at?: string;
  updated_at?: string;
}

export interface Product {
  id: number;
  job_type_id?: number | null;
  job_type?: JobType | null;
  code: string;
  name: string;
  category?: string | null;
  unit: string;
  base_price: number;
  requires_design: boolean;
  is_active: boolean;
}

export interface Machine {
  id: number;
  branch_id: number;
  code: string;
  name: string;
  type: MachineType;
  stage: ProductionStage;
  status: MachineStatus;
  capacity_per_hour?: number | null;
  notes?: string | null;
}

export interface OrderItem {
  id: number;
  order_id: number;
  product_id: number;
  product?: Product | null;
  description?: string | null;
  qty: number;
  unit: string;
  width?: number | null;
  height?: number | null;
  unit_price: number;
  discount: number;
  tax_rate: number;
  line_total: number;
  specs?: Record<string, unknown> | null;
  requires_design: boolean;
  position: number;
}

export interface OrderStatusHistory {
  id: number;
  order_id: number;
  from_status?: OrderStatus | null;
  to_status: OrderStatus;
  changed_by: number;
  changer?: User | null;
  reason?: string | null;
  created_at: string;
}

export interface Order {
  id: number;
  number: string;
  branch_id: number;
  branch?: Branch | null;
  customer_id: number;
  customer?: Customer | null;
  created_by: number;
  creator?: User | null;
  assigned_manager_id?: number | null;
  assigned_manager?: User | null;
  assigned_receptionist_id?: number | null;
  assigned_receptionist?: User | null;
  status: OrderStatus;
  held_from_status?: OrderStatus | null;
  priority: OrderPriority;
  source: "walk_in" | "phone" | "email" | "portal";
  /** False for designers and workshop staff: the API leaves out every money field. */
  can_see_money?: boolean;
  currency?: string;
  subtotal?: number;
  discount?: number;
  tax?: number;
  total?: number;
  paid_amount?: number;
  balance_due?: number;
  due_date?: string | null;
  promised_at?: string | null;
  notes?: string | null;
  cancel_reason?: string | null;
  completed_at?: string | null;
  delivered_at?: string | null;
  items?: OrderItem[];
  attachments?: Attachment[];
  status_histories?: OrderStatusHistory[];
  design_requests?: DesignRequest[];
  production_jobs?: ProductionJob[];
  requires_design?: boolean;
  created_at: string;
  updated_at: string;
}

export interface QuotationItem {
  id: number;
  quotation_id: number;
  product_id: number;
  product?: Product | null;
  description?: string | null;
  qty: number;
  unit: string;
  unit_price: number;
  discount: number;
  tax_rate: number;
  line_total: number;
}

export interface Quotation {
  id: number;
  number: string;
  order_id?: number | null;
  branch_id: number;
  branch?: Branch | null;
  customer_id: number;
  customer?: Customer | null;
  prepared_by: number;
  preparer?: User | null;
  status: QuotationStatus;
  valid_until?: string | null;
  subtotal: number;
  discount: number;
  tax: number;
  total: number;
  terms?: string | null;
  sent_at?: string | null;
  decided_at?: string | null;
  decision_note?: string | null;
  items?: QuotationItem[];
  created_at: string;
  updated_at: string;
}

export interface DesignVersion {
  id: number;
  design_request_id: number;
  version_number: number;
  created_by: number;
  creator?: User | null;
  file_path: string;
  preview_path?: string | null;
  original_name: string;
  mime?: string | null;
  size: number;
  status: DesignVersionStatus;
  change_note?: string | null;
  submitted_at?: string | null;
  reviewed_by?: number | null;
  reviewed_at?: string | null;
  created_at: string;
}

export interface RevisionComment {
  id: number;
  design_version_id: number;
  parent_id?: number | null;
  author_id: number;
  author?: User | null;
  body: string;
  resolved_at?: string | null;
  created_at: string;
}

export interface DesignRequest {
  id: number;
  order_id: number;
  order?: Order | null;
  order_item_id?: number | null;
  order_item?: OrderItem | null;
  branch_id: number;
  requested_by: number;
  assigned_designer_id?: number | null;
  assigned_designer?: User | null;
  status: DesignRequestStatus;
  priority: OrderPriority;
  brief?: string | null;
  due_at?: string | null;
  assigned_at?: string | null;
  approved_at?: string | null;
  revision_count: number;
  versions?: DesignVersion[];
  created_at: string;
  updated_at: string;
}

export interface ProductionStageEvent {
  id: number;
  production_job_id: number;
  from_stage?: ProductionStage | null;
  to_stage: ProductionStage;
  machine_id?: number | null;
  operator_id: number;
  operator?: User | null;
  type: "advance" | "skip" | "rework" | "hold" | "resume";
  qty_ok: number;
  qty_rejected: number;
  reason?: string | null;
  notes?: string | null;
  created_at: string;
}

export interface ProductionJob {
  id: number;
  number: string;
  order_id: number;
  order?: Order | null;
  order_item_id: number;
  order_item?: OrderItem | null;
  branch_id: number;
  stage_route: ProductionStage[];
  current_stage: ProductionStage;
  status: ProductionJobStatus;
  assigned_to?: number | null;
  assignee?: User | null;
  machine_id?: number | null;
  machine?: Machine | null;
  qty_planned: number;
  qty_done: number;
  qty_rejected: number;
  scheduled_start?: string | null;
  scheduled_end?: string | null;
  started_at?: string | null;
  completed_at?: string | null;
  rework_count: number;
  priority: OrderPriority;
  stage_events?: ProductionStageEvent[];
  created_at: string;
  updated_at: string;
}

export interface Delivery {
  id: number;
  order_id: number;
  order?: Order | null;
  type: DeliveryType;
  from_branch_id: number;
  to_branch_id?: number | null;
  status: DeliveryStatus;
  driver_id?: number | null;
  courier_name?: string | null;
  tracking_code?: string | null;
  recipient_name?: string | null;
  dispatched_at?: string | null;
  received_at?: string | null;
  delivered_at?: string | null;
  failure_reason?: string | null;
  created_at: string;
}

export interface InvoiceLine {
  id: number;
  invoice_id: number;
  order_item_id?: number | null;
  description: string;
  qty: number;
  unit_price: number;
  tax_rate: number;
  line_total: number;
}

export interface Invoice {
  id: number;
  number: string;
  order_id: number;
  order?: Order | null;
  branch_id: number;
  branch?: Branch | null;
  customer_id: number;
  customer?: Customer | null;
  issued_by: number;
  status: InvoiceStatus;
  subtotal: number;
  discount: number;
  tax: number;
  total: number;
  paid_amount: number;
  balance: number;
  issued_at?: string | null;
  due_at?: string | null;
  void_reason?: string | null;
  lines?: InvoiceLine[];
  payments?: Payment[];
  created_at: string;
  updated_at: string;
}

export interface Payment {
  id: number;
  invoice_id: number;
  branch_id: number;
  method: PaymentMethod;
  status: PaymentStatus;
  amount: number;
  reference?: string | null;
  received_by: number;
  receiver?: User | null;
  received_at?: string | null;
  notes?: string | null;
  created_at: string;
}

export interface Attachment {
  id: number;
  uuid: string;
  attachable_type: string;
  attachable_id: number;
  disk?: string;
  path?: string;
  original_name: string;
  mime?: string | null;
  size: number;
  visibility: "internal" | "customer";
  uploaded_by: number;
  uploader?: User | null;
  download_url?: string;
  created_at: string;
}

export interface ActivityLog {
  id: number;
  subject_type: string;
  subject_id: number;
  causer_id?: number | null;
  causer?: User | null;
  branch_id?: number | null;
  event: string;
  description?: string | null;
  created_at: string;
}

export interface AppNotification {
  id: string;
  type: string;
  title: string;
  body?: string | null;
  read_at?: string | null;
  data?: Record<string, unknown> | null;
  created_at: string;
}
