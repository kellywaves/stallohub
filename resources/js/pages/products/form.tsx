import { Head, setLayoutProps, useForm } from '@inertiajs/react';
import { ImagePlus, Plus, Star, Trash2, X } from 'lucide-react';
import { useEffect, useMemo } from 'react';
import type { FormEvent, ReactNode } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { MobileActionBar } from '@/components/mobile/mobile-action-bar';
import DeleteProductDialog from '@/components/products/delete-product-dialog';
import StockAdjustmentDialog from '@/components/products/stock-adjustment-dialog';
import StockHistory from '@/components/products/stock-history';
import type {
    Option,
    ProductDetails,
    StockHistoryEntry,
} from '@/components/products/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import PayoutBreakdown from '@/components/payouts/payout-breakdown';
import type { PayoutRates } from '@/components/payouts/payout-breakdown';
import { useCan, useCurrentBusiness } from '@/lib/can';
import { useMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import {
    create as productsCreate,
    edit as productsEdit,
    index as productsIndex,
    store as productsStore,
    update as productsUpdate,
} from '@/routes/products';

const MAX_IMAGES = 5;

type VariationRow = {
    id: string | null;
    name: string;
    sku: string;
    price: string;
    cost_price: string;
    status: boolean;
    opening_stock: string;
    stock_quantity: number;
    has_history: boolean;
};

type ProductForm = {
    category_id: string;
    name: string;
    description: string;
    price: string;
    compare_at_price: string;
    cost_price: string;
    has_variations: boolean;
    track_stock: boolean;
    status: boolean;
    variations: VariationRow[];
    images: File[];
    remove_images: string[];
    cover_image: string | null;
};

interface Props {
    product: ProductDetails | null;
    categories: Option[];
    stockTypes: Option[];
    history?: StockHistoryEntry[];
    payoutRates: PayoutRates | null;
}

const emptyVariation = (name = ''): VariationRow => ({
    id: null,
    name,
    sku: '',
    price: '',
    cost_price: '',
    status: true,
    opening_stock: '',
    stock_quantity: 0,
    has_history: false,
});

export default function ProductFormPage({
    product,
    categories,
    stockTypes,
    history = [],
    payoutRates,
}: Props) {
    const can = useCan();
    const businessCurrency = useCurrentBusiness()?.currency ?? 'GHS';
    const money = useMoney();
    const isEditing = product !== null;

    setLayoutProps({
        breadcrumbs: [
            { title: 'Products', href: productsIndex() },
            product
                ? { title: product.name, href: productsEdit(product.id) }
                : { title: 'New', href: productsCreate() },
        ],
    });

    const form = useForm<ProductForm>({
        category_id: product?.category_id ?? categories[0]?.value ?? '',
        name: product?.name ?? '',
        description: product?.description ?? '',
        price: product?.price ?? '',
        compare_at_price: product?.compare_at_price ?? '',
        cost_price: product?.cost_price ?? '',
        has_variations: product?.has_variations ?? false,
        track_stock: product?.track_stock ?? true,
        status: product?.status ?? true,
        variations: product?.variations.map((variation) => ({
            id: variation.id,
            name: variation.name,
            sku: variation.sku ?? '',
            price: variation.price ?? '',
            cost_price: variation.cost_price ?? '',
            status: variation.status,
            opening_stock: '',
            stock_quantity: variation.stock_quantity,
            has_history: variation.has_history,
        })) ?? [emptyVariation('Default')],
        images: [],
        remove_images: [],
        cover_image: null,
    });

    const newImagePreviews = useMemo(
        () => form.data.images.map((file) => URL.createObjectURL(file)),
        [form.data.images],
    );

    useEffect(
        () => () => newImagePreviews.forEach((url) => URL.revokeObjectURL(url)),
        [newImagePreviews],
    );

    const keptImages = (product?.images ?? []).filter(
        (image) => !form.data.remove_images.includes(image.id),
    );
    const orderedKeptImages = form.data.cover_image
        ? [
              ...keptImages.filter(
                  (image) => image.id === form.data.cover_image,
              ),
              ...keptImages.filter(
                  (image) => image.id !== form.data.cover_image,
              ),
          ]
        : keptImages;
    const imageCount = keptImages.length + form.data.images.length;

    const setVariation = <K extends keyof VariationRow>(
        index: number,
        key: K,
        value: VariationRow[K],
    ) => {
        form.setData(
            'variations',
            form.data.variations.map((variation, current) =>
                current === index ? { ...variation, [key]: value } : variation,
            ),
        );
    };

    const toggleVariations = (enabled: boolean) => {
        const [first, ...rest] = form.data.variations;

        if (enabled) {
            form.setData({
                ...form.data,
                has_variations: true,
                variations: [
                    {
                        ...first,
                        name: first.name === 'Default' ? '' : first.name,
                    },
                    ...rest,
                ],
            });

            return;
        }

        form.setData({
            ...form.data,
            has_variations: false,
            variations: [{ ...first, name: 'Default', price: '' }],
        });
    };

    const addImages = (files: FileList | null) => {
        if (!files) {
            return;
        }

        const room = MAX_IMAGES - imageCount;
        form.setData('images', [
            ...form.data.images,
            ...Array.from(files).slice(0, room),
        ]);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        // The stock and delete dialogs portal their own <Form>s out of this form in the DOM, but React
        // still bubbles their submit here; starting a visit then would cancel theirs.
        if (event.target !== event.currentTarget) {
            return;
        }

        const url = isEditing
            ? productsUpdate.form(product.id).action
            : productsStore.url();

        form.post(url, {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                if (isEditing) {
                    form.setData({
                        ...form.data,
                        images: [],
                        remove_images: [],
                        cover_image: null,
                    });
                }
            },
        });
    };

    const variationError = (index: number, field: string) =>
        form.errors[`variations.${index}.${field}` as keyof typeof form.errors];

    if (categories.length === 0) {
        return (
            <>
                <Head title="New product" />
                <div className="flex flex-col gap-4 p-4">
                    <Heading
                        title="New product"
                        description="Products belong to a category."
                    />
                    <p className="text-sm text-muted-foreground">
                        Create a category first, then come back to add products.
                    </p>
                </div>
            </>
        );
    }

    return (
        <>
            <Head title={isEditing ? product.name : 'New product'} />

            <form
                onSubmit={submit}
                className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4"
            >
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={isEditing ? product.name : 'New product'}
                        description={
                            isEditing
                                ? `/${product.slug}`
                                : 'Add something you sell.'
                        }
                    />
                    <div className="flex gap-2">
                        {isEditing && can('products:delete') && (
                            <DeleteProductDialog
                                productId={product.id}
                                productName={product.name}
                            >
                                <Button type="button" variant="outline">
                                    <Trash2 className="mr-2 size-4 text-destructive" />
                                    Delete
                                </Button>
                            </DeleteProductDialog>
                        )}
                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="hidden md:inline-flex"
                        >
                            {form.processing && <Spinner />}
                            {isEditing ? 'Save changes' : 'Create product'}
                        </Button>
                    </div>
                </div>

                {form.errors.variations && (
                    <p className="rounded-md border border-destructive/40 bg-destructive/5 p-3 text-sm text-destructive">
                        {form.errors.variations}
                    </p>
                )}

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="contents lg:col-span-2 lg:grid lg:gap-6">
                        <Card className="order-1 lg:order-none">
                            <CardHeader>
                                <CardTitle>Details</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <Field
                                    label="Name"
                                    htmlFor="name"
                                    error={form.errors.name}
                                >
                                    <Input
                                        id="name"
                                        value={form.data.name}
                                        onChange={(event) =>
                                            form.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                        placeholder="Kente print shirt"
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Description"
                                    htmlFor="description"
                                    error={form.errors.description}
                                    optional
                                >
                                    <Textarea
                                        id="description"
                                        rows={4}
                                        value={form.data.description}
                                        onChange={(event) =>
                                            form.setData(
                                                'description',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Category"
                                    htmlFor="category_id"
                                    error={form.errors.category_id}
                                >
                                    <NativeSelect
                                        id="category_id"
                                        className="w-full"
                                        value={form.data.category_id}
                                        onChange={(event) =>
                                            form.setData(
                                                'category_id',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {categories.map((category) => (
                                            <NativeSelectOption
                                                key={category.value}
                                                value={category.value}
                                            >
                                                {category.label}
                                            </NativeSelectOption>
                                        ))}
                                    </NativeSelect>
                                </Field>
                            </CardContent>
                        </Card>

                        <Card className="order-3 lg:order-none">
                            <CardHeader>
                                <CardTitle>Pricing</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 sm:grid-cols-3">
                                <Field
                                    label="Price"
                                    htmlFor="price"
                                    error={form.errors.price}
                                >
                                    <MoneyInput
                                        id="price"
                                        value={form.data.price}
                                        onChange={(value) =>
                                            form.setData('price', value)
                                        }
                                        required
                                    />
                                </Field>
                                <Field
                                    label="Compare-at price"
                                    htmlFor="compare_at_price"
                                    error={form.errors.compare_at_price}
                                    optional
                                >
                                    <MoneyInput
                                        id="compare_at_price"
                                        value={form.data.compare_at_price}
                                        onChange={(value) =>
                                            form.setData(
                                                'compare_at_price',
                                                value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field
                                    label="Cost price"
                                    htmlFor="cost_price"
                                    error={form.errors.cost_price}
                                    optional
                                >
                                    <MoneyInput
                                        id="cost_price"
                                        value={form.data.cost_price}
                                        onChange={(value) =>
                                            form.setData('cost_price', value)
                                        }
                                    />
                                </Field>
                                {payoutRates && (
                                    <PayoutBreakdown
                                        price={form.data.price}
                                        rates={payoutRates}
                                        currency={businessCurrency}
                                        onPriceChange={(price) =>
                                            form.setData('price', price)
                                        }
                                    />
                                )}
                            </CardContent>
                        </Card>

                        <Card className="order-4 lg:order-none">
                            <CardHeader>
                                <CardTitle>Options & inventory</CardTitle>
                                <CardDescription>
                                    Stock changes are recorded in the history
                                    below, not edited directly.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <div className="flex flex-wrap gap-6">
                                    <ToggleField
                                        id="has_variations"
                                        label="This product has options (sizes, colours…)"
                                        checked={form.data.has_variations}
                                        onChange={toggleVariations}
                                    />
                                    <ToggleField
                                        id="track_stock"
                                        label="Track stock"
                                        checked={form.data.track_stock}
                                        onChange={(checked) =>
                                            form.setData('track_stock', checked)
                                        }
                                    />
                                </div>

                                {form.data.has_variations ? (
                                    <div className="grid gap-3">
                                        {form.data.variations.map(
                                            (variation, index) => (
                                                <div
                                                    key={
                                                        variation.id ??
                                                        `new-${index}`
                                                    }
                                                    className="grid grid-cols-2 gap-3 rounded-lg border p-3 sm:grid-cols-12"
                                                >
                                                    <Field
                                                        label="Option"
                                                        htmlFor={`variation-${index}-name`}
                                                        error={variationError(
                                                            index,
                                                            'name',
                                                        )}
                                                        className="col-span-2 sm:col-span-3"
                                                    >
                                                        <Input
                                                            id={`variation-${index}-name`}
                                                            value={
                                                                variation.name
                                                            }
                                                            placeholder="Large"
                                                            onChange={(event) =>
                                                                setVariation(
                                                                    index,
                                                                    'name',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                    </Field>
                                                    <Field
                                                        label="SKU"
                                                        htmlFor={`variation-${index}-sku`}
                                                        error={variationError(
                                                            index,
                                                            'sku',
                                                        )}
                                                        className="sm:col-span-3"
                                                    >
                                                        <Input
                                                            id={`variation-${index}-sku`}
                                                            value={
                                                                variation.sku
                                                            }
                                                            placeholder="Auto"
                                                            onChange={(event) =>
                                                                setVariation(
                                                                    index,
                                                                    'sku',
                                                                    event.target
                                                                        .value,
                                                                )
                                                            }
                                                        />
                                                    </Field>
                                                    <Field
                                                        label="Price"
                                                        htmlFor={`variation-${index}-price`}
                                                        error={variationError(
                                                            index,
                                                            'price',
                                                        )}
                                                        className="sm:col-span-2"
                                                    >
                                                        <MoneyInput
                                                            id={`variation-${index}-price`}
                                                            value={
                                                                variation.price
                                                            }
                                                            placeholder={
                                                                form.data
                                                                    .price ||
                                                                'Same'
                                                            }
                                                            onChange={(value) =>
                                                                setVariation(
                                                                    index,
                                                                    'price',
                                                                    value,
                                                                )
                                                            }
                                                        />
                                                    </Field>
                                                    <StockCell
                                                        index={index}
                                                        variation={variation}
                                                        error={variationError(
                                                            index,
                                                            'opening_stock',
                                                        )}
                                                        onOpeningStock={(
                                                            value,
                                                        ) =>
                                                            setVariation(
                                                                index,
                                                                'opening_stock',
                                                                value,
                                                            )
                                                        }
                                                    />
                                                    <div className="flex items-end justify-between gap-2 sm:col-span-2">
                                                        <Switch
                                                            aria-label={`${variation.name || 'Option'} active`}
                                                            checked={
                                                                variation.status
                                                            }
                                                            onCheckedChange={(
                                                                checked,
                                                            ) =>
                                                                setVariation(
                                                                    index,
                                                                    'status',
                                                                    checked,
                                                                )
                                                            }
                                                        />
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            title={
                                                                variation.has_history
                                                                    ? 'Has stock history — mark it inactive instead'
                                                                    : 'Remove option'
                                                            }
                                                            disabled={
                                                                variation.has_history ||
                                                                form.data
                                                                    .variations
                                                                    .length ===
                                                                    1
                                                            }
                                                            onClick={() =>
                                                                form.setData(
                                                                    'variations',
                                                                    form.data.variations.filter(
                                                                        (
                                                                            _,
                                                                            current,
                                                                        ) =>
                                                                            current !==
                                                                            index,
                                                                    ),
                                                                )
                                                            }
                                                        >
                                                            <X className="size-4" />
                                                        </Button>
                                                    </div>
                                                    {payoutRates && (
                                                        <PayoutBreakdown
                                                            className="col-span-2 sm:col-span-12"
                                                            price={
                                                                variation.price
                                                            }
                                                            rates={payoutRates}
                                                            currency={
                                                                businessCurrency
                                                            }
                                                            onPriceChange={(
                                                                price,
                                                            ) =>
                                                                setVariation(
                                                                    index,
                                                                    'price',
                                                                    price,
                                                                )
                                                            }
                                                        />
                                                    )}
                                                </div>
                                            ),
                                        )}
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="justify-self-start"
                                            onClick={() =>
                                                form.setData('variations', [
                                                    ...form.data.variations,
                                                    emptyVariation(),
                                                ])
                                            }
                                        >
                                            <Plus className="mr-2 size-4" />
                                            Add option
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <Field
                                            label="SKU"
                                            htmlFor="sku"
                                            error={variationError(0, 'sku')}
                                            optional
                                        >
                                            <Input
                                                id="sku"
                                                value={
                                                    form.data.variations[0].sku
                                                }
                                                placeholder="Created when you save"
                                                onChange={(event) =>
                                                    setVariation(
                                                        0,
                                                        'sku',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </Field>
                                        <StockCell
                                            index={0}
                                            variation={form.data.variations[0]}
                                            error={variationError(
                                                0,
                                                'opening_stock',
                                            )}
                                            onOpeningStock={(value) =>
                                                setVariation(
                                                    0,
                                                    'opening_stock',
                                                    value,
                                                )
                                            }
                                        />
                                    </div>
                                )}

                                {isEditing && can('products:update') && (
                                    <StockAdjustmentDialog
                                        productId={product.id}
                                        variations={product.variations}
                                        stockTypes={stockTypes}
                                    />
                                )}
                            </CardContent>
                        </Card>

                        {isEditing && (
                            <div className="order-7 lg:order-none">
                                <StockHistory entries={history} />
                            </div>
                        )}
                    </div>

                    <div className="contents lg:grid lg:content-start lg:gap-6">
                        <Card className="order-5 lg:order-none">
                            <CardHeader>
                                <CardTitle>Visibility</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ToggleField
                                    id="status"
                                    label={
                                        form.data.status
                                            ? 'Active — shown in the store'
                                            : 'Hidden from the store'
                                    }
                                    checked={form.data.status}
                                    onChange={(checked) =>
                                        form.setData('status', checked)
                                    }
                                />
                            </CardContent>
                        </Card>

                        <Card className="order-2 lg:order-none">
                            <CardHeader>
                                <CardTitle>Images</CardTitle>
                                <CardDescription>
                                    Up to {MAX_IMAGES}. The first image is the
                                    cover.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                <div className="grid grid-cols-3 gap-2">
                                    {orderedKeptImages.map(
                                        (image, position) => (
                                            <GalleryTile
                                                key={image.id}
                                                url={image.url}
                                                isCover={position === 0}
                                                onMakeCover={() =>
                                                    form.setData(
                                                        'cover_image',
                                                        image.id,
                                                    )
                                                }
                                                onRemove={() =>
                                                    form.setData(
                                                        'remove_images',
                                                        [
                                                            ...form.data
                                                                .remove_images,
                                                            image.id,
                                                        ],
                                                    )
                                                }
                                            />
                                        ),
                                    )}
                                    {newImagePreviews.map((url, index) => (
                                        <GalleryTile
                                            key={url}
                                            url={url}
                                            isCover={
                                                orderedKeptImages.length ===
                                                    0 && index === 0
                                            }
                                            isNew
                                            onRemove={() =>
                                                form.setData(
                                                    'images',
                                                    form.data.images.filter(
                                                        (_, current) =>
                                                            current !== index,
                                                    ),
                                                )
                                            }
                                        />
                                    ))}
                                    {imageCount < MAX_IMAGES && (
                                        <label className="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border border-dashed text-xs text-muted-foreground hover:bg-muted/50">
                                            <ImagePlus className="size-5" />
                                            Add
                                            <input
                                                type="file"
                                                multiple
                                                accept="image/jpeg,image/png,image/webp"
                                                className="sr-only"
                                                onChange={(event) => {
                                                    addImages(
                                                        event.target.files,
                                                    );
                                                    event.target.value = '';
                                                }}
                                            />
                                        </label>
                                    )}
                                </div>
                                {form.progress && (
                                    <progress
                                        value={form.progress.percentage}
                                        max="100"
                                        className="h-1 w-full"
                                    />
                                )}
                                <InputError message={form.errors.images} />
                                {Object.entries(form.errors)
                                    .filter(([key]) =>
                                        key.startsWith('images.'),
                                    )
                                    .map(([key, message]) => (
                                        <InputError
                                            key={key}
                                            message={message}
                                        />
                                    ))}
                            </CardContent>
                        </Card>

                        {isEditing && form.data.has_variations && (
                            <Card className="order-6 lg:order-none">
                                <CardHeader>
                                    <CardTitle>Prices by option</CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-1 text-sm">
                                    {form.data.variations.map(
                                        (variation, index) => (
                                            <div
                                                key={variation.id ?? index}
                                                className="flex justify-between"
                                            >
                                                <span className="text-muted-foreground">
                                                    {variation.name ||
                                                        'Unnamed'}
                                                </span>
                                                <span>
                                                    {money(
                                                        variation.price ||
                                                            form.data.price,
                                                    )}
                                                </span>
                                            </div>
                                        ),
                                    )}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>

                <MobileActionBar>
                    <Button
                        type="submit"
                        size="lg"
                        className="flex-1"
                        disabled={form.processing}
                    >
                        {form.processing && <Spinner />}
                        {isEditing ? 'Save changes' : 'Create product'}
                    </Button>
                </MobileActionBar>
            </form>
        </>
    );
}

function StockCell({
    index,
    variation,
    error,
    onOpeningStock,
}: {
    index: number;
    variation: VariationRow;
    error?: string;
    onOpeningStock: (value: string) => void;
}) {
    if (variation.id !== null) {
        return (
            <div className="grid gap-2 sm:col-span-2">
                <Label>In stock</Label>
                <p className="flex h-9 items-center text-sm font-medium">
                    {variation.stock_quantity}
                </p>
            </div>
        );
    }

    return (
        <Field
            label="Opening stock"
            htmlFor={`variation-${index}-opening`}
            error={error}
            className="sm:col-span-2"
        >
            <Input
                id={`variation-${index}-opening`}
                type="number"
                min={0}
                value={variation.opening_stock}
                placeholder="0"
                onChange={(event) => onOpeningStock(event.target.value)}
            />
        </Field>
    );
}

function GalleryTile({
    url,
    isCover,
    isNew = false,
    onMakeCover,
    onRemove,
}: {
    url: string;
    isCover: boolean;
    isNew?: boolean;
    onMakeCover?: () => void;
    onRemove: () => void;
}) {
    return (
        <div
            className={cn(
                'group relative aspect-square overflow-hidden rounded-lg border',
                isCover && 'ring-2 ring-primary',
            )}
        >
            <img src={url} alt="" className="size-full object-cover" />
            <div className="absolute inset-x-1 top-1 flex justify-between">
                {isCover ? (
                    <Badge className="text-[10px]">Cover</Badge>
                ) : onMakeCover ? (
                    <Button
                        type="button"
                        size="icon-xs"
                        variant="secondary"
                        title="Make cover"
                        onClick={onMakeCover}
                    >
                        <Star className="size-3" />
                    </Button>
                ) : (
                    <span />
                )}
                <Button
                    type="button"
                    size="icon-xs"
                    variant="secondary"
                    title="Remove image"
                    onClick={onRemove}
                >
                    <X className="size-3" />
                </Button>
            </div>
            {isNew && (
                <Badge
                    variant="secondary"
                    className="absolute bottom-1 left-1 text-[10px]"
                >
                    New
                </Badge>
            )}
        </div>
    );
}

function MoneyInput({
    id,
    value,
    onChange,
    placeholder,
    required = false,
}: {
    id: string;
    value: string;
    onChange: (value: string) => void;
    placeholder?: string;
    required?: boolean;
}) {
    return (
        <Input
            id={id}
            type="number"
            inputMode="decimal"
            min={0}
            step="0.01"
            value={value}
            placeholder={placeholder ?? '0.00'}
            required={required}
            onChange={(event) => onChange(event.target.value)}
        />
    );
}

function ToggleField({
    id,
    label,
    checked,
    onChange,
}: {
    id: string;
    label: string;
    checked: boolean;
    onChange: (checked: boolean) => void;
}) {
    return (
        <div className="flex items-center gap-2">
            <Switch id={id} checked={checked} onCheckedChange={onChange} />
            <Label htmlFor={id}>{label}</Label>
        </div>
    );
}

function Field({
    label,
    htmlFor,
    error,
    optional = false,
    className,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    optional?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={htmlFor}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (optional)
                    </span>
                )}
            </Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
