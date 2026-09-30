import { Check } from "lucide-react";
import { cn } from "@/lib/utils";

export const FULFILLMENT_STEPS = [
    { value: "unfulfilled", label: "Unfulfilled" },
    { value: "preparing", label: "Preparing" },
    { value: "ready", label: "Ready" },
    { value: "assigned", label: "Assigned" },
    { value: "picked_up", label: "Picked up" },
    { value: "out_for_delivery", label: "Out for delivery" },
    { value: "delivered", label: "Delivered" },
] as const;

/**
 * Every step in order, so it is clear which comes next; fulfillment moves one step at a time.
 */
export default function FulfillmentProgress({ current }: { current: string }) {
    const currentIndex = FULFILLMENT_STEPS.findIndex(
        (step) => step.value === current,
    );

    return (
        <ol className="flex flex-wrap items-center gap-x-2 gap-y-3 text-xs">
            {FULFILLMENT_STEPS.map((step, index) => {
                const isDone = index < currentIndex;
                const isCurrent = index === currentIndex;

                return (
                    <li key={step.value} className="flex items-center gap-2">
                        <span
                            className={cn(
                                "flex items-center gap-1 rounded-full border px-2.5 py-1",
                                isCurrent &&
                                    "border-primary bg-primary text-primary-foreground",
                                isDone && "text-muted-foreground",
                                !isDone &&
                                    !isCurrent &&
                                    "border-dashed text-muted-foreground",
                            )}
                            aria-current={isCurrent ? "step" : undefined}
                        >
                            {isDone && <Check className="size-3" />}
                            {step.label}
                        </span>
                        {index < FULFILLMENT_STEPS.length - 1 && (
                            <span className="h-px w-3 bg-border" aria-hidden />
                        )}
                    </li>
                );
            })}
        </ol>
    );
}
