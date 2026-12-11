import { apiClient } from "@/lib/api/client";
import { unwrapPaginated, unwrapResource } from "@/lib/api/paginate";
import type { ListQueryParams, PaginatedResponse } from "@/types/api.types";
import type { DesignRequest, DesignVersion, RevisionComment } from "@/types/models";

export async function fetchDesignRequests(params?: ListQueryParams) {
  const { data } = await apiClient.get<PaginatedResponse<DesignRequest>>("/design-requests", { params });
  return unwrapPaginated(data);
}

export async function fetchDesignRequest(id: number | string) {
  const { data } = await apiClient.get<{ data: DesignRequest } | DesignRequest>(`/design-requests/${id}`);
  return unwrapResource(data);
}

export async function assignDesignRequest(id: number, designer_id: number) {
  await apiClient.post(`/design-requests/${id}/assign`, { assigned_designer_id: designer_id });
}

export async function startDesignRequest(id: number) {
  await apiClient.post(`/design-requests/${id}/start`);
}

export async function fetchDesignVersions(designRequestId: number) {
  const { data } = await apiClient.get<{ data: DesignVersion[] } | DesignVersion[]>(`/design-requests/${designRequestId}/versions`);
  return Array.isArray(data) ? data : data.data ?? [];
}

export async function uploadDesignVersion(
  designRequestId: number,
  file: File,
  options?: { change_note?: string; submit?: boolean }
) {
  const form = new FormData();
  form.append("file", file);
  if (options?.change_note) form.append("change_note", options.change_note);
  // Laravel boolean rules accept "1"/"0", not the string "true"
  form.append("submit", (options?.submit ?? true) ? "1" : "0");
  // Do not set Content-Type manually — the browser must add the multipart boundary.
  const { data } = await apiClient.post<{ data: DesignVersion } | DesignVersion>(
    `/design-requests/${designRequestId}/versions`,
    form
  );
  return unwrapResource(data);
}

export async function submitDesignVersion(id: number) {
  await apiClient.post(`/design-versions/${id}/submit`);
}

export async function approveDesignVersion(id: number) {
  await apiClient.post(`/design-versions/${id}/approve`);
}

export async function requestDesignRevision(id: number, note: string) {
  await apiClient.post(`/design-versions/${id}/request-revision`, { comment: note });
}

export async function fetchRevisionComments(versionId: number) {
  const { data } = await apiClient.get<{ data: RevisionComment[] } | RevisionComment[]>(`/design-versions/${versionId}/comments`);
  return Array.isArray(data) ? data : data.data ?? [];
}

export { openDesignVersion } from "@/features/orders/attachments-api";
