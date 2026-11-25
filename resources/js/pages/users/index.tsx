import { Head } from '@inertiajs/react';
import { Eye, LogIn, Pencil, Plus, Trash2 } from 'lucide-react';
import { Form } from '@inertiajs/react';
import UserImpersonationController from '@/actions/App/Http/Controllers/UserImpersonationController';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import CreateUserDialog from '@/components/users/create-user-dialog';
import DeleteUserDialog from '@/components/users/delete-user-dialog';
import EditUserDialog from '@/components/users/edit-user-dialog';
import ShowUserDialog from '@/components/users/show-user-dialog';
import UserStatusBadge from '@/components/users/user-status-badge';
import UserStatusMenu from '@/components/users/user-status-menu';
import type { StatusOption, User, UserRole } from '@/components/users/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan, useIsSuperAdmin } from '@/lib/can';
import { index as usersIndex } from '@/routes/users';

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
    users: PaginatedData<User>;
    availableRoles: UserRole[];
    statuses: StatusOption[];
    filters: Record<string, string>;
    roleOptions: string[];
}

export default function UsersIndex({
    users,
    availableRoles,
    statuses,
    filters,
    roleOptions,
}: Props) {
    const can = useCan();
    const isSuperAdmin = useIsSuperAdmin();
    const canImpersonateUsers = can('users:impersonate') || isSuperAdmin;
    const canManageUserStatuses = can('users:status') || isSuperAdmin;

    const columns = [
        {
            header: 'Name',
            render: (user: User) => (
                <div className="min-w-0">
                    <p className="truncate font-medium">{user.name}</p>
                    <p className="truncate text-xs text-muted-foreground">
                        {user.email ?? user.phone}
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Roles',
            render: (user: User) => {
                const businessRoles = user.business_roles ?? [];

                if (user.roles.length === 0 && businessRoles.length === 0) {
                    return (
                        <span className="text-xs text-muted-foreground">
                            No roles
                        </span>
                    );
                }

                return (
                    <div className="flex flex-wrap gap-1">
                        {user.roles.map((role) => (
                            <Badge key={role.id} variant="secondary">
                                {role.name}
                            </Badge>
                        ))}
                        {businessRoles.map((businessRole) => (
                            <Badge
                                key={`${businessRole.business}-${businessRole.role}`}
                                variant="outline"
                                title={`${businessRole.role} in ${businessRole.business}`}
                            >
                                {businessRole.role} · {businessRole.business}
                            </Badge>
                        ))}
                    </div>
                );
            },
            showOnMobile: true,
        },
        {
            header: 'Phone verified',
            render: (user: User) =>
                user.phone_verified_at ? (
                    <Badge variant="secondary" className="text-xs">
                        Verified
                    </Badge>
                ) : (
                    <Badge variant="outline" className="text-xs">
                        Unverified
                    </Badge>
                ),
            className: 'w-28',
        },
        {
            header: 'Status',
            render: (user: User) => (
                <UserStatusBadge status={user.status} statuses={statuses} />
            ),
            showOnMobile: true,
        },
        {
            header: 'Joined',
            render: (user: User) => (
                <span className="text-sm text-muted-foreground">
                    {new Date(user.created_at).toLocaleDateString()}
                </span>
            ),
            className: 'w-32',
        },
    ];

    return (
        <>
            <Head title="Users" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Users"
                        description="Manage user accounts and their roles."
                    />

                    {can('users:create') && (
                        <CreateUserDialog availableRoles={availableRoles}>
                            <Button>
                                <Plus className="mr-2 size-4" />
                                Create User
                            </Button>
                        </CreateUserDialog>
                    )}
                </div>

                <DataTableWithSearch
                    filters={[
                        {
                            key: 'status',
                            label: 'Status',
                            value: filters.status ?? null,
                            options: statuses,
                        },
                        {
                            key: 'role',
                            label: 'Role',
                            value: filters.role ?? null,
                            options: roleOptions.map((role) => ({
                                value: role,
                                label: role.replaceAll('-', ' '),
                            })),
                        },
                        {
                            key: 'verification',
                            label: 'Phone verification',
                            value: filters.verification ?? null,
                            options: [
                                { value: 'verified', label: 'Verified' },
                                { value: 'unverified', label: 'Unverified' },
                            ],
                        },
                    ]}
                    data={users}
                    columns={columns}
                    searchPlaceholder="Search users..."
                    searchUrl={usersIndex.url()}
                    itemLabel="users"
                    renderActions={
                        can('users:view') ||
                        can('users:update') ||
                        can('users:delete') ||
                        canImpersonateUsers ||
                        canManageUserStatuses
                            ? (user: User) => (
                                  <div className="flex items-center gap-1">
                                      {can('users:view') && (
                                          <ShowUserDialog
                                              user={user}
                                              statuses={statuses}
                                          >
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="View"
                                              >
                                                  <Eye className="size-4" />
                                              </Button>
                                          </ShowUserDialog>
                                      )}
                                      {can('users:update') && (
                                          <EditUserDialog
                                              user={user}
                                              availableRoles={availableRoles}
                                          >
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="Edit"
                                              >
                                                  <Pencil className="size-4" />
                                              </Button>
                                          </EditUserDialog>
                                      )}
                                      {can('users:delete') && (
                                          <DeleteUserDialog user={user}>
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="Delete"
                                              >
                                                  <Trash2 className="size-4 text-destructive" />
                                              </Button>
                                          </DeleteUserDialog>
                                      )}
                                      {canImpersonateUsers &&
                                          user.can_be_impersonated && (
                                              <Form
                                                  action={
                                                      UserImpersonationController.store(
                                                          {
                                                              user: user.id,
                                                          },
                                                      ).url
                                                  }
                                                  method="post"
                                                  className="contents"
                                              >
                                                  {({ processing }) => (
                                                      <Button
                                                          type="submit"
                                                          variant="ghost"
                                                          size="icon-xs"
                                                          title={`Impersonate ${user.name}`}
                                                          disabled={processing}
                                                      >
                                                          <LogIn className="size-4" />
                                                      </Button>
                                                  )}
                                              </Form>
                                          )}
                                      {canManageUserStatuses &&
                                          user.can.changeStatusTo.length >
                                              0 && (
                                              <UserStatusMenu user={user} />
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

UsersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Users',
            href: usersIndex(),
        },
    ],
};
