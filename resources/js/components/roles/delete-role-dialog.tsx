import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import RoleController from '@/actions/App/Http/Controllers/RoleController';
import DeleteConfirmationDialog from '@/components/delete-confirmation-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { Role } from './types';

interface DeleteRoleDialogProps {
    role: Role;
    children: ReactNode;
}

export default function DeleteRoleDialog({
    role,
    children,
}: DeleteRoleDialogProps) {
    return (
        <DeleteConfirmationDialog
            trigger={children}
            title="Delete role"
            description={`This will permanently remove "${role.name}" and cannot be undone.`}
            requiredText={role.name}
        >
            {(disabled, onClose) => (
                <Form
                    {...RoleController.destroy.form({ id: role.id })}
                    options={{
                        preserveScroll: true,
                    }}
                    onSuccess={onClose}
                    resetOnSuccess
                    className="contents"
                >
                    {({ processing }) => (
                        <>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={onClose}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing || disabled}
                            >
                                {processing ? (
                                    <>
                                        <Spinner className="mr-2" />
                                        Deleting...
                                    </>
                                ) : (
                                    'Delete role'
                                )}
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </DeleteConfirmationDialog>
    );
}
