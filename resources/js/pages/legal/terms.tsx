import { Link } from '@inertiajs/react';
import { LegalPage, LegalSection } from '@/components/legal/legal-page';
import { useSubscriptionTerms, useSupportEmail } from '@/lib/support';
import { privacy, refunds } from '@/routes';

export default function Terms() {
    const supportEmail = useSupportEmail();
    const fee = useSubscriptionTerms();

    return (
        <LegalPage
            title="Terms of service"
            updated="1 November 2026"
            intro="These terms apply to everyone who uses StalloHub: businesses that sell, their staff, and the shoppers who order from them. By using StalloHub, you agree to them."
        >
            <LegalSection title="1. What StalloHub is">
                <p>
                    StalloHub gives businesses an online store, order management
                    and payment tools. When you buy from a shop on StalloHub,
                    you are buying from that shop, not from StalloHub. The shop
                    is responsible for its products, prices, delivery, returns
                    and refunds.
                </p>
            </LegalSection>

            <LegalSection title="2. Your account">
                <ul>
                    <li>
                        Give accurate information and keep it up to date. We
                        verify your phone number when you sign up.
                    </li>
                    <li>
                        Keep your phone, sign-in codes and password private. You
                        are responsible for what happens on your account.
                    </li>
                    <li>You must be 18 or older to open a business account.</li>
                    <li>
                        Business owners are responsible for the staff they
                        invite and the access they give them.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="3. Selling on StalloHub">
                <p>
                    Every business is reviewed before its store goes live. We
                    may approve, ask for changes to, or decline an application,
                    and we may suspend a store that breaks these terms. As a
                    business, you agree to:
                </p>
                <ul>
                    <li>
                        describe products honestly, with accurate prices and
                        photos you have the right to use;
                    </li>
                    <li>
                        fulfil the orders you accept, or cancel and refund them
                        promptly;
                    </li>
                    <li>
                        handle returns and refunds fairly, as described in our{' '}
                        <Link href={refunds()}>refund policy</Link> and as Ghana
                        law requires;
                    </li>
                    <li>
                        use customers' details only to fulfil and support their
                        orders, never for unrelated marketing without their
                        consent;
                    </li>
                    <li>
                        follow the law, including tax and consumer protection
                        rules.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="4. What you may not sell">
                <ul>
                    <li>
                        Anything illegal in Ghana, or stolen, counterfeit or
                        fake goods.
                    </li>
                    <li>
                        Weapons, ammunition, explosives, drugs and other
                        controlled substances, or prescription medicines without
                        the required licence.
                    </li>
                    <li>Adult content, or anything involving minors.</li>
                    <li>
                        Products that infringe someone else's trademark or
                        copyright.
                    </li>
                    <li>
                        Fake listings, or items you don't intend to deliver.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="5. Payments">
                <ul>
                    <li>
                        Online payments (mobile money and card) are processed by
                        our payment provider, Moolre or Paystack, and are also
                        subject to that provider's terms. StalloHub collects
                        them on the business's behalf.
                    </li>
                    <li>
                        Businesses request payouts of their online sales from
                        their payout settings. StalloHub sends each payout, less
                        the platform fee, to the payout account on the request.
                        Money owed back to a customer is not paid out.
                    </li>
                    <li>
                        Cash on delivery is paid directly to the business. We
                        don't handle that money.
                    </li>
                    <li>
                        If a payment doesn't match its order (for example, the
                        wrong amount, or the order was already closed), we flag
                        it for refund instead of confirming the order.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="6. Monthly subscription fee">
                <p>
                    Businesses pay StalloHub a monthly subscription fee to keep
                    their store live. This is separate from the platform fee on
                    online payments. Shoppers never pay it.
                </p>
                <ul>
                    <li>
                        The fee is{' '}
                        <strong>
                            {fee.currency} {fee.fee} a month
                        </strong>
                        , first due the day your store goes live. You have{' '}
                        {fee.grace_days} days to pay it. We will give you at
                        least 30 days' notice before the fee changes.
                    </li>
                    <li>
                        The fee isn't paid in the app. Pay it by mobile money to{' '}
                        <strong>{fee.pay_to_number}</strong> ({fee.pay_to_name}
                        ), with your shop name as the reference. A StalloHub
                        agent may call to remind you. We text you a receipt from
                        StalloHub for every payment.
                    </li>
                    <li>
                        Our agents will <strong>never</strong> ask for your
                        mobile money PIN, a code from an SMS, or your StalloHub
                        password, and never ask you to pay a number other than
                        the one above. If a caller does, don't pay: email{' '}
                        <a href={`mailto:${supportEmail}`}>{supportEmail}</a>{' '}
                        first.
                    </li>
                    <li>
                        If a month's fee is more than {fee.grace_days} days
                        late, we may pause your store until it is paid. Your
                        products, orders and settings stay saved, and your store
                        comes back once you pay.
                    </li>
                    <li>
                        You can stop at any time by telling us before your next
                        month starts. Fees already paid aren't refunded for part
                        of a month, unless we closed your store by mistake.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="7. Messages we send">
                <p>
                    By giving us your phone number, you agree that we may send
                    you text messages about your account and orders, such as
                    sign-in codes, order confirmations and payment receipts.
                    These are service messages, not marketing.
                </p>
            </LegalSection>

            <LegalSection title="8. Your content">
                <p>
                    Businesses keep ownership of their names, logos, photos and
                    descriptions. You allow us to show them on StalloHub and
                    when your store link is shared, so we can run your store.
                </p>
            </LegalSection>

            <LegalSection title="9. Things no one may do">
                <ul>
                    <li>Defraud, harass or mislead other users.</li>
                    <li>
                        Try to break, overload or get around the security of
                        StalloHub.
                    </li>
                    <li>
                        Use someone else's account, or open accounts to dodge a
                        suspension.
                    </li>
                </ul>
            </LegalSection>

            <LegalSection title="10. Suspension and closing accounts">
                <p>
                    We may suspend or close an account or store that breaks
                    these terms, puts shoppers at risk, or receives repeated
                    unresolved complaints. We may also pause a store whose
                    monthly fee is overdue, as described above. Where we can, we
                    will tell you why. You can ask us to close your account at
                    any time.
                </p>
            </LegalSection>

            <LegalSection title="11. Our responsibility">
                <p>
                    We work to keep StalloHub available and secure, but we
                    provide it “as is” and can't promise it will always be
                    error-free. Shops are independent businesses: we are not
                    responsible for their products or service, though we will
                    help resolve problems as described in our{' '}
                    <Link href={refunds()}>refund policy</Link>. To the extent
                    the law allows, we are not liable for indirect losses, such
                    as lost profits.
                </p>
            </LegalSection>

            <LegalSection title="12. Law and changes">
                <p>
                    These terms are governed by the laws of Ghana. If we change
                    them, we will update the date at the top of this page and
                    tell businesses about important changes. Continuing to use
                    StalloHub means you accept the updated terms.
                </p>
            </LegalSection>

            <LegalSection title="13. Contact">
                <p>
                    Questions about these terms? Email{' '}
                    <a href={`mailto:${supportEmail}`}>{supportEmail}</a>. Read
                    how we handle your information in our{' '}
                    <Link href={privacy()}>privacy policy</Link>.
                </p>
            </LegalSection>
        </LegalPage>
    );
}
