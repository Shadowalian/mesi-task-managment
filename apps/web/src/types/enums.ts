export const RoleName = {
  SuperAdmin: "super_admin",
  Manager: "manager",
  BranchReceptionist: "branch_receptionist",
  Designer: "designer",
  WorkshopReceptionist: "workshop_receptionist",
} as const;
export type RoleName = (typeof RoleName)[keyof typeof RoleName];

export const ROLE_LABELS: Record<RoleName, string> = {
  super_admin: "Manager",
  manager: "Manager",
  branch_receptionist: "Receptionist",
  designer: "Designer",
  workshop_receptionist: "Workshop",
};

export const OrderStatus = {
  Draft: "draft",
  Quotation: "quotation",
  PendingPayment: "pending_payment",
  Confirmed: "confirmed",
  WaitingDesign: "waiting_design",
  Designing: "designing",
  RevisionRequested: "revision_requested",
  DesignApproved: "design_approved",
  WaitingProduction: "waiting_production",
  Printing: "printing",
  Finishing: "finishing",
  QualityCheck: "quality_check",
  Packaging: "packaging",
  ReadyForPickup: "ready_for_pickup",
  Delivered: "delivered",
  Cancelled: "cancelled",
  Completed: "completed",
} as const;
export type OrderStatus = (typeof OrderStatus)[keyof typeof OrderStatus];

export const ORDER_STATUS_LABELS: Record<OrderStatus, string> = {
  draft: "Not started",
  quotation: "Not started",
  pending_payment: "Not started",
  confirmed: "Not started",
  waiting_design: "Assigned",
  designing: "Designer",
  revision_requested: "Designer",
  design_approved: "Design approved",
  waiting_production: "Workshop",
  printing: "Workshop",
  finishing: "Workshop",
  quality_check: "Workshop",
  packaging: "Workshop",
  ready_for_pickup: "Finished · waiting for customer",
  delivered: "Done",
  cancelled: "Cancelled",
  completed: "Done",
};

/** The only columns shown on the Jobs board. */
export const ORDER_BOARD_COLUMNS = [
  {
    id: "not_started",
    title: "Not started",
    statuses: ["draft", "quotation", "pending_payment", "confirmed"] as OrderStatus[],
  },
  {
    id: "assigned",
    title: "Assigned",
    statuses: ["waiting_design"] as OrderStatus[],
  },
  {
    id: "designer",
    title: "Designer",
    statuses: ["designing", "revision_requested"] as OrderStatus[],
  },
  {
    id: "design_approved",
    title: "Design approved",
    statuses: ["design_approved"] as OrderStatus[],
  },
  {
    id: "workshop",
    title: "Workshop",
    statuses: [
      "waiting_production",
      "printing",
      "finishing",
      "quality_check",
      "packaging",
    ] as OrderStatus[],
  },
  {
    id: "waiting_customer",
    title: "Finished · waiting for customer",
    statuses: ["ready_for_pickup"] as OrderStatus[],
  },
  {
    id: "done",
    title: "Done",
    statuses: ["delivered", "completed"] as OrderStatus[],
  },
] as const;

/** @deprecated Use ORDER_BOARD_COLUMNS — kept for older imports. */
export const ORDER_KANBAN_STATUSES: OrderStatus[] = ORDER_BOARD_COLUMNS.flatMap(
  (column) => column.statuses
);

export const OrderPriority = {
  Low: "low",
  Normal: "normal",
  High: "high",
  Urgent: "urgent",
} as const;
export type OrderPriority = (typeof OrderPriority)[keyof typeof OrderPriority];

export const ORDER_PRIORITY_LABELS: Record<OrderPriority, string> = {
  low: "No rush",
  normal: "Normal",
  high: "Important",
  urgent: "Urgent",
};

export const ProductionStage = {
  Waiting: "waiting",
  Scheduled: "scheduled",
  Printing: "printing",
  Cutting: "cutting",
  Laminating: "laminating",
  Binding: "binding",
  Finishing: "finishing",
  QualityControl: "quality_control",
  Packaging: "packaging",
  Completed: "completed",
  ReturnedToBranch: "returned_to_branch",
} as const;
export type ProductionStage = (typeof ProductionStage)[keyof typeof ProductionStage];

export const PRODUCTION_STAGE_LABELS: Record<ProductionStage, string> = {
  waiting: "Waiting",
  scheduled: "On the schedule",
  printing: "Printing",
  cutting: "Cutting",
  laminating: "Laminating",
  binding: "Binding",
  finishing: "Finishing",
  quality_control: "Quality check",
  packaging: "Packing",
  completed: "Finished",
  returned_to_branch: "Back at branch",
};

export const PRODUCTION_STAGE_ORDER: ProductionStage[] = [
  "waiting",
  "scheduled",
  "printing",
  "cutting",
  "laminating",
  "binding",
  "finishing",
  "quality_control",
  "packaging",
  "completed",
];

export const ProductionJobStatus = {
  Open: "open",
  OnHold: "on_hold",
  Completed: "completed",
  Cancelled: "cancelled",
} as const;
export type ProductionJobStatus = (typeof ProductionJobStatus)[keyof typeof ProductionJobStatus];

export const DesignRequestStatus = {
  Pending: "pending",
  Assigned: "assigned",
  InProgress: "in_progress",
  SubmittedForReview: "submitted_for_review",
  ChangesRequested: "changes_requested",
  Approved: "approved",
  Cancelled: "cancelled",
} as const;
export type DesignRequestStatus = (typeof DesignRequestStatus)[keyof typeof DesignRequestStatus];

