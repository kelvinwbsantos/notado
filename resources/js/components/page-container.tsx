import type { ReactNode } from 'react';

export function PageContainer({ children }: { children: ReactNode }) {
    return (
        <div className="mx-auto w-full max-w-[1370px] px-4 py-6 md:px-10 md:py-9">
            {children}
        </div>
    );
}
