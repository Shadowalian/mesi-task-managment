import { Badge } from "@/components/ui/badge";
import type { StatusBadgeTone } from "@/types/enums";

export function StatusBadge({ label, tone = "default" }: { label: string; tone?: StatusBadgeTone }) {
  return <Badge variant={tone}>{label}</Badge>;
}
