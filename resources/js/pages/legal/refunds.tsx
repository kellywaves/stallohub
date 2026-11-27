import { Link } from '@inertiajs/react';
import { LegalPage, LegalSection } from '@/components/legal/legal-page';
import { supportMailto, useSupportEmail } from '@/lib/support';
import { help, terms } from '@/routes';

export default function Refunds() {
    const supportEmail = useSupportEmail();

    return (
        <LegalPage
            title="Refunds & disputes"
            updated="31 October 2026"
            intro="Each shop on StalloHub handles its own returns and refunds. Here is how that works, and when StalloHub steps in."
        >
            <LegalSection title="1. Start with the shop">
                <p>
                    If something is wrong with your order (it's late, damaged,
                    not what you ordered, or you want to cancel), contact the
                    shop first. Your order page has a button to chat with them
                    on WhatsApp. Most problems are solved fastest this way.
                </p>
            </LegalSection>

            <LegalSection title="2. What shops agree to">
                <ul>
                    <li>Cancel and fully refund an order they can't fulfil.</li>
                    <li>
                        Replace or refund items that arrive damaged, faulty or
                        different from what was described.
                    </li>
                    <li>
                        Refund orders that are paid for but never delivered.
                    </li>
                    <li>
                        Make their own return rules for change-of-mind returns
                        clear before you buy.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="3. How refunds are paid">
                <ul>
                    <li>
                        <strong>Paid online:</strong> StalloHub sends the refund
                        to the mobile money number you paid from, or another
                        account you give us. We aim to send it within 3 working
                        days of the refund being agreed.
                    </li>
                    <li>
                        <strong>Paid in cash on delivery:</strong> the shop
                        refunds you directly, by cash or mobile money, as you
                        agree with them.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="4. Payment problems: contact us">
                <p>Email us straight away, without waiting for the shop, if:</p>
                <ul>
                    <li>
                        you were charged but your order still shows unpaid after
                        30 minutes;
                    </li>
                    <li>you were charged twice for the same order;</li>
                    <li>
                        you paid for an order that was already cancelled or
                        expired.
                    </li>
                </ul>
                <p>
                    We check these with our payment provider (Moolre or
                    Paystack). Payments that don't match their order are flagged
                    for refund automatically.
                </p>
            </LegalSection>

            <LegalSection title="5. When the shop doesn't help">
                <p>
                    If the shop doesn't respond within 3 working days, or you
                    can't agree on a fair solution, email us with your order
                    number. We will contact the shop and help resolve it. Shops
                    that don't resolve genuine problems may be suspended under
                    our <Link href={terms()}>terms of service</Link>.
                </p>
                <p>
                    <a
                        href={supportMailto(
                            supportEmail,
                            'Order dispute',
                            'Order number:\nShop:\nPhone number used:\nWhat happened:',
                        )}
                    >
                        Email {supportEmail}
                    </a>
                </p>
            </LegalSection>

            <LegalSection title="6. Report a shop">
                <p>
                    If you think a shop is a scam, sells prohibited items or
                    misuses your information, tell us right away from the shop's
                    page (“Report this shop”) or on our{' '}
                    <Link href={help()}>help page</Link>. We review every
                    report.
                </p>
            </LegalSection>

            <LegalSection title="7. For businesses: subscription fees">
                <p>
                    The monthly fee businesses pay StalloHub isn't refunded for
                    part of a month. If we paused or closed your store by
                    mistake, or you were charged twice, email us and we will
                    refund or credit you. See section 6 of our{' '}
                    <Link href={terms()}>terms of service</Link>.
                </p>
            </LegalSection>
        </LegalPage>
    );
}
