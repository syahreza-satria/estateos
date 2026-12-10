import { Link } from '@inertiajs/react';
import { Badge, Card, LinkButton, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import users from '@/routes/users';

type Row = {
    id: number;
    name: string;
    email: string;
    role: string | null;
    is_active: boolean;
    properties: string[];
};

export default function UsersIndex({ users: rows }: { users: Row[] }) {
    return (
        <AppLayout title="User">
            <PageHeader
                title="User"
                actions={
                    <LinkButton href={users.create()}>Tambah user</LinkButton>
                }
            />
            <Card className="overflow-x-auto p-0 sm:p-0">
                <table className="w-full text-left text-sm">
                    <thead className="border-b border-line bg-surface text-xs text-ink-faint">
                        <tr>
                            <th className="px-4 py-3 font-semibold">Nama</th>
                            <th className="hidden px-4 py-3 font-semibold md:table-cell">
                                Peran
                            </th>
                            <th className="hidden px-4 py-3 font-semibold md:table-cell">
                                Properti
                            </th>
                            <th className="hidden px-4 py-3 font-semibold md:table-cell">
                                Status
                            </th>
                            <th className="px-4 py-3">
                                <span className="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-line-soft">
                        {rows.map((u) => (
                            <tr key={u.id}>
                                <td className="px-4 py-3">
                                    <div className="font-medium">{u.name}</div>
                                    <div className="text-ink-faint">
                                        {u.email}
                                    </div>
                                    <div className="mt-1 text-ink-soft md:hidden">
                                        <span className="capitalize">
                                            {u.role}
                                        </span>
                                        {u.role !== 'owner' &&
                                            ` · ${u.properties.join(', ') || '-'}`}
                                        {!u.is_active && ' · Nonaktif'}
                                    </div>
                                </td>
                                <td className="hidden px-4 py-3 capitalize md:table-cell">
                                    {u.role}
                                </td>
                                <td className="hidden px-4 py-3 md:table-cell">
                                    {u.role === 'owner'
                                        ? 'Semua properti'
                                        : u.properties.join(', ') || '-'}
                                </td>
                                <td className="hidden px-4 py-3 md:table-cell">
                                    <Badge
                                        tone={u.is_active ? 'green' : 'stone'}
                                    >
                                        {u.is_active ? 'Aktif' : 'Nonaktif'}
                                    </Badge>
                                </td>
                                <td className="px-4 py-3 text-right">
                                    <Link
                                        href={users.edit(u.id)}
                                        className="font-medium text-action underline"
                                    >
                                        Ubah
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Card>
        </AppLayout>
    );
}
