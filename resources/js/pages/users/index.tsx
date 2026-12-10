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
                <table className="w-full min-w-[36rem] text-left text-sm">
                    <thead className="border-b border-stone-200 text-stone-500">
                        <tr>
                            <th className="px-4 py-3 font-medium">Nama</th>
                            <th className="px-4 py-3 font-medium">Peran</th>
                            <th className="px-4 py-3 font-medium">Properti</th>
                            <th className="px-4 py-3 font-medium">Status</th>
                            <th className="px-4 py-3">
                                <span className="sr-only">Aksi</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-stone-100">
                        {rows.map((u) => (
                            <tr key={u.id}>
                                <td className="px-4 py-3">
                                    <div className="font-medium">{u.name}</div>
                                    <div className="text-stone-500">
                                        {u.email}
                                    </div>
                                </td>
                                <td className="px-4 py-3 capitalize">
                                    {u.role}
                                </td>
                                <td className="px-4 py-3">
                                    {u.role === 'owner'
                                        ? 'Semua properti'
                                        : u.properties.join(', ') || '-'}
                                </td>
                                <td className="px-4 py-3">
                                    <Badge
                                        tone={u.is_active ? 'green' : 'stone'}
                                    >
                                        {u.is_active ? 'Aktif' : 'Nonaktif'}
                                    </Badge>
                                </td>
                                <td className="px-4 py-3 text-right">
                                    <Link
                                        href={users.edit(u.id)}
                                        className="text-emerald-800 underline"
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
