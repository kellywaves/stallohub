import { Link } from "@inertiajs/react";
import { index as shopsIndex } from "@/routes/shops";

interface WelcomeFooterProps {
    appName: string;
    currentYear: number;
}

export function WelcomeFooter({ appName, currentYear }: WelcomeFooterProps) {
    return (
        <footer className="border-t">
            <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-6 text-sm text-muted-foreground">
                <p>
                    &copy; {currentYear} {appName}
                </p>
                <Link
                    href={shopsIndex()}
                    className="hover:text-foreground"
                >
                    Browse shops
                </Link>
            </div>
        </footer>
    );
}
