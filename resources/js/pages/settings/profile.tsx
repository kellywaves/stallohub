import { Form, Head, usePage } from '@inertiajs/react';
import PhoneChangeController from '@/actions/App/Http/Controllers/Settings/PhoneChangeController';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import OneTimeCodeInput from '@/components/one-time-code-input';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { settingsMobileBack } from '@/layouts/settings/layout';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

type PageProps = {
    auth: Auth;
    pendingPhone: string | null;
    hasPassword: boolean;
};

export default function Profile() {
    const { auth, pendingPhone, hasPassword } = usePage<PageProps>().props;

    return (
        <>
            <Head title="Profile settings" />

            <h1 className="sr-only">Profile settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profile"
                    description="Update your name and email address"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Full name"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    Email address (optional)
                                </Label>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email ?? ''}
                                    name="email"
                                    autoComplete="email"
                                    placeholder="Email address"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                    className="w-full sm:w-auto"
                                >
                                    Save
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Phone number"
                    description={`You sign in with ${auth.user.phone}. To change it, we'll text a code to the new number.`}
                />

                <Form
                    {...PhoneChangeController.store.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    resetOnSuccess={['password']}
                    resetOnError={['password']}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="phone">New phone number</Label>

                                <Input
                                    id="phone"
                                    type="tel"
                                    className="mt-1 block w-full"
                                    defaultValue={pendingPhone ?? ''}
                                    name="phone"
                                    required
                                    autoComplete="tel"
                                    placeholder="024 123 4567"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.phone}
                                />
                            </div>

                            {hasPassword && (
                                <div className="grid gap-2">
                                    <Label htmlFor="phone_change_password">
                                        Current password
                                    </Label>

                                    <PasswordInput
                                        id="phone_change_password"
                                        className="mt-1 block w-full"
                                        name="password"
                                        required
                                        autoComplete="current-password"
                                        placeholder="Current password"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.password}
                                    />
                                </div>
                            )}

                            <Button
                                variant="outline"
                                disabled={processing}
                                className="w-full sm:w-auto"
                            >
                                {pendingPhone ? 'Send a new code' : 'Send code'}
                            </Button>
                        </>
                    )}
                </Form>

                {pendingPhone && (
                    <Form
                        {...PhoneChangeController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="code">
                                        Code sent to {pendingPhone}
                                    </Label>

                                    <OneTimeCodeInput
                                        name="code"
                                        disabled={processing}
                                        autoFocus={false}
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.code}
                                    />
                                </div>

                                <Button
                                    disabled={processing}
                                    className="w-full sm:w-auto"
                                >
                                    Confirm new number
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </div>

            <DeleteUser />
        </>
    );
}

Profile.layout = {
    mobileBack: settingsMobileBack,
    breadcrumbs: [
        {
            title: 'Profile settings',
            href: edit(),
        },
    ],
};
