import { Head, Link, router, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { FlashMessages } from '@/components/ui';
import { cn } from '@/lib/utils';
import { update as updateCurrentProperty } from '@/routes/current-property';
import { calendar, home, logout, today } from '@/routes';
import audit from '@/routes/audit';
import reports from '@/routes/reports';
import reservations from '@/routes/reservations';
import shifts from '@/routes/shifts';
import { password as accountPassword } from '@/routes/account';
import properties from '@/routes/properties';
import users from '@/routes/users';

type NavItem = {
    label: string;
    href: string;
    match: string;
    ownerOnly?: boolean;
};

export default function AppLayout({
    title,
    children,
    wide = false,
}: {
    title: string;
    children: ReactNode;
    wide?: boolean;
}) {
    const page = usePage();
    const { auth, properties: options, currentProperty, name } = page.props;
    const user = auth.user;
    const path = page.url.split('?')[0];

    const items: NavItem[] = [
        {
            label: 'Beranda',
            href: home.url(),
            match: '/',
            ownerOnly: true,
        },
        { label: 'Kalender', href: calendar.url(), match: '/calendar' },
        { label: 'Hari ini', href: today.url(), match: '/today' },
        {
            label: 'Reservasi',
            href: reservations.index.url(),
            match: '/reservations',
        },
        { label: 'Kas', href: shifts.index.url(), match: '/shifts' },
        {
            label: 'Laporan',
            href: reports.index.url(),
            match: '/reports',
            ownerOnly: true,
        },
        {
            label: 'Audit',
            href: audit.index.url(),
            match: '/audit',
            ownerOnly: true,
        },
        {
            label: 'Properti',
            href: properties.index.url(),
            match: '/properties',
        },
        {
            label: 'User',
            href: users.index.url(),
            match: '/users',
            ownerOnly: true,
        },
    ];
    const nav = items.filter((i) => !i.ownerOnly || user?.is_owner);
    const isActive = (i: NavItem) =>
        i.match === '/' ? path === '/' : path.startsWith(i.match);

    // Di HP: empat menu utama di bawah, sisanya di "Lainnya".
    const primary = user?.is_owner
        ? ['/', '/calendar', '/reservations', '/shifts']
        : ['/calendar', '/today', '/reservations', '/shifts'];
    const bottom = nav.filter((i) => primary.includes(i.match));
    const more = nav.filter((i) => !primary.includes(i.match));

    const switchProperty = (id: string) =>
        router.put(updateCurrentProperty.url(), { property_id: Number(id) });

    return (
        <>
            <Head title={title} />
            <div className="min-h-screen bg-stone-100 text-stone-900">
                <header className="sticky top-0 z-20 border-b border-stone-200 bg-white">
                    <div className="mx-auto flex max-w-6xl items-center gap-3 px-4 py-2">
                        <Link
                            href={home()}
                            className="text-lg font-semibold tracking-tight text-emerald-900"
                        >
                            {name}
                        </Link>

                        <nav
                            aria-label="Menu utama"
                            className="ml-4 hidden gap-1 md:flex"
                        >
                            {nav.map((i) => (
                                <Link
                                    key={i.href}
                                    href={i.href}
                                    aria-current={
                                        isActive(i) ? 'page' : undefined
                                    }
                                    className={cn(
                                        'rounded-lg px-3 py-2 text-sm font-medium',
                                        isActive(i)
                                            ? 'bg-emerald-50 text-emerald-900'
                                            : 'text-stone-700 hover:bg-stone-100',
                                    )}
                                >
                                    {i.label}
                                </Link>
                            ))}
                        </nav>

                        <div className="ml-auto flex items-center gap-2">
                            {options.length > 0 && (
                                <select
                                    aria-label="Properti aktif"
                                    value={currentProperty?.id ?? ''}
                                    onChange={(e) =>
                                        switchProperty(e.target.value)
                                    }
                                    className="min-h-11 max-w-44 rounded-lg border border-stone-300 bg-white px-2 text-sm"
                                >
                                    {options.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </select>
                            )}
                            <details className="relative">
                                <summary className="flex min-h-11 cursor-pointer list-none items-center rounded-lg px-3 text-sm font-medium text-stone-700 hover:bg-stone-100">
                                    {user?.name}
                                </summary>
                                <div className="absolute right-0 mt-1 w-56 rounded-lg border border-stone-200 bg-white p-1 shadow-lg">
                                    <p className="px-3 py-2 text-xs text-stone-500">
                                        {user?.email} · {user?.role}
                                    </p>
                                    <Link
                                        href={accountPassword()}
                                        className="block rounded-md px-3 py-2.5 text-sm hover:bg-stone-100"
                                    >
                                        Ganti kata sandi
                                    </Link>
                                    <button
                                        type="button"
                                        onClick={() =>
                                            router.post(logout.url())
                                        }
                                        className="block w-full cursor-pointer rounded-md px-3 py-2.5 text-left text-sm hover:bg-stone-100"
                                    >
                                        Keluar
                                    </button>
                                </div>
                            </details>
                        </div>
                    </div>
                </header>

                <main
                    className={cn(
                        'mx-auto space-y-4 px-4 pt-6 pb-28 md:pb-10',
                        wide ? 'max-w-none' : 'max-w-6xl',
                    )}
                >
                    <FlashMessages />
                    {children}
                </main>

                <nav
                    aria-label="Menu utama"
                    className="fixed inset-x-0 bottom-0 z-20 flex border-t border-stone-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden"
                >
                    {bottom.map((i) => (
                        <Link
                            key={i.href}
                            href={i.href}
                            aria-current={isActive(i) ? 'page' : undefined}
                            className={cn(
                                'flex min-h-14 flex-1 items-center justify-center px-1 text-center text-xs font-medium',
                                isActive(i)
                                    ? 'text-emerald-900'
                                    : 'text-stone-600',
                            )}
                        >
                            {i.label}
                        </Link>
                    ))}
                    {more.length > 0 && (
                        <details key={path} className="relative flex-1">
                            <summary
                                className={cn(
                                    'flex min-h-14 cursor-pointer list-none items-center justify-center text-xs font-medium',
                                    more.some(isActive)
                                        ? 'text-emerald-900'
                                        : 'text-stone-600',
                                )}
                            >
                                Lainnya
                            </summary>
                            <div className="absolute right-2 bottom-full mb-2 w-44 rounded-xl border border-stone-200 bg-white p-1 shadow-lg">
                                {more.map((i) => (
                                    <Link
                                        key={i.href}
                                        href={i.href}
                                        aria-current={
                                            isActive(i) ? 'page' : undefined
                                        }
                                        className={cn(
                                            'block rounded-md px-3 py-3 text-sm',
                                            isActive(i)
                                                ? 'bg-emerald-50 text-emerald-900'
                                                : 'text-stone-700 hover:bg-stone-100',
                                        )}
                                    >
                                        {i.label}
                                    </Link>
                                ))}
                            </div>
                        </details>
                    )}
                </nav>
            </div>
        </>
    );
}
