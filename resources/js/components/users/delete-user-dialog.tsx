import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import UserController from '@/actions/App/Http/Controllers/UserController';
import DeleteConfirmationDialog from '@/components/delete-confirmation-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import type { User } from './types';

interface DeleteUserDialogProps {
    user: User;
    children: ReactNode;
}

export default function DeleteUserDialog({
    user,
    children,
}: DeleteUserDialogProps) {
    return (
        <DeleteConfirmationDialog
            trigger={children}
            title="Delete user"
            description={`This will permanently remove "${user.name}" and cannot be undone.`}
            requiredText={user.name}
        >
            {(disabled, onClose) => (
                <Form
                    {...UserController.destroy.form({ id: user.id })}
                    options={{ preserveScroll: true }}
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
                                    'Delete user'
                                )}
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </DeleteConfirmationDialog>
    );
}
