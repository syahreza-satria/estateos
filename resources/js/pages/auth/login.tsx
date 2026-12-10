import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Button, Checkbox, Field, Input } from '@/components/ui';
import AuthLayout from '@/layouts/auth-layout';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(store.url(), { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout
            title="Masuk"
            description="Gunakan akun yang diberikan owner."
        >
            <form onSubmit={submit} className="space-y-4">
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
                <Field
                    label="Kata sandi"
                    htmlFor="password"
                    error={form.errors.password}
                >
                    <Input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        required
                        value={form.data.password}
                        onChange={(e) =>
                            form.setData('password', e.target.value)
                        }
                    />
                </Field>
                <Checkbox
                    id="remember"
                    label="Ingat saya di perangkat ini"
                    checked={form.data.remember}
                    onChange={(e) => form.setData('remember', e.target.checked)}
                />
                <Button
                    type="submit"
                    className="w-full"
                    disabled={form.processing}
                >
                    {form.processing ? 'Memproses…' : 'Masuk'}
                </Button>
                <p className="text-center text-sm">
                    <Link
                        href={request()}
                        className="font-medium text-action underline"
                    >
                        Lupa kata sandi?
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
