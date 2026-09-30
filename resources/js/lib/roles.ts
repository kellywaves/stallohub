const labels: Record<string, string> = {
    "super-admin": "Super admin",
    "business-owner": "Owner",
    "business-admin": "Admin",
    staff: "Staff",
};

export function roleLabel(role: string): string {
    return labels[role] ?? role;
}
