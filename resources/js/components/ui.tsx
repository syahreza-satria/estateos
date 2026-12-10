import { Link, usePage } from '@inertiajs/react';
import { AlertCircle, CheckCircle2, ChevronDown } from 'lucide-react';
import type {
    ButtonHTMLAttributes,
    ComponentProps,
    InputHTMLAttributes,
    ReactNode,
    SelectHTMLAttributes,
    TextareaHTMLAttributes,
} from 'react';
import { cn } from '@/lib/utils';

const control =
    'block min-h-11 w-full rounded-lg border border-line-strong bg-white px-3 py-2 text-base text-ink placeholder:text-ink-faint focus:border-action focus:ring-3 focus:ring-action/15 focus:outline-none disabled:bg-line-soft disabled:text-ink-faint lg:min-h-10 lg:text-sm';

type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'ghost';
type ButtonSize = 'md' | 'sm';

const buttonStyles: Record<ButtonVariant, string> = {
    primary: 'bg-ink text-white hover:bg-charcoal active:bg-charcoal',
    secondary: 'border border-line-strong bg-white text-ink hover:bg-line-soft',
    danger: 'text-danger hover:bg-coral/50',
    ghost: 'text-ink-soft hover:bg-line-soft hover:text-ink',
};

const buttonSizes: Record<ButtonSize, string> = {
    md: 'min-h-11 px-5 lg:min-h-10',
    sm: 'min-h-9 px-3.5',
};

export function buttonClass(
    variant: ButtonVariant = 'primary',
    size: ButtonSize = 'md',
    className?: string,
) {
    return cn(
        'inline-flex cursor-pointer items-center justify-center gap-2 rounded-full text-sm font-medium whitespace-nowrap transition-colors disabled:cursor-not-allowed disabled:border-transparent disabled:bg-line disabled:text-ink-faint',
        buttonSizes[size],
        buttonStyles[variant],
        className,
    );
}

export function Button({
    variant = 'primary',
    size = 'md',
    className,
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: ButtonVariant;
    size?: ButtonSize;
}) {
    return (
        <button
            type="button"
            className={buttonClass(variant, size, className)}
            {...props}
        />
    );
}

export function LinkButton({
    variant = 'primary',
    size = 'md',
    className,
    href,
    children,
}: {
    variant?: ButtonVariant;
    size?: ButtonSize;
    className?: string;
    href: Parameters<typeof Link>[0]['href'];
    children: ReactNode;
}) {
    return (
        <Link href={href} className={buttonClass(variant, size, className)}>
            {children}
        </Link>
    );
}

export const textLink =
    'font-medium text-action underline decoration-action/30 hover:decoration-action';

export function Field({
    label,
    error,
    hint,
    htmlFor,
    children,
}: {
    label: string;
    error?: string;
    hint?: string;
    htmlFor: string;
    children: ReactNode;
}) {
    return (
        <div className="space-y-1.5">
            <label
                htmlFor={htmlFor}
                className="block text-sm font-medium text-ink"
            >
                {label}
            </label>
            {children}
            {hint && !error && <p className="text-sm text-ink-faint">{hint}</p>}
            {error && (
                <p role="alert" className="text-sm font-medium text-danger">
                    {error}
                </p>
            )}
        </div>
    );
}

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return (
        <input
            className={cn(
                control,
                'file:mr-3 file:rounded-full file:border-0 file:bg-line-soft file:px-3 file:py-1 file:text-sm file:font-medium',
                className,
            )}
            {...props}
        />
    );
}

export function Select({
    className,
    children,
    ...props
}: SelectHTMLAttributes<HTMLSelectElement>) {
    return (
        <span className={cn('relative block', className)}>
            <select
                className={cn(control, 'cursor-pointer appearance-none pr-9')}
                {...props}
            >
                {children}
            </select>
            <ChevronDown
                aria-hidden="true"
                className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-ink-faint"
            />
        </span>
    );
}

export function Textarea({
    className,
    ...props
}: TextareaHTMLAttributes<HTMLTextAreaElement>) {
    return <textarea className={cn(control, className)} rows={3} {...props} />;
}

export function Checkbox({
    label,
    hint,
    id,
    ...props
}: Omit<InputHTMLAttributes<HTMLInputElement>, 'type'> & {
    label: string;
    hint?: string;
    id: string;
}) {
    return (
        <div className="flex min-h-11 items-start gap-3 py-1.5">
            <input
                id={id}
                type="checkbox"
                className="mt-0.5 size-5 cursor-pointer rounded"
                {...props}
            />
            <label htmlFor={id} className="cursor-pointer text-sm text-ink">
                {label}
                {hint && <span className="block text-ink-faint">{hint}</span>}
            </label>
        </div>
    );
}