export const DESIGN_REQUEST_STATUS_LABELS: Record<DesignRequestStatus, string> = {
  pending: "Needs a designer",
  assigned: "Sent to designer",
  in_progress: "Designer working",
  submitted_for_review: "Ready to check",
  changes_requested: "Asked for changes",
  approved: "Approved",
  cancelled: "Cancelled",
};

export const DesignVersionStatus = {
  Draft: "draft",
  Submitted: "submitted",
  UnderReview: "under_review",
  Approved: "approved",
  Rejected: "rejected",
  Superseded: "superseded",
} as const;
export type DesignVersionStatus = (typeof DesignVersionStatus)[keyof typeof DesignVersionStatus];

export const DESIGN_VERSION_STATUS_LABELS: Record<DesignVersionStatus, string> = {
  draft: "Not sent yet",
  submitted: "Waiting for check",
  under_review: "Being checked",
  approved: "Approved",
  rejected: "Needs changes",
  superseded: "Older version",
};

export const QuotationStatus = {
  Draft: "draft",
  Sent: "sent",
  Accepted: "accepted",
  Rejected: "rejected",
  Expired: "expired",
} as const;
export type QuotationStatus = (typeof QuotationStatus)[keyof typeof QuotationStatus];

export const QUOTATION_STATUS_LABELS: Record<QuotationStatus, string> = {
  draft: "Draft",
  sent: "Sent",
  accepted: "Accepted",
  rejected: "Rejected",
  expired: "Expired",
};

export const InvoiceStatus = {
  Draft: "draft",
  Issued: "issued",
  PartiallyPaid: "partially_paid",
  Paid: "paid",
  Void: "void",
  Refunded: "refunded",
} as const;
export type InvoiceStatus = (typeof InvoiceStatus)[keyof typeof InvoiceStatus];

export const INVOICE_STATUS_LABELS: Record<InvoiceStatus, string> = {
  draft: "Draft",
  issued: "Issued",
  partially_paid: "Partially Paid",
  paid: "Paid",
  void: "Void",
  refunded: "Refunded",
};

export const PaymentStatus = {
  Pending: "pending",
  Cleared: "cleared",
  Bounced: "bounced",
  Refunded: "refunded",
} as const;
export type PaymentStatus = (typeof PaymentStatus)[keyof typeof PaymentStatus];

export const PaymentMethod = {
  Cash: "cash",
  Card: "card",
  BankTransfer: "bank_transfer",
  Cheque: "cheque",
  Wallet: "wallet",
} as const;
export type PaymentMethod = (typeof PaymentMethod)[keyof typeof PaymentMethod];

export const PAYMENT_METHOD_LABELS: Record<PaymentMethod, string> = {
  cash: "Cash",
  card: "Card",
  bank_transfer: "Bank Transfer",
  cheque: "Cheque",
  wallet: "Wallet",
};

export const DeliveryStatus = {
  Pending: "pending",
  Dispatched: "dispatched",
  InTransit: "in_transit",
  Received: "received",
  Delivered: "delivered",
  Failed: "failed",
} as const;
export type DeliveryStatus = (typeof DeliveryStatus)[keyof typeof DeliveryStatus];

export const DeliveryType = {
  BranchReturn: "branch_return",
  CustomerDelivery: "customer_delivery",
  CustomerPickup: "customer_pickup",
} as const;
export type DeliveryType = (typeof DeliveryType)[keyof typeof DeliveryType];

export const BranchType = {
  Office: "office",
  Workshop: "workshop",
} as const;
export type BranchType = (typeof BranchType)[keyof typeof BranchType];

export const MachineType = {
  Printer: "printer",
  Cutter: "cutter",
  Laminator: "laminator",
  Binder: "binder",
  Finisher: "finisher",
  Packager: "packager",
} as const;
export type MachineType = (typeof MachineType)[keyof typeof MachineType];

export const MachineStatus = {
  Idle: "idle",
  Running: "running",
  Maintenance: "maintenance",
  Offline: "offline",
} as const;
export type MachineStatus = (typeof MachineStatus)[keyof typeof MachineStatus];

export type StatusBadgeTone =
  | "default"
  | "gold"
  | "aqua"
  | "success"
  | "warning"
  | "destructive"
  | "muted";

export const ORDER_STATUS_TONE: Record<OrderStatus, StatusBadgeTone> = {
  draft: "muted",
  quotation: "muted",
  pending_payment: "warning",
  confirmed: "aqua",
  waiting_design: "warning",
  designing: "aqua",
  revision_requested: "destructive",
  design_approved: "success",
  waiting_production: "warning",
  printing: "aqua",
  finishing: "aqua",
  quality_check: "gold",
  packaging: "gold",
  ready_for_pickup: "success",
  delivered: "success",
  cancelled: "destructive",
  completed: "success",
};

export const INVOICE_STATUS_TONE: Record<InvoiceStatus, StatusBadgeTone> = {
  draft: "muted",
  issued: "warning",
  partially_paid: "gold",
  paid: "success",
  void: "destructive",
  refunded: "aqua",
};

export const QUOTATION_STATUS_TONE: Record<QuotationStatus, StatusBadgeTone> = {
  draft: "muted",
  sent: "warning",
  accepted: "success",
  rejected: "destructive",
  expired: "muted",
};

export const DESIGN_REQUEST_STATUS_TONE: Record<DesignRequestStatus, StatusBadgeTone> = {
  pending: "muted",
  assigned: "warning",
  in_progress: "aqua",
  submitted_for_review: "gold",
  changes_requested: "destructive",
  approved: "success",
  cancelled: "destructive",
};
