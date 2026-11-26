import { Check, ExternalLink, Link2, MessageCircle, Store } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';

interface StoreLinkCardProps {
    url: string;
    businessName: string;
}

/**
 * Every business gets its own mini store link to put in its Instagram bio, Facebook page or
 * WhatsApp status, where customers browse and order on their own.
 */
export default function StoreLinkCard({
    url,
    businessName,
}: StoreLinkCardProps) {
    const [copied, setCopied] = useState(false);
    const whatsappUrl = `https://wa.me/?text=${encodeURIComponent(`Shop ${businessName} online: ${url}`)}`;

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(url);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            window.prompt('Copy this link', url);
        }
    };

    return (
        <section className="grid min-w-0 gap-3 border p-4">
            <div className="flex items-start gap-3">
                <Store className="mt-0.5 size-5 shrink-0 text-muted-foreground" />
                <div className="min-w-0">
                    <h2 className="text-sm font-medium">Your store link</h2>
                    <p className="break-words text-xs leading-relaxed text-muted-foreground sm:text-sm">
                        Share it on Instagram, Facebook or WhatsApp. Customers
                        browse, add to cart and order without an account.
                    </p>
                    <p className="mt-2 break-all font-mono text-xs leading-relaxed sm:text-sm">
                        {url}
                    </p>
                </div>
            </div>
            {/* Phones: sharing on WhatsApp first and full width, Copy | Open beneath it. */}
            <div className="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                <Button
                    variant="outline"
                    size="sm"
                    onClick={copy}
                    className="min-w-0 px-2 text-xs sm:text-sm"
                >
                    {copied ? (
                        <Check className="mr-2 size-4" />
                    ) : (
                        <Link2 className="mr-2 size-4" />
                    )}
                    <span className="truncate">{copied ? 'Copied' : 'Copy link'}</span>
                </Button>
                <Button
                    variant="outline"
                    size="sm"
                    asChild
                    className="min-w-0 px-2 text-xs sm:text-sm"
                >
                    <a href={url} target="_blank" rel="noopener noreferrer">
                        <ExternalLink className="mr-2 size-4" />
                        <span className="truncate">Open store</span>
                    </a>
                </Button>
                <Button
                    size="sm"
                    asChild
                    className="order-first col-span-2 min-w-0 px-2 text-xs bg-[#25D366] text-white hover:bg-[#1ebe5a] sm:order-none sm:text-sm"
                >
                    <a
                        href={whatsappUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <MessageCircle className="mr-2 size-4" />
                        <span className="truncate">Share on WhatsApp</span>
                    </a>
                </Button>
            </div>
        </section>
    );
}
