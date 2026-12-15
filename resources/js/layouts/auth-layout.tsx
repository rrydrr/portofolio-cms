import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { ThemeToggle } from '@/components/ui/theme-toggle';

type AuthLayoutProps = {
    headTitle: string;
    eyebrow?: string;
    title: string;
    description?: string;
    headerSlot?: ReactNode;
    footerSlot?: ReactNode;
    children: ReactNode;
};

export function AuthLayout({
    headTitle,
    eyebrow,
    title,
    description,
    headerSlot,
    footerSlot,
    children,
}: AuthLayoutProps) {
    return (
        <>
            <Head title={headTitle} />

            <main className="relative flex min-h-screen w-full items-center justify-center bg-background px-6 py-12 text-foreground sm:py-16">
                <div className="fixed right-4 bottom-4 z-50 sm:right-6 sm:bottom-6">
                    <ThemeToggle className="rounded-lg border border-foreground/10 bg-background/80 backdrop-blur-md" />
                </div>

                <div className="flex w-full max-w-md flex-col gap-6">
                    <div className="flex flex-col gap-2">
                        {eyebrow && (
                            <p className="font-mono text-xs tracking-wider text-foreground/50 uppercase">
                                {eyebrow}
                            </p>
                        )}
                        <h1 className="text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-sm leading-6 text-foreground/65">
                                {description}
                            </p>
                        )}
                    </div>

                    {headerSlot}

                    <section className="rounded-2xl border border-foreground/10 bg-background p-6 sm:p-8">
                        {children}
                    </section>

                    {footerSlot}
                </div>
            </main>
        </>
    );
}
