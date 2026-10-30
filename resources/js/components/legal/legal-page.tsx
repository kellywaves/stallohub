import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import PublicHeader from '@/components/public-header';
import SiteFooter from '@/components/site-footer';

/**
 * Layout for the help and policy pages: a light header, a readable column of text, the site footer.
 */
export function LegalPage({
    title,
    intro,
    updated,
    children,
}: {
    title: string;
    intro?: ReactNode;
    /** e.g. "30 October 2026". Policies show when they last changed. */
    updated?: string;
    children: ReactNode;
}) {
    return (
        <>
            <Head title={title} />
            <div className="flex min-h-svh flex-col bg-background text-foreground">
                <PublicHeader />

                <main className="mx-auto w-full max-w-3xl flex-1 px-4 pt-6 pb-16">
                    <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                        {title}
                    </h1>
                    {updated && (
                        <p className="mt-2 text-sm text-muted-foreground">
                            Last updated {updated}
                        </p>
                    )}
                    {intro && (
                        <div className="mt-4 text-lg text-muted-foreground">
                            {intro}
                        </div>
                    )}
                    <div className="mt-10 grid gap-10">{children}</div>
                </main>

                <SiteFooter />
            </div>
        </>
    );
}

/** A numbered or titled section of a policy, with comfortable reading spacing. */
export function LegalSection({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="grid gap-3 text-[15px] leading-7 text-foreground/90 [&_a]:font-medium [&_a]:text-primary [&_a]:underline-offset-4 hover:[&_a]:underline [&_li]:ml-5 [&_li]:list-disc [&_ul]:grid [&_ul]:gap-1.5">
            <h2 className="text-xl font-semibold text-foreground">{title}</h2>
            {children}
        </section>
    );
}
