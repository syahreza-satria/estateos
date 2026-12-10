import { cn } from '@/lib/utils';

/** Tanda merek: satu catatan tempel kuning. Kuning hanya untuk merek dan hal yang butuh perhatian. */
export function Brand({
    name,
    className,
    compact = false,
}: {
    name: string;
    className?: string;
    compact?: boolean;
}) {
    return (
        <span className={cn('inline-flex items-center gap-2.5', className)}>
            <span
                aria-hidden="true"
                className="flex size-8 -rotate-3 items-center justify-center rounded-[5px] bg-brand text-base font-semibold shadow-note"
            >
                E
            </span>
            <span
                className={cn(
                    'text-base font-semibold tracking-[-0.02em]',
                    compact && 'sr-only sm:not-sr-only',
                )}
            >
                {name}
            </span>
        </span>
    );
}