export function Card({
    className,
    children,
}: {
    className?: string;
    children: ReactNode;
}) {
    return (
        <div
            className={cn(
                'rounded-2xl border border-line bg-white p-4 sm:p-5',
                className,
            )}
        >
            {children}
        </div>
    );
}

/** Wadah berjudul. Isi tidak diberi padding agar daftar dan tabel bisa menempel tepi. */
export function Panel({
    id,
    title,
    actions,
    className,
    children,
}: {
    id?: string;
    title: string;
    actions?: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            aria-labelledby={id}
            className={cn(
                'overflow-hidden rounded-2xl border border-line bg-white',
                className,
            )}
        >
            <div className="flex min-h-14 flex-wrap items-center justify-between gap-2 border-b border-line-soft px-4 py-2 sm:px-5">
                <h2 id={id} className="text-base font-semibold">
                    {title}
                </h2>
                {actions}
            </div>
            {children}
        </section>
    );
}

export function Empty({ children }: { children: ReactNode }) {
    return (
        <p className="px-4 py-6 text-sm text-ink-faint sm:px-5">{children}</p>
    );
}

const noticeTones = {
    attention: 'bg-lemon-soft text-lemon-ink',
    success: 'bg-mint text-mint-ink',
    danger: 'bg-coral text-coral-ink',
} as const;

export function Notice({
    tone = 'attention',
    role,
    className,
    children,
}: {
    tone?: keyof typeof noticeTones;
    role?: 'alert' | 'status';
    className?: string;
    children: ReactNode;
}) {
    return (
        <div
            role={role}
            className={cn(
                'rounded-xl px-4 py-3 text-sm',
                noticeTones[tone],
                className,
            )}
        >
            {children}
        </div>
    );
}

const badgeTones = {
    green: 'bg-mint text-mint-ink',
    amber: 'bg-lemon-soft text-lemon-ink',
    red: 'bg-coral text-coral-ink',
    stone: 'bg-mist text-mist-ink',
    blue: 'bg-peri text-peri-ink',
    teal: 'bg-teal text-teal-ink',
} as const;

export function Badge({
    tone = 'stone',
    children,
}: {
    tone?: keyof typeof badgeTones;
    children: ReactNode;
}) {
    return (
        <span
            className={cn(
                'inline-flex rounded-full px-2.5 py-1 text-xs leading-none font-semibold',
                badgeTones[tone],
            )}
        >
            {children}
        </span>
    );
}

export function PageHeader({
    title,
    description,
    actions,
}: {
    title: string;
    description?: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <div className="flex flex-wrap items-end justify-between gap-3">
            <div className="min-w-0">
                <h1 className="text-2xl font-medium tracking-[-0.02em] lg:text-[1.75rem]">
                    {title}
                </h1>
                {description && (
                    <div className="mt-1 flex flex-wrap items-center gap-2 text-sm text-ink-soft">
                        {description}
                    </div>
                )}
            </div>
            {actions && (
                <div className="flex flex-wrap items-center gap-2">
                    {actions}
                </div>
            )}
        </div>
    );
}

export const table = {
    wrap: 'overflow-x-auto rounded-2xl border border-line bg-white',
    table: 'w-full text-left text-sm',
    head: 'border-b border-line bg-surface text-ink-faint',
    th: 'px-4 py-2.5 text-xs font-semibold whitespace-nowrap',
    body: 'divide-y divide-line-soft',
    td: 'px-4 py-3',
} as const;

export function FlashMessages() {
    const { flash } = usePage().props;

    if (!flash?.success && !flash?.error) {
        return null;
    }

    return (
        <div className="space-y-2" aria-live="polite">
            {flash.success && (
                <Notice tone="success" role="status" className="flex gap-2">
                    <CheckCircle2
                        aria-hidden="true"
                        className="size-5 shrink-0"
                    />
                    {flash.success}
                </Notice>
            )}
            {flash.error && (
                <Notice tone="danger" role="alert" className="flex gap-2">
                    <AlertCircle
                        aria-hidden="true"
                        className="size-5 shrink-0"
                    />
                    {flash.error}
                </Notice>
            )}
        </div>
    );
}
