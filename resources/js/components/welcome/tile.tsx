import type { ReactNode } from "react";
import {
    Card,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";

interface TileProps {
    icon: ReactNode;
    title: string;
    children: ReactNode;
}

export function Tile({ icon, title, children }: TileProps) {
    return (
        <li>
            <Card size="sm" className="h-full">
                <CardHeader>
                    <span className="mb-2 flex size-10 items-center justify-center bg-primary/10 text-primary">
                        {icon}
                    </span>
                    <CardTitle className="text-sm">{title}</CardTitle>
                    <CardDescription>{children}</CardDescription>
                </CardHeader>
            </Card>
        </li>
    );
}
