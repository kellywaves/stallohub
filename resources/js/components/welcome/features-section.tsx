import { ShoppingBag, Smartphone, Truck } from 'lucide-react';
import { CtaBanner } from '@/components/welcome/cta-banner';
import { Tile } from '@/components/welcome/tile';
import type { StartSelling } from '@/components/welcome/hero-section';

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

interface FeaturesSectionProps {
    startSelling: StartSelling;
}

export function FeaturesSection({ startSelling }: FeaturesSectionProps) {
    return (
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
            <CtaBanner startSelling={startSelling} />
        </section>
    );
}
