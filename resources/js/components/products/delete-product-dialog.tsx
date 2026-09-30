import { Form } from "@inertiajs/react";
import type { ReactNode } from "react";
import DeleteConfirmationDialog from "@/components/delete-confirmation-dialog";
import { Button } from "@/components/ui/button";
import { Spinner } from "@/components/ui/spinner";
import { destroy } from "@/routes/products";

interface DeleteProductDialogProps {
    productId: string;
    productName: string;
    children: ReactNode;
}

export default function DeleteProductDialog({
    productId,
    productName,
    children,
}: DeleteProductDialogProps) {
    return (
        <DeleteConfirmationDialog
            trigger={children}
            title="Delete product"
            description={`"${productName}" will be removed from your store. Its stock history is kept.`}
        >
            {(disabled, onClose) => (
                <Form
                    {...destroy.form(productId)}
                    onSuccess={onClose}
                    className="contents"
                >
                    {({ processing }) => (
                        <>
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
                                Delete product
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </DeleteConfirmationDialog>
    );
}
