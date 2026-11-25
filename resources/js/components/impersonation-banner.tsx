import { Form, usePage } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import UserImpersonationController from '@/actions/App/Http/Controllers/UserImpersonationController';
import { Button } from '@/components/ui/button';
import type { Auth } from '@/types/auth';

interface PageProps extends Record<string, unknown> {
    auth: Auth;
    impersonation: { impersonator_name: string } | null;
}

export default function ImpersonationBanner() {
    const { auth, impersonation } = usePage<PageProps>().props;

    if (!impersonation || !auth.user) {
        return null;
    }

    return (
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-amber-300 bg-amber-100 px-4 py-3 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-100">
            <p>
                You are impersonating <strong>{auth.user.name}</strong> as{' '}
                <strong>{impersonation.impersonator_name}</strong>.
            </p>
            <Form
                action={UserImpersonationController.destroy().url}
                method="post"
            >
                {({ processing }) => (
                    <Button
                        type="submit"
                        size="sm"
                        variant="outline"
                        disabled={processing}
                    >
                        <LogOut className="mr-2 size-4" />
                        Exit impersonation
                    </Button>
                )}
            </Form>
        </div>
    );
}
