import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { update } from '@/routes/password';

export default function ResetPassword({
    token,
    email,
}: {
    token: string;
    email: string | null;
}) {
    const form = useForm({
        token,
        email: email ?? '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(update.url(), {
            onFinish: () => form.reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout title="Atur ulang kata sandi">
            <form onSubmit={submit} className="space-y-4">
                <Field label="Email" htmlFor="email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        readOnly
                        value={form.data.email}
                    />
                </Field>
                <Field
                    label="Kata sandi baru"
                    htmlFor="password"
                    error={form.errors.password}
                >
                    <Input
                        id="password"
                        type="password"
                        autoComplete="new-password"
                        autoFocus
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
                <Button
                    type="submit"
                    className="w-full"
                    disabled={form.processing}
                >
                    Simpan kata sandi
                </Button>
            </form>
        </AuthLayout>
    );
}
