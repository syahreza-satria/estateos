import { Link, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword() {
    const form = useForm({ email: '' });
    const status = (usePage().props as { status?: string }).status;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(email.url());
    };

    return (
        <AuthLayout
            title="Lupa kata sandi"
            description="Masukkan email akun Anda untuk menerima tautan atur ulang."
        >
            <form onSubmit={submit} className="space-y-4">
                {status && (
                    <p
                        role="status"
                        className="rounded-xl bg-mint px-4 py-3 text-sm text-mint-ink"
                    >
                        {status}
                    </p>
                )}
                <Field label="Email" htmlFor="email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="username"
                        autoFocus
                        required
                        value={form.data.email}
                        onChange={(e) => form.setData('email', e.target.value)}
                    />
                </Field>
                <Button
                    type="submit"
                    className="w-full"
                    disabled={form.processing}
                >
                    Kirim tautan
                </Button>
                <p className="text-center text-sm">
                    <Link
                        href={login()}
                        className="font-medium text-action underline"
                    >
                        Kembali ke halaman masuk
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
