import type { ReactNode } from 'react';

export function Hero({
    label,
    title,
    children,
    symbol = '✦',
}: {
    label: string;
    title: string;
    children: ReactNode;
    symbol?: string;
}) {
    return (
        <section className="mb-7 flex items-center justify-between gap-5 rounded-2xl bg-cream px-6 py-6 md:px-8 md:py-7">
            <div>
                <div className="text-[10px] font-bold tracking-[0.15em] text-muted-foreground uppercase">
                    {label}
                </div>
                <h2 className="mt-3 text-xl font-bold md:text-2xl">{title}</h2>
                <p className="mt-2 max-w-xl leading-relaxed text-muted-foreground">
                    {children}
                </p>
            </div>
            <div
                aria-hidden
                className="hidden -rotate-12 text-6xl text-brand-ink md:block"
            >
                {symbol}
            </div>
        </section>
    );
}
