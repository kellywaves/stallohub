import { Link } from "@inertiajs/react";
import AppLogoIcon from "@/components/app-logo-icon";
import { Button } from "@/components/ui/button";
import { dashboard, login } from "@/routes";
import { index as shopsIndex } from "@/routes/shops";

interface WelcomeHeaderProps {
    appName?: string;
    user?: unknown;
}

export function WelcomeHeader({ user }: WelcomeHeaderProps) {
    return (
        <header className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
            <Link
                href="/"
                className="flex items-center gap-2 font-semibold"
            >
                <AppLogoIcon className="h-20 w-auto" />
            </Link>
            <nav className="flex items-center gap-1 text-sm sm:gap-2">
                <Button variant="ghost" size="sm" asChild>
                    <Link href={shopsIndex()}>Browse shops</Link>
                </Button>
                {user ? (
                    <Button size="sm" asChild>
                        <Link href={dashboard()}>Dashboard</Link>
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={login()}>Log in</Link>
                    </Button>
                )}
            </nav>
        </header>
    );
}
