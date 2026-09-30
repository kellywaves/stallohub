import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    MessageCircle,
    ShieldCheck,
    ShoppingBag,
    Smartphone,
    Store,
    Truck,
} from 'lucide-react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { dashboard, login, register } from '@/routes';
import { show as onboardingShow } from '@/routes/onboarding';
import { index as shopsIndex } from '@/routes/shops';

const appName = import.meta.env.VITE_APP_NAME ?? 'StalloHub';
const currentYear = new Date().getFullYear();

const steps = [
    {
        icon: Store,
        title: 'Create your store',
        text: 'Sign up, add your business details, products and where you want to be paid. It takes about ten minutes.',
    },
    {
        icon: ShieldCheck,
        title: 'Get approved',
        text: 'Our team checks every business before it goes live, so customers can shop with confidence.',
    },
    {
        icon: MessageCircle,
        title: 'Share your link',
        text: 'Post your store link on WhatsApp, Instagram and Facebook. Customers order and pay in a few taps.',
    },
];

const features = [
    {
        icon: Smartphone,
        title: 'Mobile money & card',
        text: 'Customers pay with MoMo or card through Paystack, or pay on delivery.',
    },
    {
        icon: ShoppingBag,
        title: 'Orders in one place',
        text: 'Track every order from confirmation to delivery, with stock kept up to date.',
    },
    {
        icon: Truck,
        title: 'Delivery tracking',
        text: 'Customers follow their order from preparing to out for delivery.',
    },
];

export default function Welcome() {
    const { auth } = usePage<{ auth: { user: unknown } }>().props;
    const startSelling = auth.user ? onboardingShow() : register();

    return (
        <>
            <Head title="Sell online from WhatsApp & Instagram" />

            <div className="min-h-svh bg-background text-foreground">
                <header className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
                    <Link
                        href="/"
                        className="flex items-center gap-2 font-semibold"
                    >
                        <AppLogoIcon className="size-7 fill-current" />
                        {appName}
                    </Link>
                    <nav className="flex items-center gap-1 text-sm sm:gap-2">
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={shopsIndex()}>Browse shops</Link>
                        </Button>
                        {auth.user ? (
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

                <main>
                    <section className="mx-auto grid max-w-6xl gap-8 px-4 pt-10 pb-16 lg:grid-cols-2 lg:items-center lg:pt-20">
                        <div className="grid gap-6">
                            <p className="w-fit rounded-full border px-3 py-1 text-xs font-medium text-muted-foreground">
                                For small businesses in Ghana and beyond
                            </p>
                            <h1 className="text-4xl leading-tight font-bold tracking-tight sm:text-5xl">
                                Your shop online.
                                <br />
                                <span className="text-primary">
                                    Sell on WhatsApp, Instagram & Facebook.
                                </span>
                            </h1>
                            <p className="max-w-xl text-lg text-muted-foreground">
                                Get your own store link, take mobile money and
                                card payments, and manage every order from one
                                dashboard. No website needed.
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <Button size="lg" asChild>
                                    <Link href={startSelling}>
                                        Start selling
                                        <ArrowRight className="ml-2 size-4" />
                                    </Link>
                                </Button>
                                <Button size="lg" variant="outline" asChild>
                                    <Link href={shopsIndex()}>
                                        Browse shops
                                    </Link>
                                </Button>
                            </div>
                        </div>

                        <div className="rounded-2xl border bg-muted/40 p-4 shadow-sm">
                            <div className="grid gap-3 rounded-xl border bg-background p-4">
                                <div className="aspect-[3/1] rounded-lg bg-gradient-to-br from-violet-500 to-fuchsia-400" />
                                <div className="flex items-center gap-3">
                                    <div className="-mt-10 size-14 rounded-xl border-4 border-background bg-amber-400" />
                                    <div>
                                        <p className="font-semibold">
                                            Kofi Threads
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            stallohub.com/s/kofi-threads
                                        </p>
                                    </div>
                                </div>
                                <div className="grid grid-cols-3 gap-2">
                                    {['GHS 150', 'GHS 220', 'GHS 95'].map(
                                        (price) => (
                                            <div
                                                key={price}
                                                className="grid gap-1 rounded-lg border p-2"
                                            >
                                                <div className="aspect-square rounded bg-muted" />
                                                <p className="text-xs font-medium">
                                                    {price}
                                                </p>
                                            </div>
                                        ),
                                    )}
                                </div>
                                <div className="rounded-lg bg-primary px-3 py-2 text-center text-sm font-medium text-primary-foreground">
                                    View cart · 2 items
                                </div>
                            </div>
                        </div>
                    </section>

                    <section className="border-y bg-muted/40">
                        <div className="mx-auto grid max-w-6xl gap-8 px-4 py-14">
                            <h2 className="text-2xl font-semibold">
                                How it works
                            </h2>
                            <ol className="grid gap-6 md:grid-cols-3">
                                {steps.map((step, index) => (
                                    <Tile
                                        key={step.title}
                                        icon={<step.icon className="size-5" />}
                                        title={`${index + 1}. ${step.title}`}
                                    >
                                        {step.text}
                                    </Tile>
                                ))}
                            </ol>
                        </div>
                    </section>

                    <section className="mx-auto grid max-w-6xl gap-8 px-4 py-14">
                        <h2 className="text-2xl font-semibold">
                            Everything you need to sell
                        </h2>
                        <ul className="grid gap-6 md:grid-cols-3">
                            {features.map((feature) => (
                                <Tile
                                    key={feature.title}
                                    icon={<feature.icon className="size-5" />}
                                    title={feature.title}
                                >
                                    {feature.text}
                                </Tile>
                            ))}
                        </ul>
                        <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-primary p-6 text-primary-foreground">
                            <p className="text-lg font-semibold">
                                Ready to open your shop?
                            </p>
                            <Button size="lg" variant="secondary" asChild>
                                <Link href={startSelling}>
                                    Start selling
                                    <ArrowRight className="ml-2 size-4" />
                                </Link>
                            </Button>
                        </div>
                    </section>
                </main>

                <footer className="border-t">
                    <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-6 text-sm text-muted-foreground">
                        <p>
                            © {currentYear} {appName}
                        </p>
                        <Link
                            href={shopsIndex()}
                            className="hover:text-foreground"
                        >
                            Browse shops
                        </Link>
                    </div>
                </footer>
            </div>
        </>
    );
}

function Tile({
    icon,
    title,
    children,
}: {
    icon: ReactNode;
    title: string;
    children: ReactNode;
}) {
    return (
        <li className="grid gap-2 rounded-xl border bg-background p-5">
            <span className="flex size-10 items-center justify-center rounded-lg bg-primary/10 text-primary">
                {icon}
            </span>
            <p className="font-semibold">{title}</p>
            <p className="text-sm text-muted-foreground">{children}</p>
        </li>
    );
}
