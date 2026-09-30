import { useCurrentBusiness } from "@/lib/can";

export function formatMoney(
    amount: string | number | null | undefined,
    currency: string | null = "GHS",
): string {
    if (amount === null || amount === undefined || amount === "") {
        return "—";
    }

    try {
        return new Intl.NumberFormat(undefined, {
            style: "currency",
            currency: currency ?? "GHS",
        }).format(Number(amount));
    } catch {
        return `${currency ?? ""} ${Number(amount).toFixed(2)}`.trim();
    }
}

/**
 * Formats amounts in the currency of the business the user is working in.
 */
export function useMoney(): (
    amount: string | number | null | undefined,
) => string {
    const business = useCurrentBusiness();

    return (amount) => formatMoney(amount, business?.currency ?? "GHS");
}
