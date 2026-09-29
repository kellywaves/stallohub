import { Head } from '@inertiajs/react';
import { Eye, Pencil, Plus, Trash2 } from 'lucide-react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import CreateRoleDialog from '@/components/roles/create-role-dialog';
import DeleteRoleDialog from '@/components/roles/delete-role-dialog';
import EditRoleDialog from '@/components/roles/edit-role-dialog';
import ShowRoleDialog from '@/components/roles/show-role-dialog';
import type { Permission, Role } from '@/components/roles/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { index as rolesIndex } from '@/routes/roles';

interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

interface Props {
    roles: PaginatedData<Role>;
    availablePermissions: Permission[];
    selectedRole?: Role;
    filters: Record<string, string>;
}

export default function RolesIndex({ roles, availablePermissions }: Props) {
    const can = useCan();

    const columns = [
        {
            header: 'Name',
            accessor: 'name' as const,
            isPrimary: true,
            showOnMobile: true,
            className: 'font-medium',
        },
        {
            header: 'Permissions',
            render: (role: Role) => {
                const perms = role.permissions;

                if (perms.length === 0) {
                    return (
                        <span className="text-xs text-muted-foreground">
                            No permissions
                        </span>
                    );
                }

                const maxVisible = 5;
                const visible = perms.slice(0, maxVisible);
                const restCount = perms.length - maxVisible;
                const restLabels =
                    restCount > 0
                        ? perms
                              .slice(maxVisible)
                              .map((p) => p.name)
                              .join(', ')
                        : undefined;

                return (
                    <div className="flex flex-wrap gap-1">
                        {visible.map((perm) => (
                            <Badge key={perm.id} variant="secondary">
                                {perm.name}
                            </Badge>
                        ))}
                        {restCount > 0 && (
                            <Badge variant="outline" title={restLabels}>
                                +{restCount}
                            </Badge>
                        )}
                    </div>
                );
            },
            showOnMobile: true,
        },
        {
            header: 'Created',
            render: (role: Role) => (
                <span className="text-sm text-muted-foreground">
                    {new Date(role.created_at).toLocaleDateString()}
                </span>
            ),
            className: 'w-32',
        },
    ];

    return (
        <>
            <Head title="Roles" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Roles"
                        description="Manage roles and their permissions."
                    />

                    {can('roles:create') && (
                        <CreateRoleDialog
                            availablePermissions={availablePermissions}
                        >
                            <Button>
                                <Plus className="mr-2 size-4" />
                                Create Role
                            </Button>
                        </CreateRoleDialog>
                    )}
                </div>

                <DataTableWithSearch
                    data={roles}
                    columns={columns}
                    searchPlaceholder="Search roles..."
                    searchUrl={rolesIndex.url()}
                    itemLabel="roles"
                    renderActions={
                        can('roles:view') ||
                        can('roles:update') ||
                        can('roles:delete')
                            ? (role: Role) => (
                                  <div className="flex items-center gap-1">
                                      {can('roles:view') && (
                                          <ShowRoleDialog role={role}>
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="View"
                                              >
                                                  <Eye className="size-4" />
                                              </Button>
                                          </ShowRoleDialog>
                                      )}
                                      {can('roles:update') && (
                                          <EditRoleDialog
                                              role={role}
                                              availablePermissions={
                                                  availablePermissions
                                              }
                                          >
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="Edit"
                                              >
                                                  <Pencil className="size-4" />
                                              </Button>
                                          </EditRoleDialog>
                                      )}
                                      {can('roles:delete') && (
                                          <DeleteRoleDialog role={role}>
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="Delete"
                                              >
                                                  <Trash2 className="size-4 text-destructive" />
                                              </Button>
                                          </DeleteRoleDialog>
                                      )}
                                  </div>
                              )
                            : undefined
                    }
                />
            </div>
        </>
    );
}

RolesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Roles',
            href: rolesIndex(),
        },
    ],
};
