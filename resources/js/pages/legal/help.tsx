import { Link } from '@inertiajs/react';
import { Mail, MessageCircle, PackageSearch, ShieldCheck } from 'lucide-react';
import type { ReactNode } from 'react';
import { LegalPage, LegalSection } from '@/components/legal/legal-page';
import {
    Accordion,
    AccordionContent,
    AccordionItem,
    AccordionTrigger,
} from '@/components/ui/accordion';
import { Button } from '@/components/ui/button';
import {
    supportMailto,
    usePaymentProvider,
    useSubscriptionTerms,
    useSupportEmail,
} from '@/lib/support';
import { refunds, register, terms } from '@/routes';
import { show as trackOrder } from '@/routes/order-tracking';

type Question = { question: string; answer: ReactNode };

export default function Help() {
    const paymentProvider = usePaymentProvider();
    const supportEmail = useSupportEmail();
    const fee = useSubscriptionTerms();

    const shopperQuestions: Question[] = [
        {
            question: 'How do I track my order?',
            answer: (
                <>
                    Open the order link the shop sent you, or the one in your
                    SMS. You can also{' '}
                    <Link href={trackOrder()}>track an order</Link> with its
                    tracking code.
                </>
            ),
        },
        {
            question: 'I paid, but my order still says unpaid',
            answer: (
                <>
                    Mobile money payments can take a few minutes to confirm, so
                    please don't pay again. If your order still shows unpaid
                    after 30 minutes, email us with your order number and the
                    mobile money transaction ID from your payment SMS, and we'll
                    check it with our payment provider.
                </>
            ),
        },
        {
            question: 'How do I cancel an order or get a refund?',
            answer: (
                <>
                    Contact the shop first. Your order page has a button to chat
                    with them on WhatsApp. Refunds are handled by the shop; see
                    our <Link href={refunds()}>refund policy</Link> for how it
                    works and when we step in.
                </>
            ),
        },
        {
            question: 'Is it safe to pay online?',
            answer: (
                <>
                    Yes. Online payments are processed by{' '}
                    {paymentProvider
                        ? `${paymentProvider}, a licensed payment provider`
                        : 'a licensed payment provider'}
                    . StalloHub never sees your card number or your mobile money
                    PIN.
                </>
            ),
        },
        {
            question: 'Who am I buying from?',
            answer: (
                <>
                    From the shop whose page you ordered on. StalloHub provides
                    the store and checkout, and our team reviews every shop
                    before it can take orders.
                </>
            ),
        },
    ];

    const businessQuestions: Question[] = [
        {
            question: 'How do I start selling?',
            answer: (
                <>
                    <Link href={register()}>Sign up</Link> with your phone
                    number, add your business details, choose your store link,
                    add a product and your payout account, then submit. We
                    review your application and text you once your store is
                    live.
                </>
            ),
        },
        {
            question: 'How do I get paid?',
            answer: (
                <>
                    Online payments are collected by StalloHub. Request a payout
                    from Settings → Payouts and we send your balance, less the
                    platform fee, to the mobile money or bank account you added.
                    Cash on delivery is paid to you directly.
                </>
            ),
        },
        {
            question: 'Is StalloHub free?',
            answer: (
                <>
                    Signing up and setting up your store is free. Once your
                    store is live, StalloHub costs {fee.currency} {fee.fee} a
                    month, and you have {fee.grace_days} days to pay the first
                    month. Shoppers never pay StalloHub anything. See section 6
                    of our <Link href={terms()}>terms of service</Link>.
                </>
            ),
        },
        {
            question: 'How do I pay my monthly fee?',
            answer: (
                <>
                    Pay by mobile money to <strong>{fee.pay_to_number}</strong>{' '}
                    ({fee.pay_to_name}), with your shop name as the reference.
                    You'll get an SMS receipt from StalloHub. A StalloHub agent
                    may call to remind you, but will never ask for your mobile
                    money PIN, a code from an SMS or your password, or ask you
                    to pay any other number. Not sure a caller is from us? Don't
                    pay. Email{' '}
                    <a
                        href={supportMailto(
                            supportEmail,
                            'Is this caller from StalloHub?',
                            "Business name:\nCaller's phone number:\nWhat they asked for:",
                        )}
                    >
                        {supportEmail}
                    </a>{' '}
                    first.
                </>
            ),
        },
        {
            question: 'Why was my application not approved yet?',
            answer: (
                <>
                    We check every application before a store goes live. If we
                    need changes, we text you with what to fix. Questions about
                    your review? Email us with your business name.
                </>
            ),
        },
        {
            question: 'What can I sell?',
            answer: (
                <>
                    Anything legal that you can describe honestly and deliver.
                    Our <Link href={terms()}>terms of service</Link> list what
                    is not allowed.
                </>
            ),
        },
    ];

    return (
        <LegalPage
            title="Help & contact"
            intro="Questions about an order, a payment or your shop? Start here."
        >
            <div className="grid gap-4 sm:grid-cols-3">
                <ContactCard
                    icon={<MessageCircle className="size-5" />}
                    title="Problem with an order?"
                >
                    Contact the shop first: it's the fastest way. The WhatsApp
                    button is on your order page.
                </ContactCard>
                <ContactCard
                    icon={<PackageSearch className="size-5" />}
                    title="Where is my order?"
                >
                    <Link href={trackOrder()}>Track it</Link> with the tracking
                    code from your order page or SMS.
                </ContactCard>
                <ContactCard
                    icon={<ShieldCheck className="size-5" />}
                    title="Payment or shop issue?"
                >
                    Email us. Include your order number or the shop's name so we
                    can help faster.
                </ContactCard>
            </div>

            <div className="grid gap-3 border bg-muted/40 p-5">
                <p className="font-medium">Contact StalloHub support</p>
                <p className="text-sm text-muted-foreground">
                    We read every message. Please include your order number, the
                    shop's name and the phone number you used.
                </p>
                <Button asChild className="justify-self-start">
                    <a
                        href={supportMailto(
                            supportEmail,
                            'StalloHub support request',
                        )}
                    >
                        <Mail className="mr-2 size-4" />
                        {supportEmail}
                    </a>
                </Button>
            </div>

            <LegalSection title="For shoppers">
                <Questions questions={shopperQuestions} />
            </LegalSection>

            <LegalSection title="For businesses">
                <Questions questions={businessQuestions} />
            </LegalSection>
        </LegalPage>
    );
}

function ContactCard({
    icon,
    title,
    children,
}: {
    icon: ReactNode;
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="grid content-start gap-2 border p-4 text-sm [&_a]:font-medium [&_a]:text-primary">
            <span className="text-primary">{icon}</span>
            <p className="font-medium">{title}</p>
            <p className="text-muted-foreground">{children}</p>
        </div>
    );
}

function Questions({ questions }: { questions: Question[] }) {
    return (
        <Accordion type="single" collapsible className="border-t">
            {questions.map(({ question, answer }) => (
                <AccordionItem key={question} value={question}>
                    <AccordionTrigger className="text-left text-base">
                        {question}
                    </AccordionTrigger>
                    <AccordionContent className="text-[15px] leading-7 text-muted-foreground">
                        {answer}
                    </AccordionContent>
                </AccordionItem>
            ))}
        </Accordion>
    );
}
