import { Card, CardContent, CardHeader } from "@/components/ui/card";
import { Skeleton } from "@/components/ui/skeleton";

interface WidgetSkeletonProps {
    title?: string;
    description?: string;
    lines?: number;
    height?: string;
}

export function WidgetSkeleton({
    title,
    description,
    lines = 3,
    height = "h-48",
}: WidgetSkeletonProps) {
    return (
        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="space-y-1.5 pb-2">
                {title ? (
                    <div className="flex items-center justify-between">
                        <span className="text-sm font-semibold text-foreground">
                            {title}
                        </span>
                        <Skeleton className="h-4 w-12" />
                    </div>
                ) : (
                    <Skeleton className="h-5 w-32" />
                )}
                {description && (
                    <span className="text-xs text-muted-foreground">
                        {description}
                    </span>
                )}
            </CardHeader>
            <CardContent className="space-y-3 pt-2">
                <Skeleton className={`w-full rounded-lg ${height}`} />
                {Array.from({ length: lines }).map((_, i) => (
                    <div key={i} className="flex items-center justify-between gap-4">
                        <Skeleton className="h-4 w-2/3" />
                        <Skeleton className="h-4 w-1/4" />
                    </div>
                ))}
            </CardContent>
        </Card>
    );
}
