import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Card, Field, Input, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import { update } from '@/routes/user-password';

export default function AccountPassword() {
    const form = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(update.url(), {
            preserveScroll: true,
            errorBag: 'updatePassword',
            onSuccess: () => form.reset(),
        });
    };

    return (
        <AppLayout title="Ganti kata sandi">
            <PageHeader title="Ganti kata sandi" />
            <Card className="max-w-md">
                <form onSubmit={submit} className="space-y-4">
                    <Field
                        label="Kata sandi saat ini"
                        htmlFor="current_password"
                        error={form.errors.current_password}
                    >
                        <Input
                            id="current_password"
                            type="password"
                            autoComplete="current-password"
                            required
                            value={form.data.current_password}
                            onChange={(e) =>
                                form.setData('current_password', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Kata sandi baru"
                        htmlFor="password"
                        error={form.errors.password}
                        hint="Minimal 8 karakter."
                    >
                        <Input
                            id="password"
                            type="password"
                            autoComplete="new-password"
                            required
                            value={form.data.password}
                            onChange={(e) =>
                                form.setData('password', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Ulangi kata sandi baru"
                        htmlFor="password_confirmation"
                    >
                        <Input
                            id="password_confirmation"
                            type="password"
                            autoComplete="new-password"
                            required
                            value={form.data.password_confirmation}
                            onChange={(e) =>
                                form.setData(
                                    'password_confirmation',
                                    e.target.value,
                                )
                            }
                        />
                    </Field>
                    <Button type="submit" disabled={form.processing}>
                        Simpan
                    </Button>
                </form>
            </Card>
        </AppLayout>
    );
}
