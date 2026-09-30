import { Check, Link2, MessageCircle } from "lucide-react";
import { useState } from "react";
import { Button } from "@/components/ui/button";

interface ShareOrderButtonsProps {
    url: string;
    whatsappUrl: string | null;
}

/**
 * The merchant keeps using their own WhatsApp: this opens a chat with the customer, prefilled
 * with the order summary and the link where they confirm delivery details and pay.
 */
export default function ShareOrderButtons({
    url,
    whatsappUrl,
}: ShareOrderButtonsProps) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(url);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            window.prompt("Copy this link", url);
        }
    };

    return (
        <>
            {whatsappUrl && (
                <Button
                    asChild
                    className="bg-[#25D366] text-white hover:bg-[#1ebe5a]"
                >
                    <a
                        href={whatsappUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <MessageCircle className="mr-2 size-4" />
                        Send via WhatsApp
                    </a>
                </Button>
            )}
            <Button variant="outline" onClick={copy}>
                {copied ? (
                    <Check className="mr-2 size-4" />
                ) : (
                    <Link2 className="mr-2 size-4" />
                )}
                {copied ? "Copied" : "Copy order link"}
            </Button>
        </>
    );
}
