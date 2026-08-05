export function formatCurrency(
  amount: number | string | null | undefined,
  currency = "USD",
  locale = "en-US"
): string {
  const value = typeof amount === "string" ? parseFloat(amount) : amount ?? 0;

  if (Number.isNaN(value)) return "—";

  try {
    return new Intl.NumberFormat(locale, {
      style: "currency",
      currency,
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(value);
  } catch {
    return `${currency} ${value.toFixed(2)}`;
  }
}

export function formatNumber(value: number | string | null | undefined): string {
  const num = typeof value === "string" ? parseFloat(value) : value ?? 0;
  if (Number.isNaN(num)) return "—";
  return new Intl.NumberFormat("en-US").format(num);
}
