import { Link, usePage } from '@inertiajs/react';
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
    'block min-h-11 w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-base text-stone-900 shadow-xs placeholder:text-stone-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/30 focus:outline-none disabled:bg-stone-100 disabled:text-stone-500';

type ButtonVariant = 'primary' | 'secondary' | 'danger' | 'ghost';

const buttonStyles: Record<ButtonVariant, string> = {
    primary: 'bg-emerald-800 text-white hover:bg-emerald-900',
    secondary:
        'border border-stone-300 bg-white text-stone-800 hover:bg-stone-50',
    danger: 'bg-red-700 text-white hover:bg-red-800',
    ghost: 'text-stone-700 hover:bg-stone-100',
};

const buttonBase =
    'inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition-colors focus-visible:ring-2 focus-visible:ring-emerald-700/40 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50';

export function Button({
    variant = 'primary',
    className,
    ...props
}: ButtonHTMLAttributes<HTMLButtonElement> & { variant?: ButtonVariant }) {
    return (
        <button
            type="button"
            className={cn(buttonBase, buttonStyles[variant], className)}
            {...props}
        />
    );
}

export function LinkButton({
    variant = 'primary',
    className,
    href,
    children,
}: {
    variant?: ButtonVariant;
    className?: string;
    href: Parameters<typeof Link>[0]['href'];
    children: ReactNode;
}) {
    return (
        <Link
            href={href}
            className={cn(buttonBase, buttonStyles[variant], className)}
        >
            {children}
        </Link>
    );
}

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
                className="block text-sm font-medium text-stone-800"
            >
                {label}
            </label>
            {children}
            {hint && !error && <p className="text-sm text-stone-500">{hint}</p>}
            {error && (
                <p role="alert" className="text-sm text-red-700">
                    {error}
                </p>
            )}
        </div>
    );
}

export function Input({ className, ...props }: ComponentProps<'input'>) {
    return <input className={cn(control, className)} {...props} />;
}

export function Select({
    className,
    children,
    ...props
}: SelectHTMLAttributes<HTMLSelectElement>) {
    return (
        <select className={cn(control, className)} {...props}>
            {children}
        </select>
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
                className="mt-0.5 size-5 rounded border-stone-400 text-emerald-800 focus:ring-emerald-700/40"
                {...props}
            />
            <label htmlFor={id} className="text-sm text-stone-800">
                {label}
                {hint && <span className="block text-stone-500">{hint}</span>}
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
                'rounded-xl border border-stone-200 bg-white p-4 shadow-xs sm:p-6',
                className,
            )}
        >
            {children}
        </div>
    );
}

const badgeTones = {
    green: 'bg-emerald-100 text-emerald-900',
    amber: 'bg-amber-100 text-amber-900',
    red: 'bg-red-100 text-red-900',
    stone: 'bg-stone-200 text-stone-800',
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
                'inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium',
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
    description?: string;
    actions?: ReactNode;
}) {
    return (
        <div className="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 className="text-2xl font-semibold text-stone-900">
                    {title}
                </h1>
                {description && (
                    <p className="mt-1 text-stone-600">{description}</p>
                )}
            </div>
            {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
        </div>
    );
}

export function FlashMessages() {
    const { flash } = usePage().props;

    if (!flash?.success && !flash?.error) {
        return null;
    }

    return (
        <div className="space-y-2" aria-live="polite">
            {flash.success && (
                <p
                    role="status"
                    className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
                >
                    {flash.success}
                </p>
            )}
            {flash.error && (
                <p
                    role="alert"
                    className="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900"
                >
                    {flash.error}
                </p>
            )}
        </div>
    );
}
