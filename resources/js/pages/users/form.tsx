import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import {
    Button,
    Card,
    Checkbox,
    Field,
    Input,
    LinkButton,
    PageHeader,
    Select,
} from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import users from '@/routes/users';
import type { Option } from '@/types';

type UserData = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    is_active: boolean;
    property_ids: number[];
};

export default function UserForm({
    user,
    roles,
    allProperties,
    isSelf,
}: {
    user: UserData | null;
    roles: Option[];
    allProperties: { id: number; name: string }[];
    isSelf: boolean;
}) {
    const form = useForm({
        name: user?.name ?? '',
        email: user?.email ?? '',
        password: '',
        role: user?.role ?? 'resepsionis',
        is_active: user?.is_active ?? true,
        property_ids: user?.property_ids ?? ([] as number[]),
    });

    const toggleProperty = (id: number, on: boolean) =>
        form.setData(
            'property_ids',
            on
                ? [...form.data.property_ids, id]
                : form.data.property_ids.filter((p) => p !== id),
        );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (user) {
            form.put(users.update.url(user.id));
        } else {
            form.post(users.store.url());
        }
    };

    return (
        <AppLayout title={user ? 'Ubah user' : 'Tambah user'}>
            <PageHeader title={user ? `Ubah ${user.name}` : 'Tambah user'} />
            <Card className="max-w-lg">
                <form onSubmit={submit} className="space-y-4">
                    <Field label="Nama" htmlFor="name" error={form.errors.name}>
                        <Input
                            id="name"
                            required
                            value={form.data.name}
                            onChange={(e) =>
                                form.setData('name', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Email"
                        htmlFor="email"
                        error={form.errors.email}
                    >
                        <Input
                            id="email"
                            type="email"
                            required
                            value={form.data.email}
                            onChange={(e) =>
                                form.setData('email', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label={user ? 'Kata sandi baru' : 'Kata sandi'}
                        htmlFor="password"
                        error={form.errors.password}
                        hint={
                            user
                                ? 'Kosongkan jika tidak diganti.'
                                : 'Minimal 8 karakter. Minta user menggantinya setelah masuk.'
                        }
                    >
                        <Input
                            id="password"
                            type="password"
                            autoComplete="new-password"
                            required={!user}
                            value={form.data.password}
                            onChange={(e) =>
                                form.setData('password', e.target.value)
                            }
                        />
                    </Field>
                    <Field
                        label="Peran"
                        htmlFor="role"
                        error={form.errors.role}
                    >
                        <Select
                            id="role"
                            value={form.data.role}
                            disabled={isSelf}
                            onChange={(e) =>
                                form.setData('role', e.target.value)
                            }
                        >
                            {roles.map((r) => (
                                <option key={r.value} value={r.value}>
                                    {r.label}
                                </option>
                            ))}
                        </Select>
                    </Field>

                    {form.data.role === 'resepsionis' && (
                        <fieldset>
                            <legend className="text-sm font-medium text-stone-800">
                                Properti yang boleh diakses
                            </legend>
                            {allProperties.map((p) => (
                                <Checkbox
                                    key={p.id}
                                    id={`property-${p.id}`}
                                    label={p.name}
                                    checked={form.data.property_ids.includes(
                                        p.id,
                                    )}
                                    onChange={(e) =>
                                        toggleProperty(p.id, e.target.checked)
                                    }
                                />
                            ))}
                            {form.errors.property_ids && (
                                <p
                                    role="alert"
                                    className="text-sm text-red-700"
                                >
                                    {form.errors.property_ids}
                                </p>
                            )}
                        </fieldset>
                    )}

                    <Checkbox
                        id="is_active"
                        label="Akun aktif"
                        hint={
                            isSelf
                                ? 'Anda tidak dapat menonaktifkan akun sendiri.'
                                : 'User nonaktif tidak dapat masuk.'
                        }
                        checked={form.data.is_active}
                        disabled={isSelf}
                        onChange={(e) =>
                            form.setData('is_active', e.target.checked)
                        }
                    />
                    {form.errors.is_active && (
                        <p role="alert" className="text-sm text-red-700">
                            {form.errors.is_active}
                        </p>
                    )}

                    <div className="flex gap-2 pt-2">
                        <Button type="submit" disabled={form.processing}>
                            Simpan
                        </Button>
                        <LinkButton variant="secondary" href={users.index()}>
                            Batal
                        </LinkButton>
                    </div>
                </form>
            </Card>
        </AppLayout>
    );
}
