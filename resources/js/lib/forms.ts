import type { Page } from '@inertiajs/core';

/*
 * Penolakan dari aturan bisnis datang sebagai flash "error" pada respons yang
 * dianggap berhasil. Isian form hanya boleh dibersihkan bila tidak ditolak.
 */
export const unlessRejected = (done: () => void) => (page: Page) => {
    const flash = page.props.flash as { error?: string | null } | undefined;

    if (!flash?.error) {
        done();
    }
};
