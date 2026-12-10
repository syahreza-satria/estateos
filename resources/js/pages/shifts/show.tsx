import { ShiftDetail } from '@/components/shift-detail';
import type { ShiftData } from '@/components/shift-detail';
import { LinkButton, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/app-layout';
import shifts from '@/routes/shifts';
import type { Option } from '@/types';

export default function ShiftShow({
    shift,
    isOwner,
    depositMethods,
}: {
    shift: ShiftData;
    isOwner: boolean;
    depositMethods: Option[];
}) {
    return (
        <AppLayout title={`Shift #${shift.id}`}>
            <PageHeader
                title={`Shift #${shift.id}`}
                description={shift.property}
                actions={
                    <LinkButton variant="secondary" href={shifts.index()}>
                        Kas
                    </LinkButton>
                }
            />
            <ShiftDetail
                shift={shift}
                isOwner={isOwner}
                depositMethods={depositMethods}
            />
        </AppLayout>
    );
}
