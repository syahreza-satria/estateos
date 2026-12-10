import { router } from '@inertiajs/react';
import Swal from 'sweetalert2/dist/sweetalert2.esm.js';
import { buttonClass } from '@/components/ui';

/*
 * Satu-satunya pintu ke SweetAlert2. Gayanya mengikuti DESIGN.md: tombol dari
 * buttonClass, selebihnya di app.css (kelas .swal2-*).
 */
const dialog = Swal.mixin({
    buttonsStyling: false,
    reverseButtons: true,
    cancelButtonText: 'Batal',
    customClass: {
        confirmButton: buttonClass('primary'),
        cancelButton: buttonClass('secondary'),
    },
});

const dangerButtons = {
    confirmButton: buttonClass('danger', 'md', 'border border-danger'),
    cancelButton: buttonClass('secondary'),
};

export async function confirmAction({
    title,
    text,
    confirmText,
    cancelText = 'Batal',
    danger = false,
}: {
    title: string;
    text?: string;
    confirmText: string;
    cancelText?: string;
    danger?: boolean;
}): Promise<boolean> {
    const result = await dialog.fire({
        title,
        text,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        showCancelButton: true,
        // Tindakan berisiko: Enter tidak boleh langsung menyetujui.
        focusCancel: danger,
        ...(danger && { customClass: dangerButtons }),
    });

    return result.isConfirmed;
}

/** Alasan void. Mengembalikan null bila dibatalkan. */
export async function askVoidReason(isOwner: boolean): Promise<string | null> {
    const result = await dialog.fire<string>({
        title: isOwner ? 'Void transaksi' : 'Ajukan void',
        text: isOwner
            ? 'Baris tetap tercatat dan ditandai void.'
            : 'Owner akan menyetujui pengajuan ini.',
        input: 'textarea',
        inputLabel: 'Alasan (wajib)',
        inputAttributes: { maxlength: '500' },
        inputValidator: (value) =>
            value.trim().length < 3 ? 'Alasan minimal 3 karakter.' : null,
        confirmButtonText: isOwner ? 'Void' : 'Kirim pengajuan',
        showCancelButton: true,
        customClass: dangerButtons,
    });

    return result.isConfirmed ? (result.value ?? '').trim() : null;
}

function showMessages(props: Record<string, unknown>) {
    const { flash, status } = props as {
        flash?: { success?: string | null; error?: string | null };
        status?: string | null;
    };

    // Gagal harus dibaca dan ditutup sendiri; berhasil cukup lewat sekilas.
    if (flash?.error) {
        void dialog.fire({
            icon: 'error',
            title: 'Tidak bisa diproses',
            text: flash.error,
            confirmButtonText: 'Mengerti',
        });

        return;
    }

    const message = flash?.success ?? status;

    if (message) {
        void dialog.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: message,
            showConfirmButton: false,
            showCloseButton: true,
            timer: 5000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', () => Swal.stopTimer());
                toast.addEventListener('mouseleave', () => Swal.resumeTimer());
            },
        });
    }
}

/** Dipanggil sekali sebelum aplikasi Inertia dibuat. */
export function listenForMessages() {
    let firstLoad = true;

    // "navigate" juga terpicu saat tombol kembali, jadi hanya dipakai untuk
    // muatan pertama. Selebihnya pesan berasal dari respons server.
    router.on('navigate', (event) => {
        if (firstLoad) {
            firstLoad = false;
            showMessages(event.detail.page.props);
        }
    });

    router.on('success', (event) => showMessages(event.detail.page.props));
}
