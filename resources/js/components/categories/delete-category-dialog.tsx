import { Form } from "@inertiajs/react";
import type { ReactNode } from "react";
import DeleteConfirmationDialog from "@/components/delete-confirmation-dialog";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { destroy } from "@/routes/categories";
import type { Category } from "./types";

interface DeleteCategoryDialogProps {
    category: Category;
    children: ReactNode;
}

export default function DeleteCategoryDialog({
    category,
    children,
}: DeleteCategoryDialogProps) {
    return (
        <DeleteConfirmationDialog
            trigger={children}
            title="Delete category"
            description={`"${category.name}" will be removed from your store.`}
        >
            {(disabled, onClose) => (
                <Form
                    {...destroy.form(category.id)}
                    options={{ preserveScroll: true }}
                    onSuccess={onClose}
                    className="contents"
                >
                    {({ processing, errors }) => (
                        <>
                            {errors.category && (
                                <p className="w-full text-sm text-destructive sm:order-first">
                                    {errors.category}
                                </p>
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                onClick={onClose}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing || disabled}
                            >
                                {processing && <Spinner className="mr-2" />}
                                Delete category
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </DeleteConfirmationDialog>
    );
}
