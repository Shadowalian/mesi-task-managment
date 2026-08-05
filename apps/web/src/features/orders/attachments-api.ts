import { apiClient } from "@/lib/api/client";
import { unwrapResource } from "@/lib/api/paginate";
import type { Attachment } from "@/types/models";

export async function uploadOrderAttachment(orderId: number, file: File) {
  const form = new FormData();
  form.append("attachable_type", "order");
  form.append("attachable_id", String(orderId));
  form.append("file", file);
  form.append("visibility", "internal");
  const { data } = await apiClient.post<{ data: Attachment } | Attachment>("/attachments", form, {
    headers: { "Content-Type": "multipart/form-data" },
  });
  return unwrapResource(data);
}

export function attachmentDownloadPath(attachment: Pick<Attachment, "id" | "uuid" | "download_url">) {
  if (attachment.download_url) return attachment.download_url;
  return `/api/v1/attachments/${attachment.id}/download`;
}
