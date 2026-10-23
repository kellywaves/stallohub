import { router } from "@inertiajs/react";
import { Calendar } from "lucide-react";
import type { RangeOption } from "@/types/dashboard";

interface RangeSwitcherProps {
    current: string;
    options: RangeOption[];
    view?: string;
}

export function RangeSwitcher({ current, options, view }: RangeSwitcherProps) {
    const handleSelect = (range: string) => {
        const params: Record<string, string> = { range };
        if (view) {
            params.view = view;
        }

        router.get("/dashboard", params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <div className="flex items-center gap-1 rounded-lg border border-sidebar-border/70 bg-card p-1 shadow-xs dark:border-sidebar-border">
            <div className="hidden items-center gap-1.5 px-2 text-xs font-medium text-muted-foreground sm:flex">
                <Calendar className="size-3.5" />
                <span>Range:</span>
            </div>
            <div className="flex items-center gap-0.5">
                {options.map((opt) => {
                    const isActive = opt.value === current;
                    return (
                        <button
                            key={opt.value}
                            type="button"
                            onClick={() => handleSelect(opt.value)}
                            className={`rounded-md px-2.5 py-1 text-xs font-medium transition-all ${
                                isActive
                                    ? "bg-primary text-primary-foreground shadow-xs"
                                    : "text-muted-foreground hover:bg-muted hover:text-foreground"
                            }`}
                        >
                            {opt.label}
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
