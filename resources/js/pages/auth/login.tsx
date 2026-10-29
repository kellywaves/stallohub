import { Form, Head } from "@inertiajs/react";
import InputError from "@/components/input-error";
import PasskeyVerify from "@/components/passkey-verify";
import PasswordInput from "@/components/password-input";
import TextLink from "@/components/text-link";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";
import { Tabs, TabsContent, TabsList, TabsTrigger } from "@/components/ui/tabs";
import { register } from "@/routes";
import { store } from "@/routes/login";
import { send } from "@/routes/login-code";
import { request } from "@/routes/password";

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    return (
        <>
            <Head title="Log in" />

            <PasskeyVerify />

            <Tabs defaultValue="password" className="gap-6">
                <TabsList className="w-full">
                    <TabsTrigger value="password">Password</TabsTrigger>
                    <TabsTrigger value="code">Text me a code</TabsTrigger>
                </TabsList>

                <TabsContent value="password">
                    <Form
                        {...store.form()}
                        resetOnSuccess={["password"]}
                        className="flex flex-col gap-6"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-6">
                                    <div className="grid gap-2">
                                        <Label htmlFor="phone">
                                            Phone number
                                        </Label>
                                        <Input
                                            id="phone"
                                            type="tel"
                                            name="phone"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            autoComplete="tel"
                                            placeholder="024 123 4567"
                                        />
                                        <InputError message={errors.phone} />
                                    </div>

                                    <div className="grid gap-2">
                                        <div className="flex items-center">
                                            <Label htmlFor="password">
                                                Password
                                            </Label>
                                            {canResetPassword && (
                                                <TextLink
                                                    href={request()}
                                                    className="ml-auto text-sm"
                                                    tabIndex={5}
                                                >
                                                    Forgot your password?
                                                </TextLink>
                                            )}
                                        </div>
                                        <PasswordInput
                                            id="password"
                                            name="password"
                                            required
                                            tabIndex={2}
                                            autoComplete="current-password"
                                            placeholder="Password"
                                        />
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="flex items-center space-x-3">
                                        <Checkbox
                                            id="remember"
                                            name="remember"
                                            tabIndex={3}
                                        />
                                        <Label htmlFor="remember">
                                            Remember me
                                        </Label>
                                    </div>

                                    <Button
                                        type="submit"
                                        className="mt-4 w-full"
                                        tabIndex={4}
                                        disabled={processing}
                                        data-test="login-button"
                                    >
                                        {processing && <Spinner />}
                                        Log in
                                    </Button>
                                </div>

                                <div className="text-center text-sm text-muted-foreground">
                                    Don't have an account?{" "}
                                    <TextLink href={register()} tabIndex={5}>
                                        Sign up
                                    </TextLink>
                                </div>
                            </>
                        )}
                    </Form>
                </TabsContent>
                <TabsContent value="code">
                    <Form {...send.form()} className="flex flex-col gap-6">
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="code-phone">
                                        Phone number
                                    </Label>
                                    <Input
                                        id="code-phone"
                                        type="tel"
                                        name="phone"
                                        required
                                        autoComplete="tel"
                                        placeholder="024 123 4567"
                                    />
                                    <InputError message={errors.phone} />
                                </div>

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={processing}
                                    data-test="send-login-code-button"
                                >
                                    {processing && <Spinner />}
                                    Text me a code
                                </Button>
                            </>
                        )}
                    </Form>
                </TabsContent>
            </Tabs>

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: "Log in to your account",
    description: "Enter your phone number and password to log in",
};
