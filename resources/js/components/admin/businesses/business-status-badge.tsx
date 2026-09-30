import { Badge } from "@/components/ui/badge";
import type { BusinessStatus } from "./types";

const labels: Record<BusinessStatus, string> = {
    pending: "Pending",
    active: "Active",
    suspended: "Suspended",
    inactive: "Inactive",
};

export default function BusinessStatusBadge({
    status,
}: {
    status: BusinessStatus;
}) {
    if (status === "active") {
        return <Badge variant="secondary">{labels[status]}</Badge>;
    }

    if (status === "suspended") {
        return <Badge variant="destructive">{labels[status]}</Badge>;
    }

    return <Badge variant="outline">{labels[status]}</Badge>;
}
