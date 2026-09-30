import { Form } from '@inertiajs/react';
import { ImageOff, PackagePlus } from 'lucide-react';
import { useState } from 'react';
import { ImageField } from '@/components/businesses/business-form';
import InputError from '@/components/input-error';
import OnboardingShell from '@/components/onboarding/onboarding-shell';
import type { ApplicationSummary } from '@/components/onboarding/onboarding-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney } from '@/lib/money';
import { store as addProduct } from '@/routes/onboarding/products';
import { update } from '@/routes/onboarding/storefront';

interface Props {
    application: ApplicationSummary;
    store: {
        slug: string;
        description: string | null;
        logo_url: string | null;
        cover_url: string | null;
        link_prefix: string;
        currency: string;
    };
    products: Array<{
        id: string;
        name: string;
        price: string;
        cover_url: string | null;
    }>;
}

const STORE_FORM_ID = 'store-setup-form';

export default function ApplicationStore({
    application,
    store,
    products,
}: Props) {
    const [slug, setSlug] = useState(store.slug);

    return (
        <OnboardingShell
            step="store"
            title="Store setup"
            description="Choose your store link, tell customers about your shop, and add at least one product."
            application={application}
        >
            <Form
                {...update.form()}
                id={STORE_FORM_ID}
                disableWhileProcessing
                className="grid gap-5 sm:grid-cols-2"
            >
                {({ errors, progress }) => (
                    <>
                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="slug">Your store link</Label>
                            <div className="flex items-center overflow-hidden rounded-md border focus-within:ring-2 focus-within:ring-ring">
                                <span className="shrink-0 border-r bg-muted px-3 py-2 text-sm text-muted-foreground">
                                    {store.link_prefix.replace(
                                        /^https?:\/\//,
                                        '',
                                    )}
                                </span>
                                <input
                                    id="slug"
                                    name="slug"
                                    value={slug}
                                    onChange={(event) =>
                                        setSlug(
                                            event.target.value
                                                .toLowerCase()
                                                .replace(/[^a-z0-9-]/g, '-'),
                                        )
                                    }
                                    className="min-w-0 flex-1 bg-transparent px-3 py-2 text-sm outline-none"
                                    required
                                    minLength={3}
                                    maxLength={50}
                                />
                            </div>
                            <p className="text-xs text-muted-foreground">
                                This is the link you'll share on WhatsApp,
                                Instagram and Facebook. It can't be changed once
                                your store is approved.
                            </p>
                            <InputError message={errors.slug} />
                        </div>

                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="description">About your shop</Label>
                            <Textarea
                                id="description"
                                name="description"
                                rows={3}
                                maxLength={1000}
                                defaultValue={store.description ?? ''}
                                placeholder="Handmade shirts and dresses from Accra. Same-day delivery in the city."
                                required
                            />
                            <InputError message={errors.description} />
                        </div>

                        <ImageField
                            name="cover"
                            label="Cover image"
                            hint="optional · JPG, PNG or WebP, up to 4 MB, wide images work best"
                            currentUrl={store.cover_url}
                            error={errors.cover}
                            wide
                        />

                        <ImageField
                            name="logo"
                            label="Logo"
                            hint="optional · JPG, PNG or WebP, up to 2 MB"
                            currentUrl={store.logo_url}
                            error={errors.logo}
                        />

                        {progress && (
                            <progress
                                value={progress.percentage}
                                max="100"
                                className="h-1 w-full sm:col-span-2"
                            />
                        )}
                    </>
                )}
            </Form>

            <section className="grid gap-4 rounded-lg border p-4">
                <div>
                    <h2 className="flex items-center gap-2 font-medium">
                        <PackagePlus className="size-4" />
                        Products ({products.length})
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        Add at least one product so your store isn't empty when
                        it opens. You can add more, with options and stock, from
                        your dashboard later.
                    </p>
                </div>

                {products.length > 0 && (
                    <ul className="grid gap-2 sm:grid-cols-2">
                        {products.map((product) => (
                            <li
                                key={product.id}
                                className="flex items-center gap-3 rounded-md border p-2 text-sm"
                            >
                                <div className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded bg-muted">
                                    {product.cover_url ? (
                                        <img
                                            src={product.cover_url}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <ImageOff className="size-4 text-muted-foreground" />
                                    )}
                                </div>
                                <div className="min-w-0">
                                    <p className="truncate font-medium">
                                        {product.name}
                                    </p>
                                    <p className="text-muted-foreground">
                                        {formatMoney(
                                            product.price,
                                            store.currency,
                                        )}
                                    </p>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <Form
                    {...addProduct.form()}
                    options={{ preserveScroll: true, preserveState: true }}
                    resetOnSuccess
                    disableWhileProcessing
                    className="grid gap-3 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <div className="grid gap-1.5">
                                <Label htmlFor="product_name">
                                    Product name
                                </Label>
                                <Input
                                    id="product_name"
                                    name="product_name"
                                    placeholder="Black Tee"
                                    required
                                />
                                <InputError message={errors.product_name} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="product_price">
                                    Price ({store.currency})
                                </Label>
                                <Input
                                    id="product_price"
                                    name="product_price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    placeholder="150.00"
                                    required
                                />
                                <InputError message={errors.product_price} />
                            </div>
                            <div className="grid gap-1.5 sm:col-span-2">
                                <Label htmlFor="product_image">
                                    Photo (optional)
                                </Label>
                                <Input
                                    id="product_image"
                                    name="product_image"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                />
                                <InputError message={errors.product_image} />
                            </div>
                            <Button
                                type="submit"
                                variant="outline"
                                className="justify-self-start"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Add product
                            </Button>
                        </>
                    )}
                </Form>
            </section>

            <Button
                type="submit"
                form={STORE_FORM_ID}
                className="justify-self-start"
            >
                Save & continue
            </Button>
            {products.length === 0 && (
                <p className="-mt-4 text-xs text-muted-foreground">
                    You'll need at least one product before you can submit.
                </p>
            )}
        </OnboardingShell>
    );
}
