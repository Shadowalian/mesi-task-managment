import { lazy, Suspense } from "react";
import { createBrowserRouter, Navigate } from "react-router-dom";
import { AuthLayout } from "@/layouts/AuthLayout";
import { AppLayout } from "@/layouts/AppLayout";
import { RequireAuth } from "@/routes/RequireAuth";
import { LoginPage } from "@/features/auth/pages/LoginPage";
import { DashboardSkeleton } from "@/components/feedback/DashboardSkeleton";
import { TableSkeleton } from "@/components/feedback/TableSkeleton";
import { PageContainer } from "@/components/layout/PageContainer";

const DashboardPage = lazy(() =>
  import("@/features/dashboard/pages/DashboardPage").then((m) => ({ default: m.DashboardPage }))
);
const OrdersListPage = lazy(() =>
  import("@/features/orders/pages/OrdersListPage").then((m) => ({ default: m.OrdersListPage }))
);
const OrderDetailPage = lazy(() =>
  import("@/features/orders/pages/OrderDetailPage").then((m) => ({ default: m.OrderDetailPage }))
);
const OrderCreatePage = lazy(() =>
  import("@/features/orders/pages/OrderCreatePage").then((m) => ({ default: m.OrderCreatePage }))
);
const DesignReviewPage = lazy(() =>
  import("@/features/designs/pages/DesignReviewPage").then((m) => ({ default: m.DesignReviewPage }))
);
const ProductionJobDetailPage = lazy(() =>
  import("@/features/production/pages/ProductionJobDetailPage").then((m) => ({ default: m.ProductionJobDetailPage }))
);
const BranchesListPage = lazy(() =>
  import("@/features/branches/pages/BranchesListPage").then((m) => ({ default: m.BranchesListPage }))
);
const JobTypesPage = lazy(() =>
  import("@/features/job-types/pages/JobTypesPage").then((m) => ({ default: m.JobTypesPage }))
);
const UsersListPage = lazy(() =>
  import("@/features/users/pages/UsersListPage").then((m) => ({ default: m.UsersListPage }))
);
const SettingsPage = lazy(() =>
  import("@/features/settings/pages/SettingsPage").then((m) => ({ default: m.SettingsPage }))
);
const NotificationsPage = lazy(() =>
  import("@/features/notifications/pages/NotificationsPage").then((m) => ({ default: m.NotificationsPage }))
);

function PageFallback() {
  return (
    <PageContainer>
      <TableSkeleton />
    </PageContainer>
  );
}

function DashboardFallback() {
  return (
    <PageContainer>
      <DashboardSkeleton />
    </PageContainer>
  );
}

export const router = createBrowserRouter([
  {
    path: "/login",
    element: <AuthLayout />,
    children: [{ index: true, element: <LoginPage /> }],
  },
  {
    path: "/",
    element: <RequireAuth />,
    children: [
      {
        element: <AppLayout />,
        children: [
          { index: true, element: <Navigate to="/dashboard" replace /> },
          {
            path: "dashboard",
            element: (
              <Suspense fallback={<DashboardFallback />}>
                <DashboardPage />
              </Suspense>
            ),
          },
          {
            path: "orders",
            element: (
              <Suspense fallback={<PageFallback />}>
                <OrdersListPage />
              </Suspense>
            ),
          },
          {
            path: "orders/new",
            element: (
              <Suspense fallback={<PageFallback />}>
                <OrderCreatePage />
              </Suspense>
            ),
          },
          {
            path: "orders/kanban",
            element: <Navigate to="/orders?tab=board" replace />,
          },
          {
            path: "orders/:id",
            element: (
              <Suspense fallback={<PageFallback />}>
                <OrderDetailPage />
              </Suspense>
            ),
          },
          {
            path: "designs",
            element: <Navigate to="/orders?tab=board" replace />,
          },
          {
            path: "designs/:id",
            element: (
              <Suspense fallback={<PageFallback />}>
                <DesignReviewPage />
              </Suspense>
            ),
          },
          {
            path: "production",
            element: <Navigate to="/orders?tab=workshop" replace />,
          },
          {
            path: "production/:id",
            element: (
              <Suspense fallback={<PageFallback />}>
                <ProductionJobDetailPage />
              </Suspense>
            ),
          },
          {
            path: "quotations",
            element: <Navigate to="/orders" replace />,
          },
          {
            path: "invoices",
            element: <Navigate to="/orders" replace />,
          },
          {
            path: "reports",
            element: <Navigate to="/dashboard" replace />,
          },
          {
            path: "branches",
            element: (
              <Suspense fallback={<PageFallback />}>
                <BranchesListPage />
              </Suspense>
            ),
          },
          {
            path: "job-types",
            element: (
              <Suspense fallback={<PageFallback />}>
                <JobTypesPage />
              </Suspense>
            ),
          },
          {
            path: "users",
            element: (
              <Suspense fallback={<PageFallback />}>
                <UsersListPage />
              </Suspense>
            ),
          },
          {
            path: "calendar",
            element: <Navigate to="/orders" replace />,
          },
          {
            path: "notifications",
            element: (
              <Suspense fallback={<PageFallback />}>
                <NotificationsPage />
              </Suspense>
            ),
          },
          {
            path: "settings",
            element: (
              <Suspense fallback={<PageFallback />}>
                <SettingsPage />
              </Suspense>
            ),
          },
        ],
      },
    ],
  },
  { path: "*", element: <Navigate to="/dashboard" replace /> },
]);
