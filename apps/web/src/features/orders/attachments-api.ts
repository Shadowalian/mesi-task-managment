import { apiClient } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import type { Attachment } from "@/types/models";

export async function uploadOrderAttachment(orderId: number, file: File) {
  const form = new FormData();
  form.append("attachable_type", "order");
  form.append("attachable_id", String(orderId));
  form.append("file", file);
  form.append("visibility", "internal");
  // Do not set Content-Type manually — the browser must add the multipart boundary.
  const { data } = await apiClient.post<{ data: Attachment } | Attachment>("/attachments", form);
  return unwrapResource(data);
}

export function attachmentDownloadPath(attachment: Pick<Attachment, "id" | "uuid" | "download_url">) {
  // Always use the relative API path so Bearer auth hits the Railway API, not APP_URL.
  return `/attachments/${attachment.id}/download`;
}

async function openProtectedFile(path: string, fileName?: string | null) {
  const { data, headers } = await apiClient.get<Blob>(path, { responseType: "blob" });
  const contentType = String(headers["content-type"] ?? data.type ?? "");
  if (contentType.includes("application/json")) {
    const text = await data.text();
    let message = "Could not open file";
    try {
      const parsed = JSON.parse(text) as { message?: string };
      if (parsed.message) message = parsed.message;
    } catch {
      // keep default
    }
    throw new Error(message);
  }
  const objectUrl = URL.createObjectURL(data);
  const anchor = document.createElement("a");
  anchor.href = objectUrl;
  anchor.target = "_blank";
  anchor.rel = "noreferrer";
  if (fileName) {
    anchor.download = fileName;
  }
  document.body.appendChild(anchor);
  anchor.click();
  anchor.remove();
  window.setTimeout(() => URL.revokeObjectURL(objectUrl), 60_000);
}

/** Open a protected attachment using the Bearer token (plain <a href> gets 401). */
export async function openAttachment(
  attachment: Pick<Attachment, "id" | "download_url" | "original_name" | "mime">
) {
  await openProtectedFile(`/attachments/${attachment.id}/download`, attachment.original_name);
}

/** Open a design version file with Bearer auth. */
export async function openDesignVersion(
  version: Pick<{ id: number; original_name?: string | null }, "id" | "original_name">
) {
  await openProtectedFile(`/design-versions/${version.id}/download`, version.original_name);
}
