import { Form } from "@inertiajs/react";
import { ImageIcon, X } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import type { ChangeEvent, ReactNode } from "react";
import InputError from "@/components/input-error";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";
import { Switch } from "@/components/ui/switch";
import { Textarea } from "@/components/ui/textarea";
import { store, update } from "@/routes/categories";
import type { Category } from "./types";

interface CategoryFormDialogProps {
    category?: Category;
    children: ReactNode;
}

export default function CategoryFormDialog({
    category,
    children,
}: CategoryFormDialogProps) {
    const [open, setOpen] = useState(false);
    const [isActive, setIsActive] = useState(category?.status ?? true);
    const [preview, setPreview] = useState<string | null>(
        category?.thumb_url ?? null,
    );
    const [removeImage, setRemoveImage] = useState(false);
    const fileInput = useRef<HTMLInputElement>(null);
    const isEditing = category !== undefined;

    useEffect(() => {
        return () => {
            if (preview?.startsWith("blob:")) {
                URL.revokeObjectURL(preview);
            }
        };
    }, [preview]);

    const updateOpen = (nextOpen: boolean) => {
        setOpen(nextOpen);

        if (nextOpen) {
            setIsActive(category?.status ?? true);
            setPreview(category?.thumb_url ?? null);
            setRemoveImage(false);
        }
    };

    const chooseImage = (event: ChangeEvent<HTMLInputElement>) => {
        const file = event.target.files?.[0];

        if (file) {
            setPreview(URL.createObjectURL(file));
            setRemoveImage(false);
        }
    };

    const clearImage = () => {
        if (fileInput.current) {
            fileInput.current.value = "";
        }

        setPreview(null);
        setRemoveImage(isEditing);
    };

    return (
        <Dialog open={open} onOpenChange={updateOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEditing ? "Edit category" : "New category"}
                    </DialogTitle>
                    <DialogDescription>
                        Categories group your products in the store.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...(isEditing ? update.form(category.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess={!isEditing}
                    disableWhileProcessing
                    className="grid gap-4"
                >
                    {({ errors, processing, progress }) => (
                        <>
                            <div className="flex items-center gap-4">
                                <div className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                                    {preview ? (
                                        <img
                                            src={preview}
                                            alt=""
                                            className="size-full object-cover"
                                        />
                                    ) : (
                                        <ImageIcon className="size-6 text-muted-foreground" />
                                    )}
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="image">
                                        Image{" "}
                                        <span className="font-normal text-muted-foreground">
                                            (JPG, PNG or WebP, up to 2 MB)
                                        </span>
                                    </Label>
                                    <div className="flex gap-2">
                                        <Input
                                            ref={fileInput}
                                            id="image"
                                            name="image"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            onChange={chooseImage}
                                        />
                                        {preview && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                title="Remove image"
                                                onClick={clearImage}
                                            >
                                                <X className="size-4" />
                                            </Button>
                                        )}
                                    </div>
                                    {progress && (
                                        <progress
                                            value={progress.percentage}
                                            max="100"
                                            className="h-1 w-full"
                                        />
                                    )}
                                    <InputError message={errors.image} />
                                </div>
                                <input
                                    type="hidden"
                                    name="remove_image"
                                    value={removeImage ? "1" : "0"}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={category?.name}
                                    placeholder="Drinks"
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">
                                    Description{" "}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Textarea
                                    id="description"
                                    name="description"
                                    defaultValue={category?.description ?? ""}
                                    rows={3}
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid grid-cols-2 items-end gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="sort_order">
                                        Sort order
                                    </Label>
                                    <Input
                                        id="sort_order"
                                        name="sort_order"
                                        type="number"
                                        min={0}
                                        defaultValue={category?.sort_order ?? 0}
                                    />
                                    <InputError message={errors.sort_order} />
                                </div>

                                <div className="flex items-center gap-2 pb-2">
                                    <Switch
                                        id="status"
                                        checked={isActive}
                                        onCheckedChange={setIsActive}
                                    />
                                    <Label htmlFor="status">
                                        {isActive ? "Visible" : "Hidden"}
                                    </Label>
                                    <input
                                        type="hidden"
                                        name="status"
                                        value={isActive ? "1" : "0"}
                                    />
                                </div>
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {isEditing
                                        ? "Save changes"
                                        : "Create category"}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
