import { Link } from '@inertiajs/react';
import { LegalPage, LegalSection } from '@/components/legal/legal-page';
import { useSupportEmail } from '@/lib/support';
import { refunds, terms } from '@/routes';

export default function Privacy() {
    const supportEmail = useSupportEmail();

    return (
        <LegalPage
            title="Privacy policy"
            updated="30 October 2026"
            intro="This policy explains what personal information StalloHub collects, why we collect it, who we share it with, and the choices you have."
        >
            <LegalSection title="1. Who we are">
                <p>
                    StalloHub (“we”, “us”) runs an online platform in Ghana that
                    gives small businesses their own online store, and lets
                    shoppers order and pay from them. You can reach us about
                    privacy at{' '}
                    <a href={`mailto:${supportEmail}`}>{supportEmail}</a>.
                </p>
                <p>
                    When you order from a shop on StalloHub, that shop also
                    receives your order details and is responsible for how it
                    uses them to fulfil your order.
                </p>
            </LegalSection>

            <LegalSection title="2. Information we collect">
                <p>
                    <strong>If you run or work for a business:</strong>
                </p>
                <ul>
                    <li>
                        Your name, phone number, and email address if you give
                        one, and a password if you set one.
                    </li>
                    <li>
                        Your business details: name, type, contact details,
                        address and map location, logo, cover image, products
                        and prices.
                    </li>
                    <li>
                        Your payout details (mobile money or bank account number
                        and account name), which we use to send you payouts.
                    </li>
                </ul>
                <p>
                    <strong>If you shop on StalloHub:</strong>
                </p>
                <ul>
                    <li>
                        Your name, phone number, and email address if you give
                        one.
                    </li>
                    <li>
                        Your delivery address, landmark and, if you choose to
                        share it, your map location.
                    </li>
                    <li>
                        Your orders: items, prices, notes, and the payment
                        status and reference. We never receive your card number
                        or mobile money PIN; our payment provider handles those.
                    </li>
                </ul>
                <p>
                    <strong>From everyone:</strong> technical information such
                    as your IP address and browser type when you sign in, and
                    the cookies described below.
                </p>
            </LegalSection>

            <LegalSection title="3. How we use it">
                <ul>
                    <li>
                        To run accounts and stores, and to take, track and
                        deliver orders.
                    </li>
                    <li>
                        To process payments through our payment provider and pay
                        businesses the payouts they request.
                    </li>
                    <li>
                        To send you messages about your account and orders by
                        SMS or email, such as sign-in codes, order and payment
                        confirmations, and updates on a business application.
                    </li>
                    <li>
                        To review businesses before they go live, prevent fraud
                        and abuse, and keep the platform secure.
                    </li>
                    <li>To answer your questions and resolve disputes.</li>
                    <li>To meet our legal and accounting obligations.</li>
                </ul>
                <p>We do not sell your personal information.</p>
            </LegalSection>

            <LegalSection title="4. Who we share it with">
                <ul>
                    <li>
                        <strong>The shop you order from</strong>, which gets
                        your name, phone number, delivery details and order so
                        it can fulfil it.
                    </li>
                    <li>
                        <strong>Moolre</strong> or <strong>Paystack</strong>,
                        whichever processes online payments at the time.
                    </li>
                    <li>
                        <strong>Arkesel</strong>, which delivers our text
                        messages.
                    </li>
                    <li>
                        <strong>Mapbox</strong>, which powers our maps and
                        address search.
                    </li>
                    <li>
                        Our email delivery and hosting providers, which store
                        and send information on our behalf.
                    </li>
                    <li>
                        Authorities, when the law requires it or to protect
                        people from fraud or harm.
                    </li>
                </ul>
                <p>
                    These providers may process information outside Ghana. We
                    only share what they need to provide their service.
                </p>
            </LegalSection>

            <LegalSection title="5. Cookies">
                <p>
                    We only use cookies the site needs to work: keeping you
                    signed in, protecting forms against forgery, and remembering
                    your display preferences (such as dark mode). We do not use
                    advertising or tracking cookies.
                </p>
            </LegalSection>

            <LegalSection title="6. How long we keep it">
                <p>
                    We keep account and business information while the account
                    is active. Order and payment records are kept as long as
                    needed to handle refunds and disputes and to meet tax and
                    accounting obligations. After that, we delete or anonymise
                    them.
                </p>
            </LegalSection>

            <LegalSection title="7. Keeping it safe">
                <p>
                    We use encrypted connections (HTTPS), verify phone numbers
                    at sign-in, limit staff access to what each role needs, and
                    never store card details. No system is perfectly secure, so
                    please keep your phone and sign-in codes to yourself.
                </p>
            </LegalSection>

            <LegalSection title="8. Your rights">
                <p>
                    Under Ghana's Data Protection Act, 2012 (Act 843), you can
                    ask us to:
                </p>
                <ul>
                    <li>
                        tell you what personal information we hold about you;
                    </li>
                    <li>correct information that is wrong;</li>
                    <li>
                        delete your information, where we don't need to keep it
                        by law;
                    </li>
                    <li>stop using it for a particular purpose.</li>
                </ul>
                <p>
                    Email <a href={`mailto:${supportEmail}`}>{supportEmail}</a>{' '}
                    from the phone number or email on your account. If you are
                    not happy with our answer, you can complain to the Data
                    Protection Commission of Ghana.
                </p>
            </LegalSection>

            <LegalSection title="9. Children">
                <p>
                    You must be 18 or older to open a business account. Our
                    services are not aimed at children.
                </p>
            </LegalSection>

            <LegalSection title="10. Changes">
                <p>
                    If we change this policy, we will update the date at the top
                    of this page, and tell businesses about important changes.
                    See also our <Link href={terms()}>terms of service</Link>{' '}
                    and <Link href={refunds()}>refund policy</Link>.
                </p>
            </LegalSection>
        </LegalPage>
    );
}
