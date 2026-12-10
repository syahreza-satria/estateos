import { useGSAP } from '@gsap/react';
import { gsap } from 'gsap';
import { useRef } from 'react';
import type { SyntheticEvent } from 'react';

/*
 * Aturan gerak (DESIGN.md): halus, singkat, tidak pernah menahan klik, dan mati
 * total bila perangkat meminta pengurangan gerak.
 */
gsap.registerPlugin(useGSAP);

export { gsap, useGSAP };

export const reducedMotion = () =>
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Gaya inline dibersihkan setelahnya: transform yang tertinggal akan membuat
// elemen "fixed" di dalamnya salah posisi.
const clearProps = 'transform,opacity';

/** Elemen muncul halus saat pertama dipasang. */
export function useEntrance<T extends HTMLElement>(y = 8) {
    const ref = useRef<T>(null);

    useGSAP(() => {
        if (!reducedMotion()) {
            gsap.from(ref.current, {
                opacity: 0,
                y,
                duration: 0.25,
                ease: 'power2.out',
                clearProps,
            });
        }
    });

    return ref;
}

/** Untuk onToggle pada <details>: isi (anak terakhir) muncul halus saat dibuka. */
export function revealDetails(event: SyntheticEvent<HTMLDetailsElement>) {
    const details = event.currentTarget;

    if (details.open && !reducedMotion()) {
        gsap.from(details.lastElementChild, {
            opacity: 0,
            y: 6,
            duration: 0.18,
            ease: 'power2.out',
            clearProps,
        });
    }
}

const PAPERS = ['brand', 'peri', 'teal', 'coral', 'mint', 'action'];

/** Semburan potongan kertas kecil. Hanya untuk keberhasilan yang berarti. */
export function celebrate() {
    if (reducedMotion()) {
        return;
    }

    const layer = document.createElement('div');
    layer.setAttribute('aria-hidden', 'true');
    layer.dataset.celebrate = '';
    layer.className =
        'pointer-events-none fixed inset-0 z-[1100] overflow-hidden';
    document.body.append(layer);

    const timeline = gsap.timeline({ onComplete: () => layer.remove() });

    for (let i = 0; i < 32; i++) {
        const paper = document.createElement('div');
        paper.className = 'absolute top-2/5 left-1/2 size-2.5 rounded-[2px]';
        paper.style.backgroundColor = `var(--color-${PAPERS[i % PAPERS.length]})`;
        layer.append(paper);

        timeline
            .to(
                paper,
                {
                    x: gsap.utils.random(-240, 240),
                    y: gsap.utils.random(-190, 20),
                    rotation: gsap.utils.random(-220, 220),
                    duration: 0.45,
                    ease: 'power3.out',
                },
                0,
            )
            .to(
                paper,
                {
                    y: '+=220',
                    rotation: '+=120',
                    opacity: 0,
                    duration: 0.65,
                    ease: 'power1.in',
                },
                0.45,
            );
    }
}
