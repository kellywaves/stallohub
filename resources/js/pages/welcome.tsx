import { Head, usePage } from "@inertiajs/react";
import { FeaturesSection } from "@/components/welcome/features-section";
import { HeroSection } from "@/components/welcome/hero-section";
import { HowItWorksSection } from "@/components/welcome/how-it-works-section";
import { WelcomeFooter } from "@/components/welcome/welcome-footer";
import { WelcomeHeader } from "@/components/welcome/welcome-header";
import { register } from "@/routes";
import { show as onboardingShow } from "@/routes/onboarding";

const appName = import.meta.env.VITE_APP_NAME ?? "StalloHub";
const currentYear = new Date().getFullYear();

export default function Welcome() {
    const { auth } = usePage<{ auth: { user: unknown } }>().props;
    const startSelling = auth.user ? onboardingShow.url() : register.url();

    return (
        <>
            <Head title="Sell online from WhatsApp & Instagram" />

            <div className="min-h-svh bg-background text-foreground">
                <WelcomeHeader appName={appName} user={auth.user} />

                <main>
                    <HeroSection startSelling={startSelling} />
                    <HowItWorksSection />
                    <FeaturesSection startSelling={startSelling} />
                </main>

                <WelcomeFooter appName={appName} currentYear={currentYear} />
            </div>
        </>
    );
}
