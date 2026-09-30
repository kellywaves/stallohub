import { router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    Pagination,
    PaginationContent,
    PaginationEllipsis,
    PaginationItem,
    PaginationLink,
    PaginationNext,
    PaginationPrevious,
} from '@/components/ui/pagination';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface PaginatedPaginationProps {
    links: PaginationLink[];
    currentPage?: number;
    lastPage?: number;
}

export default function PaginatedPagination({
    links,
    currentPage,
    lastPage,
}: PaginatedPaginationProps) {
    if (links.length <= 1) {
        return null;
    }

    const handlePageClick = (url: string | null) => {
        if (!url) {
            return;
        }

        router.get(
            url,
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const previousLink = links[0];
    const nextLink = links[links.length - 1];
    const pageLinks = links.slice(1, -1);

    // Find current page from active link if not provided
    const activePage =
        currentPage || pageLinks.findIndex((link) => link.active) + 1;
    const totalPages = lastPage || pageLinks.length;

    return (
        <>
            {/* Mobile Pagination - Simple Previous/Next with page indicator */}
            <div className="flex items-center justify-between gap-2 md:hidden">
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handlePageClick(previousLink?.url)}
                    disabled={!previousLink?.url}
                    className="flex items-center gap-1"
                >
                    <ChevronLeft className="size-4" />
                    <span className="sr-only sm:not-sr-only">Prev</span>
                </Button>

                <span className="text-sm text-muted-foreground">
                    Page {activePage} of {totalPages}
                </span>

                <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handlePageClick(nextLink?.url)}
                    disabled={!nextLink?.url}
                    className="flex items-center gap-1"
                >
                    <span className="sr-only sm:not-sr-only">Next</span>
                    <ChevronRight className="size-4" />
                </Button>
            </div>

            {/* Desktop Pagination - Full pagination with page numbers */}
            <Pagination className="hidden md:flex">
                <PaginationContent>
                    {previousLink?.url && (
                        <PaginationItem>
                            <PaginationPrevious
                                onClick={() =>
                                    handlePageClick(previousLink.url)
                                }
                                className="cursor-pointer"
                            />
                        </PaginationItem>
                    )}

                    {pageLinks.map((link, index) => {
                        // Laravel sends "..." as the label for ellipsis links
                        if (
                            link.label === '...' ||
                            (link.url === null && link.label.trim() === '')
                        ) {
                            return (
                                <PaginationItem key={`ellipsis-${index}`}>
                                    <PaginationEllipsis />
                                </PaginationItem>
                            );
                        }

                        return (
                            <PaginationItem key={`page-${index}-${link.label}`}>
                                <PaginationLink
                                    onClick={() => handlePageClick(link.url)}
                                    isActive={link.active}
                                    className={
                                        link.url
                                            ? 'cursor-pointer'
                                            : 'pointer-events-none cursor-default'
                                    }
                                >
                                    {link.label}
                                </PaginationLink>
                            </PaginationItem>
                        );
                    })}

                    {nextLink?.url && (
                        <PaginationItem>
                            <PaginationNext
                                onClick={() => handlePageClick(nextLink.url)}
                                className="cursor-pointer"
                            />
                        </PaginationItem>
                    )}
                </PaginationContent>
            </Pagination>
        </>
    );
}
