# Entity Relationship Diagram — PrintHouse Management System

## Overview

Multi-branch printing workflow platform. Head Office hosts managers, designers, and workshop staff; branch locations employ receptionists scoped to their branch. Orders flow through quotation, design, production, delivery, and billing aggregates.

## Core Entities

### Organization

| Entity | Purpose | Key relationships |
|---|---|---|
| **branches** | Head office and branch locations | Has many users, customers, orders; optional manager (user) |
| **users** | Staff accounts with branch assignment | Belongs to branch; creates/operates orders, designs, production |
| **settings** | Global and branch-scoped configuration | Optional branch override via `(branch_id, key)` unique |

### Catalog

| Entity | Purpose | Key relationships |
|---|---|---|
| **products** | Printable product catalog with default production route | Referenced by order/quotation line items |
| **machines** | Workshop equipment at head office | Assigned to production jobs; tied to a production stage |

### Sales

| Entity | Purpose | Key relationships |
|---|---|---|
| **customers** | Branch-scoped customer records | Belongs to branch; has many orders and quotations |
| **orders** | Top-level workflow aggregate | Belongs to branch + customer; has items, history, design, production, delivery, invoices |
| **order_items** | Line items with specs and stage route | Belongs to order + product; one production job per item |
| **order_status_histories** | Append-only audit of order status transitions | Belongs to order; records from/to status and actor |
| **quotations** | Price quotes, optionally linked to an order | Belongs to branch + customer; has line items |
| **quotation_items** | Quotation line items (mirrors order_items shape) | Belongs to quotation + product |

### Design

| Entity | Purpose | Key relationships |
|---|---|---|
| **design_requests** | Design work request per order/item | Belongs to order; assigned to designer |
| **design_versions** | Append-only version history (never overwrite files) | Belongs to design request; unique `(design_request_id, version_number)` |
| **revision_comments** | Threaded feedback on a design version | Belongs to design version; optional parent for replies |

### Production

| Entity | Purpose | Key relationships |
|---|---|---|
| **production_jobs** | One job per order item through stage route | Belongs to order + item; tracks current stage and machine |
| **production_stage_events** | Append-only audit of stage transitions | Belongs to production job; records operator, machine, quantities |

### Fulfillment & Billing

| Entity | Purpose | Key relationships |
|---|---|---|
| **deliveries** | Branch return, customer delivery, or pickup | Belongs to order; from/to branches |
| **invoices** | Billing document for an order | Belongs to order + branch + customer; has lines and payments |
| **invoice_lines** | Invoice line items | Belongs to invoice; optional link to order item |
| **payments** | Payment records against invoices | Belongs to invoice + branch; supports refunds via self-reference |

### Shared

| Entity | Purpose | Key relationships |
|---|---|---|
| **attachments** | Polymorphic file storage | Morphs to any attachable model; UUID for public download |
| **activity_logs** | System-wide audit trail | Morphs to subject; optional causer (user) and branch |

## Relationship Diagram

```mermaid
erDiagram
    branches ||--o{ users : employs
    branches ||--o{ customers : serves
    branches ||--o{ orders : receives
    branches ||--o{ machines : operates
    branches ||--o{ settings : configures

    users ||--o{ orders : creates
    customers ||--o{ orders : places
    customers ||--o{ quotations : receives

    orders ||--|{ order_items : contains
    orders ||--o{ order_status_histories : audits
    orders ||--o{ quotations : quoted_via
    orders ||--o{ design_requests : requires
    orders ||--o{ production_jobs : produces
    orders ||--o{ deliveries : fulfills
    orders ||--o{ invoices : bills

    order_items ||--|| production_jobs : generates
    products ||--o{ order_items : defines

    design_requests ||--|{ design_versions : versions
    design_versions ||--o{ revision_comments : feedback

    production_jobs ||--o{ production_stage_events : tracks
    machines ||--o{ production_jobs : assigned

    invoices ||--|{ invoice_lines : contains
    invoices ||--o{ payments : receives

    orders }o--|| branches : at
    users }o--o| branches : assigned_to
```

## Workflow Aggregates

1. **Order** — status machine from `draft` through `completed` (plus `cancelled`); every transition logged in `order_status_histories`.
2. **DesignRequest / DesignVersion** — append-only versioning; approval supersedes prior approved versions.
3. **ProductionJob** — per-item stage route (`stage_route` JSON); advances through `production_stage_events`.
4. **Delivery / Invoice / Payment** — fulfillment and billing closure.

## Indexes & Integrity

- **Unique numbers:** `orders.number`, `quotations.number`, `invoices.number`, `production_jobs.number`
- **Composite indexes:** `(branch_id, status)` on orders, quotations, design_requests, production_jobs, invoices, payments, deliveries
- **Soft deletes:** branches, users, customers, orders, quotations, invoices, attachments
- **Money fields:** `decimal(12, 2)` throughout
- **JSON fields:** `specs`, `stage_route`, `default_stage_route`, `meta`, `properties`, `annotation`, `value`

## Enum Reference

Status and type columns map to backed string enums in `app/Enums/`:

- `OrderStatus`, `OrderPriority`, `QuotationStatus`
- `DesignRequestStatus`, `DesignVersionStatus`
- `ProductionStage`, `ProductionJobStatus`
- `DeliveryStatus`, `DeliveryType`
- `InvoiceStatus`, `PaymentMethod`, `PaymentStatus`
- `MachineStatus`, `MachineType`, `BranchType`, `RoleName`, `AttachmentVisibility`

## Migration Order

1. `branches` (users table already exists from Laravel default)
2. Alter `users` → add `branch_id`
3. Domain tables: settings → customers → products → machines → orders → … → activity_logs
4. Alter `branches` → add `manager_user_id` FK (deferred to avoid circular dependency)

Spatie permission tables and Sanctum tokens are managed by separate framework migrations.
