import { MessageCircle, ShieldCheck, Store } from "lucide-react";
import { Tile } from "@/components/welcome/tile";

const steps = [
    {
        icon: Store,
        title: "Create your store",
        text: "Sign up, add your business details, products and where you want to be paid. It takes about ten minutes.",
    },
    {
        icon: ShieldCheck,
        title: "Get approved",
        text: "Our team checks every business before it goes live, so customers can shop with confidence.",
    },
    {
        icon: MessageCircle,
        title: "Share your link",
        text: "Post your store link on WhatsApp, Instagram and Facebook. Customers order and pay in a few taps.",
    },
];

export function HowItWorksSection() {
    return (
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
    );
}
