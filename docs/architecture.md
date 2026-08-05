# Architecture — PrintHouse Management System

## Overview

Multi-branch commercial printing workflow platform.

- **API:** Laravel 12 (`apps/api`) — REST `/api/v1`, Sanctum SPA auth, Spatie RBAC, Reverb broadcasting
- **SPA:** React 19 + Vite + TypeScript (`apps/web`) — TanStack Query, shadcn/ui, Tailwind
- **Runtime:** Docker Compose (PHP 8.4-FPM, Nginx, MySQL 8, Redis, Reverb, queue worker, Mailpit)

## Layering

```
HTTP Request
  → Middleware (Sanctum, active user, branch context)
  → Form Request (validation + authorize → Policy)
  → Controller (thin)
  → Action (single transactional use-case)
  → Service / StateMachine
  → Eloquent Model
  → Events → Listeners / Notifications / Jobs
```

Controllers never write `status` / `current_stage` fields. Only Actions + StateMachines do.

## Branch model

- One Head Office (`type=head_office`): managers, designers, workshop
- Unlimited branches (`type=branch`): receptionists
- Receptionists scoped to `users.branch_id`
- Managers / Super Admins: `branches.view_all`

## Workflow aggregates

1. **Order** — top-level status machine + audit history
2. **DesignRequest / DesignVersion** — append-only versioning
3. **ProductionJob** — stage route + stage events
4. **Delivery / Invoice / Payment** — fulfillment and billing

## Frontend structure

Feature modules under `src/features/*` each own `api`, `hooks`, `pages`, `schemas`, `query-keys`.
Shared UI under `src/components/{ui,layout,data-table,kanban,uploads,timeline,feedback}`.

## Extension points (out of v1)

Inventory, full accounting, customer self-service portal — attach via new modules without changing core order aggregate.
