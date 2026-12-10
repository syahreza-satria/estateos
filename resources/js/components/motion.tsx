import { useRef, useState } from 'react';
import type { ComponentProps } from 'react';
import { gsap, reducedMotion, useEntrance, useGSAP } from '@/lib/motion';

export function Rise(props: ComponentProps<'div'>) {
    const ref = useEntrance<HTMLDivElement>(12);

    return <div ref={ref} {...props} />;
}

/** Angka berjalan ke nilai barunya. Pembaca layar langsung mendapat nilai akhir. */
export function CountUp({
    value,
    format,
}: {
    value: number;
    format: (value: number) => string;
}) {
    const [shown, setShown] = useState(0);
    const current = useRef(0);

    useGSAP(
        () => {
            if (reducedMotion()) {
                return;
            }

            // Persentase bisa berkoma satu angka; Rupiah selalu bulat.
            const scale = Number.isInteger(value) ? 1 : 10;
            const state = { n: current.current };
            const show = () => {
                current.current = state.n;
                setShown(Math.round(state.n * scale) / scale);
            };

            gsap.to(state, {
                n: value,
                duration: 0.6,
                ease: 'power2.out',
                onUpdate: show,
                onComplete: show,
            });
        },
        { dependencies: [value] },
    );

    return (
        <>
            <span aria-hidden="true">
                {format(reducedMotion() ? value : shown)}
            </span>
            <span className="sr-only">{format(value)}</span>
        </>
    );
}
