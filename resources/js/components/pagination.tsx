import { Link } from '@inertiajs/react';

export type Paginator<T> = {
    data: T[];
    prev_page_url: string | null;
    next_page_url: string | null;
    current_page: number;
    last_page: number;
};

export function Pagination({ page }: { page: Paginator<unknown> }) {
    if (page.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Halaman"
            className="flex items-center justify-between text-sm"
        >
            {page.prev_page_url ? (
                <Link
                    href={page.prev_page_url}
                    className="inline-flex min-h-11 items-center underline"
                >
                    Sebelumnya
                </Link>
            ) : (
                <span />
            )}
            <span className="text-ink-soft">
                Halaman {page.current_page} dari {page.last_page}
            </span>
            {page.next_page_url ? (
                <Link
                    href={page.next_page_url}
                    className="inline-flex min-h-11 items-center underline"
                >
                    Berikutnya
                </Link>
            ) : (
                <span />
            )}
        </nav>
    );
}
