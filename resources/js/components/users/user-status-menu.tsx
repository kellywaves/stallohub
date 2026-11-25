import { router } from '@inertiajs/react';
import {
    Ban,
    CircleCheck,
    CirclePause,
    Power,
    ShieldAlert,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import ActivateUserController from '@/actions/App/Http/Controllers/Users/ActivateUserController';
import BanUserController from '@/actions/App/Http/Controllers/Users/BanUserController';
import DeactivateUserController from '@/actions/App/Http/Controllers/Users/DeactivateUserController';
import SuspendUserController from '@/actions/App/Http/Controllers/Users/SuspendUserController';
import InputError from '@/components/input-error';
import {
    AlertDialog,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import type { User, UserStatusValue } from './types';

interface StatusAction {
    status: UserStatusValue;
    label: string;
    icon: LucideIcon;
    url: (user: User) => string;
    confirm?: string;
    requiresReason?: boolean;
    destructive?: boolean;
}

const actions: StatusAction[] = [
    {
        status: 'active',
        label: 'Activate',
        icon: CircleCheck,
        url: (user) => ActivateUserController.url({ user: user.id }),
    },
    {
        status: 'suspended',
        label: 'Suspend',
        icon: CirclePause,
        url: (user) => SuspendUserController.url({ user: user.id }),
        requiresReason: true,
        confirm:
            'They will be signed out and blocked until someone activates the account again. Use this for a temporary hold, such as an investigation.',
    },
    {
        status: 'deactivated',
        label: 'Deactivate',
        icon: Power,
        url: (user) => DeactivateUserController.url({ user: user.id }),
        confirm:
            'They will be signed out and blocked. Use this for an account that is no longer needed.',
    },
    {
        status: 'banned',
        label: 'Ban',
        icon: Ban,
        url: (user) => BanUserController.url({ user: user.id }),
        requiresReason: true,
        confirm:
            'They will be signed out and blocked because of a policy violation.',
        destructive: true,
    },
];

interface UserStatusMenuProps {
    user: User;
}

export default function UserStatusMenu({ user }: UserStatusMenuProps) {
    const [pending, setPending] = useState<StatusAction | null>(null);
    const [reason, setReason] = useState('');
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);

    const open = (action: StatusAction) => {
        setReason('');
        setError(undefined);
        setPending(action);
    };

    const close = () => setPending(null);

    const run = (action: StatusAction, withReason?: string) => {
        router.patch(
            action.url(user),
            withReason ? { reason: withReason } : {},
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onSuccess: close,
                onError: (errors) => setError(errors.reason ?? errors.status),
            },
        );
    };

    const reasonMissing = pending?.requiresReason && reason.trim() === '';

    return (
        <>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon-xs"
                        title="Change status"
                    >
                        <ShieldAlert className="size-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuLabel>Change status</DropdownMenuLabel>
                    <DropdownMenuSeparator />
                    {actions
                        .filter((action) =>
                            user.can.changeStatusTo.includes(action.status),
                        )
                        .map((action) => (
                            <DropdownMenuItem
                                key={action.status}
                                variant={
                                    action.destructive
                                        ? 'destructive'
                                        : 'default'
                                }
                                onSelect={() =>
                                    action.confirm ? open(action) : run(action)
                                }
                            >
                                <action.icon className="size-4" />
                                {action.label}
                            </DropdownMenuItem>
                        ))}
                </DropdownMenuContent>
            </DropdownMenu>

            <AlertDialog
                open={pending !== null}
                onOpenChange={(isOpen) => !isOpen && close()}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>
                            {pending?.label} {user.name}?
                        </AlertDialogTitle>
                        <AlertDialogDescription>
                            {pending?.confirm}
                        </AlertDialogDescription>
                    </AlertDialogHeader>

                    <div className="grid gap-2">
                        <Label htmlFor="status-reason">
                            {pending?.requiresReason
                                ? 'Why are you doing this?'
                                : 'Reason (optional)'}
                        </Label>
                        <Textarea
                            id="status-reason"
                            value={reason}
                            maxLength={1000}
                            rows={3}
                            placeholder="Add context for the status history"
                            onChange={(event) => setReason(event.target.value)}
                        />
                        <p className="text-xs text-muted-foreground">
                            This reason is saved to the admin status history.
                        </p>
                        <InputError message={error} />
                    </div>

                    <AlertDialogFooter>
                        <AlertDialogCancel disabled={processing}>
                            Cancel
                        </AlertDialogCancel>
                        <Button
                            variant={
                                pending?.destructive ? 'destructive' : 'default'
                            }
                            disabled={processing || reasonMissing}
                            onClick={() =>
                                pending && run(pending, reason.trim())
                            }
                        >
                            {processing && <Spinner className="mr-2" />}
                            {pending?.label}
                        </Button>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>
        </>
    );
}
