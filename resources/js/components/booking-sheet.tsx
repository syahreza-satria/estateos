import { useForm } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import {
    Button,
    Checkbox,
    Field,
    Input,
    Notice,
    Select,
    Textarea,
} from '@/components/ui';
import { addDays, diffDays } from '@/lib/dates';
import { rupiah } from '@/lib/format';
import { gsap, reducedMotion, useGSAP } from '@/lib/motion';
import type { Source } from '@/lib/reservation';
import { availableRooms } from '@/routes';
import reservations from '@/routes/reservations';

export type SheetRoom = {
    id: number;
    number: string;
    type: string;
    rate: number;
};

export function BookingSheet({
    room,
    checkIn,
    checkOut,
    today,
    sources,
    onClose,
}: {
    /** Dikosongkan untuk "Booking baru": kamar dipilih dari yang kosong. */
    room?: SheetRoom;
    checkIn: string;
    checkOut: string;
    today: string;
    sources: Source[];
    onClose: () => void;
}) {
    const form = useForm({
        room_id: room ? String(room.id) : '',
        check_in: checkIn,
        check_out: checkOut,
        guest_name: '',
        guest_phone: '',
        source: 'walk_in',
        ota_ref: '',
        adults: '1',
        notes: '',
    });
    const { check_in: from, check_out: to } = form.data;
    const [free, setFree] = useState<SheetRoom[] | null>(null);
    const { setData } = form;
    const choosing = room === undefined;
    const validRange = from >= today && to > from;

    useEffect(() => {
        if (!choosing || !validRange) {
            return;
        }
        const request = new AbortController();

        fetch(
            availableRooms.url({ query: { check_in: from, check_out: to } }),
            {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            },
        )
            .then((response) => (response.ok ? response.json() : { rooms: [] }))
            .then(({ rooms }: { rooms: SheetRoom[] }) => {
                setFree(rooms);
                // Pertahankan pilihan bila masih kosong di tanggal baru.
                setData((data) => ({
                    ...data,
                    room_id: rooms.some((r) => String(r.id) === data.room_id)
                        ? data.room_id
                        : String(rooms[0]?.id ?? ''),
                }));
            })
            .catch(() => {});

        return () => request.abort();
    }, [choosing, validRange, from, to, setData]);

    const selected =
        room ?? free?.find((r) => String(r.id) === form.data.room_id);

    const [showNotes, setShowNotes] = useState(false);
    const firstRef = useRef<HTMLInputElement>(null);

    const overlayRef = useRef<HTMLDivElement>(null);
    const panelRef = useRef<HTMLFormElement>(null);

    // Dari kanan di layar lebar, dari bawah di HP.
    const offscreen = () =>
        window.matchMedia('(min-width: 640px)').matches ? { x: 48 } : { y: 48 };

    const { contextSafe } = useGSAP(() => {
        if (reducedMotion()) {
            return;
        }
        const timing = { duration: 0.25, ease: 'power2.out' };
        gsap.from(overlayRef.current, { opacity: 0, ...timing });
        gsap.from(panelRef.current, {
            ...offscreen(),
            ...timing,
            clearProps: 'transform',
        });
    });

    const close = contextSafe(() => {
        if (reducedMotion()) {
            onClose();

            return;
        }
        const timing = { duration: 0.18, ease: 'power2.in' };
        gsap.to(panelRef.current, { ...offscreen(), ...timing });
        gsap.to(overlayRef.current, {
            opacity: 0,
            ...timing,
            onComplete: onClose,
        });
    });

    const closeRef = useRef(close);
    useEffect(() => {
        closeRef.current = close;
    });

    useEffect(() => {
        firstRef.current?.focus({ preventScroll: true });
        const onKey = (e: KeyboardEvent) =>
            e.key === 'Escape' && closeRef.current();
        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const nights = Math.max(
        0,
        diffDays(form.data.check_in, form.data.check_out),
    );
    const isOta =
        sources.find((s) => s.value === form.data.source)?.ota ?? false;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(reservations.store.url(), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <div
            ref={overlayRef}
            className="fixed inset-0 z-40 flex items-end justify-center bg-ink/30 sm:items-stretch sm:justify-end"
            role="dialog"
            aria-modal="true"
            aria-labelledby="booking-title"
        >
            <form
                ref={panelRef}
                onSubmit={submit}
                className="max-h-[92dvh] w-full max-w-md space-y-4 overflow-y-auto rounded-t-3xl bg-white p-5 shadow-pop sm:max-h-none sm:rounded-none sm:rounded-l-3xl sm:p-6"
            >
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="booking-title" className="text-xl font-medium">
                            {room
                                ? `Booking kamar ${room.number}`
                                : 'Booking baru'}
                        </h2>
                        <p className="text-sm text-ink-soft">
                            {selected
                                ? `${selected.type} · ${rupiah(selected.rate)} per malam`
                                : 'Pilih tanggal, lalu kamar yang kosong.'}
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        aria-label="Tutup"
                        onClick={close}
                    >
                        <X aria-hidden="true" className="size-4" />
                    </Button>
                </div>

                <div className="grid grid-cols-2 gap-3">
                    <Field
                        label="Check-in"
                        htmlFor="check_in"
                        error={form.errors.check_in}
                    >
                        <Input
                            id="check_in"
                            ref={choosing ? firstRef : undefined}
                            type="date"
                            min={today}
                            required
                            value={form.data.check_in}
                            onChange={(e) =>
                                form.setData('check_in', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Check-out"
                        htmlFor="check_out"
                        error={form.errors.check_out}
                    >
                        <Input
                            id="check_out"
                            type="date"
                            min={addDays(form.data.check_in, 1)}
                            required
                            value={form.data.check_out}
                            onChange={(e) =>
                                form.setData('check_out', e.target.value)
                            }
                        />
                    </Field>
                </div>
                <p className="-mt-2 text-sm text-ink-soft">
                    {nights} malam
                    {selected && (
                        <>
                            {' '}
                            · total kamar{' '}
                            <strong>{rupiah(selected.rate * nights)}</strong>
                        </>
                    )}
                </p>
                {choosing && (
                    <Field label="Kamar" htmlFor="room_id">
                        <Select
                            id="room_id"
                            required
                            value={form.data.room_id}
                            onChange={(e) =>
                                form.setData('room_id', e.target.value)
                            }
                        >
                            {(!validRange || !free?.length) && (
                                <option value="">
                                    {!validRange
                                        ? 'Periksa tanggalnya'
                                        : free === null
                                          ? 'Mencari kamar…'
                                          : 'Tidak ada kamar kosong'}
                                </option>
                            )}
                            {validRange &&
                                free?.map((r) => (
                                    <option key={r.id} value={r.id}>
                                        {r.number} · {r.type} · {rupiah(r.rate)}
                                    </option>
                                ))}
                        </Select>
                    </Field>
                )}
                {form.errors.room_id && (
                    <Notice tone="danger" role="alert">
                        {form.errors.room_id}
                    </Notice>
                )}

                <Field
                    label="Nama tamu"
                    htmlFor="guest_name"
                    error={form.errors.guest_name}
                >
                    <Input
                        id="guest_name"
                        ref={choosing ? undefined : firstRef}
                        required
                        autoComplete="off"
                        value={form.data.guest_name}
                        onChange={(e) =>
                            form.setData('guest_name', e.target.value)
                        }
                    />
                </Field>
                <Field
                    label="Nomor HP"
                    htmlFor="guest_phone"
                    error={form.errors.guest_phone}
                >
                    <Input
                        id="guest_phone"
                        type="tel"
                        inputMode="tel"
                        autoComplete="off"
                        value={form.data.guest_phone}
                        onChange={(e) =>
                            form.setData('guest_phone', e.target.value)
                        }
                    />
                </Field>
                <div className="grid grid-cols-2 gap-3">
                    <Field
                        label="Sumber"
                        htmlFor="source"
                        error={form.errors.source}
                    >
                        <Select
                            id="source"
                            value={form.data.source}
                            onChange={(e) =>
                                form.setData('source', e.target.value)
                            }
                        >
                            {sources.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label}
                                </option>
                            ))}
                        </Select>
                    </Field>
                    <Field
                        label="Jumlah tamu"
                        htmlFor="adults"
                        error={form.errors.adults}
                    >
                        <Input
                            id="adults"
                            type="number"
                            inputMode="numeric"
                            min={1}
                            max={20}
                            required
                            value={form.data.adults}
                            onChange={(e) =>
                                form.setData('adults', e.target.value)
                            }
                        />
                    </Field>
                </div>
                {isOta && (
                    <Field
                        label="Nomor booking OTA"
                        htmlFor="ota_ref"
                        error={form.errors.ota_ref}
                    >
                        <Input
                            id="ota_ref"
                            required
                            autoComplete="off"
                            value={form.data.ota_ref}
                            onChange={(e) =>
                                form.setData('ota_ref', e.target.value)
                            }
                        />
                    </Field>
                )}
                {showNotes ? (
                    <Field
                        label="Catatan"
                        htmlFor="notes"
                        error={form.errors.notes}
                    >
                        <Textarea
                            id="notes"
                            value={form.data.notes}
                            onChange={(e) =>
                                form.setData('notes', e.target.value)
                            }
                        />
                    </Field>
                ) : (
                    <Checkbox
                        id="show-notes"
                        label="Tambah catatan"
                        checked={false}
                        onChange={() => setShowNotes(true)}
                    />
                )}

                <div className="flex gap-2 pt-1">
                    <Button
                        type="submit"
                        className="flex-1"
                        disabled={form.processing}
                    >
                        {form.processing ? 'Menyimpan…' : 'Simpan booking'}
                    </Button>
                    <Button variant="secondary" onClick={close}>
                        Batal
                    </Button>
                </div>
            </form>
        </div>
    );
}
