import { MessageCircle, Phone } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

/**
 * Call or WhatsApp the customer straight from their page. Phones are stored in international
 * format (+233…), which is what tel: links and wa.me expect, minus the "+" for wa.me.
 */
export default function CustomerContactButtons({
    phone,
    className,
}: {
    phone: string;
    className?: string;
}) {
    const digits = phone.replace(/\D+/g, '');

    return (
        <div className={cn('grid grid-cols-2 gap-2', className)}>
            <Button variant="outline" asChild>
                <a href={`tel:${phone}`}>
                    <Phone className="size-4" />
                    Call
                </a>
            </Button>
            <Button
                asChild
                className="bg-[#25D366] text-white hover:bg-[#1ebe5a]"
            >
                <a
                    href={`https://wa.me/${digits}`}
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <MessageCircle className="size-4" />
                    WhatsApp
                </a>
            </Button>
        </div>
    );
}
