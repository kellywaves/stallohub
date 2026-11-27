import { Link } from '@inertiajs/react';
import { Lock, Mail } from 'lucide-react';
import AppLogoIcon from '@/components/app-logo-icon';
import { help, login, privacy, refunds, register, terms } from '@/routes';
import { show as trackOrder } from '@/routes/order-tracking';
import { index as shopsIndex } from '@/routes/shops';
import { usePaymentProvider, useSupportEmail } from '@/lib/support';
import { cn } from '@/lib/utils';

const year = new Date().getFullYear();

/**
 * The footer on every public page: where to get help, the policies, and how payments are handled.
 */
export default function SiteFooter({
    className,
}: {
    /** e.g. bottom padding so a fixed bar (like the store's cart bar) doesn't cover the footer. */
    className?: string;
}) {
    const paymentProvider = usePaymentProvider();
    const supportEmail = useSupportEmail();

    return (
        <footer className={cn('border-t bg-background', className)}>
            <div className="mx-auto grid max-w-6xl gap-8 px-4 py-10 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div className="grid content-start gap-3">
                    <Link href="/" aria-label="StalloHub home">
                        <AppLogoIcon className="h-14 w-auto" />
                    </Link>
                    <p className="text-muted-foreground">
                        Online shops for small businesses in Ghana. Every shop
                        is reviewed by our team before it goes live.
                    </p>
                </div>

                <FooterColumn title="Shop">
                    <FooterLink href={shopsIndex()}>Browse shops</FooterLink>
                    <FooterLink href={trackOrder()}>Track an order</FooterLink>
                    <FooterLink href={refunds()}>
                        Refunds &amp; disputes
                    </FooterLink>
                </FooterColumn>

                <FooterColumn title="Sell">
                    <FooterLink href={register()}>Start selling</FooterLink>
                    <FooterLink href={login()}>Log in</FooterLink>
                    <FooterLink href={terms()}>Terms of service</FooterLink>
                </FooterColumn>

                <FooterColumn title="Help">
                    <FooterLink href={help()}>Help &amp; contact</FooterLink>
                    <a
                        href={`mailto:${supportEmail}`}
                        className="inline-flex items-center gap-1.5 text-muted-foreground hover:text-foreground"
                    >
                        <Mail className="size-3.5" />
                        {supportEmail}
                    </a>
                    <FooterLink href={privacy()}>Privacy policy</FooterLink>
                </FooterColumn>
            </div>

            <div className="border-t">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-4 text-xs text-muted-foreground">
                    <p>&copy; {year} StalloHub. All rights reserved.</p>
                    <p className="inline-flex items-center gap-1.5">
                        <Lock className="size-3" />
                        Online payments are processed securely by{' '}
                        {paymentProvider ?? 'our payment provider'}.
                    </p>
                </div>
            </div>
        </footer>
    );
}

function FooterColumn({
    title,
    children,
}: {
    title: string;
    children: React.ReactNode;
}) {
    return (
        <div className="grid content-start gap-2">
            <p className="font-medium">{title}</p>
            {children}
        </div>
    );
}

function FooterLink({
    href,
    children,
}: {
    href: Parameters<typeof Link>[0]['href'];
    children: React.ReactNode;
}) {
    return (
        <Link
            href={href}
            className="text-muted-foreground hover:text-foreground"
        >
            {children}
        </Link>
    );
}
