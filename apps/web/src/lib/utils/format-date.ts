import { format, formatDistanceToNow, isValid, parse, parseISO, startOfDay } from "date-fns";

function toDate(value: string | number | Date | null | undefined): Date | null {
  if (!value) return null;
  const date = typeof value === "string" ? parseISO(value) : new Date(value);
  return isValid(date) ? date : null;
}

/** Display dates as dd/mm/yy by default. */
export function formatDate(value: string | number | Date | null | undefined, pattern = "dd/MM/yy"): string {
  const date = toDate(value);
  return date ? format(date, pattern) : "—";
}

export function formatDateTime(value: string | number | Date | null | undefined): string {
  const date = toDate(value);
  return date ? format(date, "dd/MM/yy · h:mm a") : "—";
}

export function formatRelative(value: string | number | Date | null | undefined): string {
  const date = toDate(value);
  return date ? formatDistanceToNow(date, { addSuffix: true }) : "—";
}

/** Local calendar yyyy-MM-dd for HTML date min/max. */
export function todayInputValue(now = new Date()): string {
  return format(now, "yyyy-MM-dd");
}

/**
 * Parse user due date from dd/mm/yy (also accepts dd/mm/yyyy or yyyy-MM-dd).
 * Returns API-ready yyyy-MM-dd, or null if empty/invalid.
 */
export function parseDueDateToIso(value: string): string | null {
  const raw = value.trim();
  if (!raw) return null;

  if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
    const d = parseISO(raw);
    return isValid(d) ? raw : null;
  }

  for (const pattern of ["dd/MM/yy", "dd/MM/yyyy"]) {
    const d = parse(raw, pattern, new Date());
    if (isValid(d)) return format(d, "yyyy-MM-dd");
  }

  return null;
}

export function isDueDateNotBeforeToday(isoDate: string, now = new Date()): boolean {
  const due = toDate(isoDate);
  if (!due) return false;
  return startOfDay(due).getTime() >= startOfDay(now).getTime();
}
