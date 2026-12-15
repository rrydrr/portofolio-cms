import { Head, useForm, usePage } from '@inertiajs/react';
import { SignOutIcon } from '@phosphor-icons/react';
import { destroy } from '@/actions/App/Http/Controllers/Auth/LoginController';
import { Button } from '@/components/ui/button';
import { ThemeToggle } from '@/components/ui/theme-toggle';

export default function Welcome() {
    const { auth } = usePage().props;
    const logoutForm = useForm({});

    function handleLogout(): void {
        logoutForm.post(destroy.url());
    }

    return (
        <>
            <Head title="Welcome" />

            <main className="relative flex min-h-screen w-full items-center justify-center bg-background px-6 py-12 text-foreground">
                <div className="fixed right-4 bottom-4 z-50 sm:right-6 sm:bottom-6">
                    <ThemeToggle className="rounded-lg border border-foreground/10 bg-background/80 backdrop-blur-md" />
                </div>

                <section className="flex w-full max-w-md flex-col gap-6 rounded-2xl border border-foreground/10 bg-background p-6 sm:p-8">
                    <div className="flex flex-col gap-1.5">
                        <p className="font-mono text-xs tracking-wider text-foreground/50 uppercase">
                            Signed In
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight text-foreground sm:text-3xl">
                            Welcome, {auth.user?.name}
                        </h1>
                        {auth.user?.username && (
                            <p className="font-mono text-xs text-foreground/55">
                                @{auth.user.username}
                            </p>
                        )}
                    </div>

                    <Button
                        type="button"
                        variant="primary"
                        fullWidth
                        loading={logoutForm.processing}
                        leadingIcon={
                            <SignOutIcon size={16} aria-hidden="true" />
                        }
                        onClick={handleLogout}
                    >
                        {logoutForm.processing ? 'Signing out...' : 'Log out'}
                    </Button>
                </section>
            </main>
        </>
    );
}
