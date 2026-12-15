import { usePage } from '@inertiajs/react';
import { Avatar } from '@/components/ui/avatar';
import { PageHeader } from '@/components/ui/page-header';
import { Separator } from '@/components/ui/separator';
import { AppLayout } from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types/navigation';

const BREADCRUMBS: BreadcrumbItem[] = [{ label: 'Dashboard' }];

export default function Welcome() {
    const { auth } = usePage().props;
    const user = auth.user;

    return (
        <AppLayout headTitle="Dashboard" breadcrumbs={BREADCRUMBS}>
            <PageHeader
                eyebrow="Overview"
                title={user ? `Welcome, ${user.name}` : 'Welcome'}
                description="Your portfolio workspace is ready. Navigation items and management modules can be added as your CMS grows."
            />

            <section className="flex flex-col gap-6 rounded-2xl border border-foreground/10 bg-background p-6 sm:p-8">
                <div className="flex flex-col gap-1">
                    <p className="font-mono text-xs tracking-wider text-foreground/50 uppercase">
                        Active Session
                    </p>
                    <p className="text-sm text-foreground/65">
                        You are currently signed in to the admin workspace.
                    </p>
                </div>

                {user && (
                    <>
                        <Separator />

                        <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div className="flex min-w-0 items-center gap-3.5">
                                <Avatar
                                    src={user.avatar}
                                    name={user.name}
                                    size="lg"
                                />
                                <div className="flex min-w-0 flex-col gap-0.5">
                                    <p className="truncate text-base font-medium text-foreground">
                                        {user.name}
                                    </p>
                                    <p className="truncate font-mono text-xs text-foreground/55">
                                        @{user.username} · {user.email}
                                    </p>
                                </div>
                            </div>

                            <span className="inline-flex w-fit items-center gap-2 rounded-full border border-foreground/10 bg-foreground/[.03] px-3 py-1 font-mono text-[11px] tracking-wide text-foreground/70">
                                <span
                                    aria-hidden="true"
                                    className="h-1.5 w-1.5 rounded-full bg-emerald-500"
                                />
                                Authenticated
                            </span>
                        </div>
                    </>
                )}
            </section>
        </AppLayout>
    );
}
