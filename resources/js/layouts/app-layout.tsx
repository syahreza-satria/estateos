import { Head, Link, router, usePage } from '@inertiajs/react';
import { revealDetails, useEntrance } from '@/lib/motion';
import {
    BarChart3,
    BedDouble,
    Building2,
    CalendarDays,
    ChevronsUpDown,
    ClipboardList,
    Contact,
    HandCoins,
    History,
    House,
    KeyRound,
    LogOut,
    Menu,
    Plus,
    ReceiptText,
    Search,
    Sun,
    Users,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { Brand } from '@/components/brand';
import { BookingSheet } from '@/components/booking-sheet';
import { Badge, Button, LinkButton, Select } from '@/components/ui';
import { addDays } from '@/lib/dates';
import { rupiah } from '@/lib/format';
import { cn } from '@/lib/utils';
import { calendar, home, logout, receipts, receivables, today } from '@/routes';
import { password as accountPassword } from '@/routes/account';
import audit from '@/routes/audit';
import { update as updateCurrentProperty } from '@/routes/current-property';
import guests from '@/routes/guests';
import properties from '@/routes/properties';
import reports from '@/routes/reports';
import reservations from '@/routes/reservations';
import roomBoard from '@/routes/room-board';
import shifts from '@/routes/shifts';
import users from '@/routes/users';

type SharedDesk = ReturnType<typeof usePage>['props']['desk'];

type NavItem = {
    label: string;
    href: string;
    match: string;
    icon: LucideIcon;
    ownerOnly?: boolean;
};

const menu: { group: string; items: NavItem[] }[] = [
    {
        group: 'Meja depan',
        items: [
            {
                label: 'Kalender',
                href: calendar.url(),
                match: '/calendar',
                icon: CalendarDays,
            },
            {
                label: 'Hari ini',
                href: today.url(),
                match: '/today',
                icon: Sun,
            },
            {
                label: 'Reservasi',
                href: reservations.index.url(),
                match: '/reservations',
                icon: ClipboardList,
            },
            {
                label: 'Status kamar',
                href: roomBoard.index.url(),
                match: '/room-board',
                icon: BedDouble,
            },
            {
                label: 'Tamu',
                href: guests.index.url(),
                match: '/guests',
                icon: Contact,
            },
        ],
    },
    {
        group: 'Keuangan',
        items: [
            {
                label: 'Kas',
                href: shifts.index.url(),
                match: '/shifts',
                icon: Wallet,
            },
            {
                label: 'Kuitansi',
                href: receipts.url(),
                match: '/receipts',
                icon: ReceiptText,
            },
            {
                label: 'Piutang',
                href: receivables.url(),
                match: '/receivables',
                icon: HandCoins,
            },
        ],
    },
    {
        group: 'Pantauan',
        items: [
            {
                label: 'Beranda',
                href: home.url(),
                match: '/',
                icon: House,
                ownerOnly: true,
            },
            {
                label: 'Laporan',
                href: reports.index.url(),
                match: '/reports',
                icon: BarChart3,
                ownerOnly: true,
            },
            {
                label: 'Audit',
                href: audit.index.url(),
                match: '/audit',
                icon: History,
                ownerOnly: true,
            },
        ],
    },
    {
        group: 'Pengaturan',
        items: [
            {
                label: 'Properti',
                href: properties.index.url(),
                match: '/properties',
                icon: Building2,
            },
            {
                label: 'User',
                href: users.index.url(),
                match: '/users',
                icon: Users,
                ownerOnly: true,
            },
        ],
    },
];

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
    const content = useEntrance<HTMLElement>();
    const desk = page.props.desk;
    const [booking, setBooking] = useState(false);

    // Owner memantau lebih dulu; resepsionis bekerja di meja depan.
    const order = user?.is_owner ? [2, 0, 1, 3] : [0, 1, 2, 3];
    const groups = order
        .map((n) => ({
            ...menu[n],
            items: menu[n].items.filter((i) => !i.ownerOnly || user?.is_owner),
        }))
        .filter((g) => g.items.length > 0);
    const all = groups.flatMap((g) => g.items);
    const isActive = (i: NavItem) =>
        i.match === '/' ? path === '/' : path.startsWith(i.match);

    // Di HP: empat menu utama di bawah, sisanya di "Lainnya".
    const primary = user?.is_owner
        ? ['/', '/calendar', '/reservations', '/shifts']
        : ['/calendar', '/today', '/reservations', '/shifts'];
    const bottom = primary.flatMap((m) => all.filter((i) => i.match === m));
    const more = all.filter((i) => !primary.includes(i.match));

    const picker = options.length > 0 && (
        <Select
            aria-label="Properti aktif"
            value={currentProperty?.id ?? ''}
            onChange={(e) =>
                router.put(updateCurrentProperty.url(), {
                    property_id: Number(e.target.value),
                })
            }
        >
            {options.map((p) => (
                <option key={p.id} value={p.id}>
                    {p.name}
                </option>
            ))}
        </Select>
    );

    const account = (
        <>
            <p className="px-3 py-2 text-xs break-all text-ink-faint">
                {user?.email} · {user?.role}
            </p>
            <Link
                href={accountPassword()}
                className="flex items-center gap-2 rounded-lg px-3 py-2.5 text-sm hover:bg-line-soft"
            >
                <KeyRound aria-hidden="true" className="size-4" />
                Ganti kata sandi
            </Link>
            <button
                type="button"
                onClick={() => router.post(logout.url())}
                className="flex w-full cursor-pointer items-center gap-2 rounded-lg px-3 py-2.5 text-left text-sm hover:bg-line-soft"
            >
                <LogOut aria-hidden="true" className="size-4" />
                Keluar
            </button>
        </>
    );

    return (
        <>
            <Head title={title} />
            <div className="min-h-screen lg:pl-60">
                <aside className="fixed inset-y-0 left-0 z-20 hidden w-60 flex-col border-r border-line bg-white lg:flex">
                    <Link href={home()} className="px-5 py-4">
                        <Brand name={name} />
                    </Link>
                    <div className="px-3">{picker}</div>
                    {desk && (
                        <div className="mt-3 grid gap-2 px-3">
                            <Button
                                className="w-full"
                                onClick={() => setBooking(true)}
                            >
                                <Plus aria-hidden="true" className="size-4" />
                                Booking baru
                            </Button>
                            <LinkButton
                                variant="secondary"
                                className="w-full"
                                href={guests.index()}
                            >
                                <Search aria-hidden="true" className="size-4" />
                                Cari tamu
                            </LinkButton>
                        </div>
                    )}

                    <nav
                        aria-label="Menu utama"
                        className="mt-2 flex-1 overflow-y-auto px-3 pb-3"
                    >
                        {groups.map((g) => (
                            <div key={g.group} className="mt-4">
                                <p className="px-3 pb-1 text-xs font-medium text-ink-faint">
                                    {g.group}
                                </p>
                                <ul className="space-y-0.5">
                                    {g.items.map((i) => (
                                        <li key={i.href}>
                                            <Link
                                                href={i.href}
                                                aria-current={
                                                    isActive(i)
                                                        ? 'page'
                                                        : undefined
                                                }
                                                className={cn(
                                                    'flex min-h-10 items-center gap-3 rounded-full px-3 text-sm font-medium transition-colors',
                                                    isActive(i)
                                                        ? 'bg-ink text-white'
                                                        : 'text-ink-soft hover:bg-line-soft hover:text-ink',
                                                )}
                                            >
                                                <i.icon
                                                    aria-hidden="true"
                                                    className="size-[1.125rem]"
                                                />
                                                {i.label}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                        {desk && <DeskCard desk={desk} />}
                    </nav>

                    <details
                        key={path}
                        onToggle={revealDetails}
                        className="relative border-t border-line p-3"
                    >
                        <summary className="flex min-h-11 cursor-pointer list-none items-center gap-3 rounded-xl px-2 hover:bg-line-soft">
                            <Initial name={user?.name} />
                            <span className="min-w-0 flex-1 truncate text-sm font-medium">
                                {user?.name}
                            </span>
                            <ChevronsUpDown
                                aria-hidden="true"
                                className="size-4 text-ink-faint"
                            />
                        </summary>
                        <div className="absolute inset-x-3 bottom-full mb-1 rounded-xl border border-line bg-white p-1 shadow-pop">
                            {account}
                        </div>
                    </details>
                </aside>

                <header className="sticky top-0 z-20 flex items-center gap-3 border-b border-line bg-white px-3 py-2 lg:hidden">
                    <Link href={home()}>
                        <Brand name={name} compact />
                    </Link>
                    <div className="ml-auto max-w-52 min-w-0 flex-1">
                        {picker}
                    </div>
                    <details
                        key={path}
                        onToggle={revealDetails}
                        className="relative"
                    >
                        <summary
                            aria-label={`Akun ${user?.name ?? ''}`}
                            className="flex size-11 cursor-pointer list-none items-center justify-center"
                        >
                            <Initial name={user?.name} />
                        </summary>
                        <div className="absolute right-0 mt-1 w-60 rounded-xl border border-line bg-white p-1 shadow-pop">
                            <p className="px-3 pt-2 text-sm font-medium">
                                {user?.name}
                            </p>
                            {account}
                        </div>
                    </details>
                </header>

                <main
                    ref={content}
                    className={cn(
                        'mx-auto space-y-5 px-4 pt-5 pb-28 lg:px-8 lg:pt-7 lg:pb-10',
                        wide ? 'max-w-none' : 'max-w-[78rem]',
                    )}
                >
                    {children}
                </main>

                <nav
                    aria-label="Menu utama"
                    className="fixed inset-x-0 bottom-0 z-20 flex border-t border-line bg-white pb-[env(safe-area-inset-bottom)] lg:hidden"
                >
                    {bottom.map((i) => (
                        <Link
                            key={i.href}
                            href={i.href}
                            aria-current={isActive(i) ? 'page' : undefined}
                            className="flex-1"
                        >
                            <Tab
                                icon={i.icon}
                                label={i.label}
                                active={isActive(i)}
                            />
                        </Link>
                    ))}
                    {more.length > 0 && (
                        <details
                            key={path}
                            onToggle={revealDetails}
                            className="relative flex-1"
                        >
                            <summary className="cursor-pointer list-none">
                                <Tab
                                    icon={Menu}
                                    label="Lainnya"
                                    active={more.some(isActive)}
                                />
                            </summary>
                            <div className="absolute right-2 bottom-full mb-2 max-h-[70dvh] w-52 overflow-y-auto rounded-xl border border-line bg-white p-1 shadow-pop">
                                {desk && (
                                    <Button
                                        className="mb-1 w-full"
                                        onClick={() => setBooking(true)}
                                    >
                                        <Plus
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                        Booking baru
                                    </Button>
                                )}
                                {more.map((i) => (
                                    <Link
                                        key={i.href}
                                        href={i.href}
                                        aria-current={
                                            isActive(i) ? 'page' : undefined
                                        }
                                        className={cn(
                                            'flex min-h-11 items-center gap-3 rounded-lg px-3 text-sm',
                                            isActive(i)
                                                ? 'bg-ink text-white'
                                                : 'hover:bg-line-soft',
                                        )}
                                    >
                                        <i.icon
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                        {i.label}
                                    </Link>
                                ))}
                            </div>
                        </details>
                    )}
                </nav>
            </div>

            {booking && desk && (
                <BookingSheet
                    checkIn={desk.today}
                    checkOut={addDays(desk.today, 1)}
                    today={desk.today}
                    sources={desk.sources}
                    onClose={() => setBooking(false)}
                />
            )}
        </>
    );
}

function DeskCard({ desk }: { desk: NonNullable<SharedDesk> }) {
    const rows = [
        {
            label: 'Check-in belum',
            value: desk.check_ins,
            href: today.url(),
        },
        {
            label: 'Check-out belum',
            value: desk.check_outs,
            href: today.url(),
        },
        {
            label: 'Kamar kosong malam ini',
            value: desk.empty_rooms,
            href: roomBoard.index.url(),
        },
    ];

    return (
        <section
            aria-label="Ringkasan hari ini"
            className="mt-5 rounded-2xl border border-line bg-surface p-2 text-sm"
        >
            <Link
                href={shifts.index()}
                className="block rounded-xl px-2 py-1.5 hover:bg-line-soft"
            >
                <Badge tone={desk.shift_open ? 'green' : 'amber'}>
                    {desk.shift_open ? 'Shift terbuka' : 'Shift belum dibuka'}
                </Badge>
                {desk.drawer !== null && (
                    <span className="mt-1 block text-ink-soft">
                        Laci{' '}
                        <strong className="text-ink">
                            {rupiah(desk.drawer)}
                        </strong>
                    </span>
                )}
            </Link>
            <ul className="mt-1">
                {rows.map((row) => (
                    <li key={row.label}>
                        <Link
                            href={row.href}
                            className="flex min-h-8 items-center justify-between gap-2 rounded-lg px-2 text-ink-soft hover:bg-line-soft hover:text-ink"
                        >
                            {row.label}
                            <strong className="text-ink">{row.value}</strong>
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}

function Initial({ name }: { name?: string }) {
    return (
        <span
            aria-hidden="true"
            className="flex size-8 shrink-0 items-center justify-center rounded-full bg-peri text-sm font-semibold text-peri-ink"
        >
            {name?.charAt(0).toUpperCase()}
        </span>
    );
}

function Tab({
    icon: Icon,
    label,
    active,
}: {
    icon: LucideIcon;
    label: string;
    active: boolean;
}) {
    return (
        <span
            className={cn(
                'flex min-h-14 flex-col items-center justify-center gap-0.5 text-[0.6875rem] font-medium',
                active ? 'text-ink' : 'text-ink-faint',
            )}
        >
            <span
                className={cn(
                    'flex h-6 w-12 items-center justify-center rounded-full',
                    active && 'bg-ink text-white',
                )}
            >
                <Icon aria-hidden="true" className="size-4" />
            </span>
            {label}
        </span>
    );
}
