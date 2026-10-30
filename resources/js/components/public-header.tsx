import { Link } from '@inertiajs/react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { help } from '@/routes';
import { index as shopsIndex } from '@/routes/shops';

/**
 * The slim header on public pages that aren't a shop: logo home, browse shops, and help.
 */
export default function PublicHeader() {
    return (
        <header className="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-4">
            <Link href="/" aria-label="StalloHub home">
                <AppLogoIcon className="h-14 w-auto" />
            </Link>
            <nav className="flex items-center gap-1 text-sm">
                <Button variant="ghost" size="sm" asChild>
                    <Link href={shopsIndex()}>Browse shops</Link>
                </Button>
                <Button variant="outline" size="sm" asChild>
                    <Link href={help()}>Help</Link>
                </Button>
            </nav>
        </header>
    );
}
