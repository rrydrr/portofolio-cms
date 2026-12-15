import { useForm } from '@inertiajs/react';
import { KeyIcon } from '@phosphor-icons/react';
import { useRef, type FormEvent } from 'react';
import { update } from '@/actions/App/Http/Controllers/Settings/PasswordController';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { FormField } from '@/components/ui/form-field';
import { PageHeader } from '@/components/ui/page-header';
import { PasswordInput } from '@/components/ui/password-input';
import { AppLayout } from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types/navigation';

type PasswordPageProps = {
    status?: string | null;
};

const BREADCRUMBS: BreadcrumbItem[] = [
    { label: 'Settings' },
    { label: 'Change Password' },
];

export default function Password({ status }: PasswordPageProps) {
    const currentPasswordInput = useRef<HTMLInputElement | null>(null);
    const passwordInput = useRef<HTMLInputElement | null>(null);

    const { data, setData, put, processing, errors, reset, clearErrors } =
        useForm({
            current_password: '',
            password: '',
            password_confirmation: '',
        });

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        put(update.url(), {
            preserveScroll: true,
            onSuccess: () => reset(),
            onError: (formErrors) => {
                if (formErrors.password) {
                    reset('password', 'password_confirmation');
                    passwordInput.current?.focus();
                }

                if (formErrors.current_password) {
                    reset('current_password');
                    currentPasswordInput.current?.focus();
                }
            },
        });
    }

    return (
        <AppLayout headTitle="Change Password" breadcrumbs={BREADCRUMBS}>
            <PageHeader
                eyebrow="Account Security"
                title="Change password"
                description="Choose a strong password to protect your account. Other active sessions will be signed out automatically."
            />

            <section className="flex w-full max-w-xl flex-col gap-5 rounded-2xl border border-foreground/10 bg-background p-6 sm:p-8">
                {status && <Alert variant="success">{status}</Alert>}

                <form
                    onSubmit={handleSubmit}
                    className="flex flex-col gap-5"
                    noValidate
                >
                    <FormField
                        id="current-password"
                        label="Current Password"
                        error={errors.current_password}
                    >
                        <PasswordInput
                            ref={currentPasswordInput}
                            id="current-password"
                            name="current_password"
                            required
                            autoFocus
                            autoComplete="current-password"
                            placeholder="Enter your current password"
                            value={data.current_password}
                            hasError={Boolean(errors.current_password)}
                            disabled={processing}
                            onChange={(event) => {
                                setData('current_password', event.target.value);
                                if (errors.current_password) {
                                    clearErrors('current_password');
                                }
                            }}
                        />
                    </FormField>

                    <FormField
                        id="new-password"
                        label="New Password"
                        error={errors.password}
                        hint="Use a strong password with at least 8 characters."
                    >
                        <PasswordInput
                            ref={passwordInput}
                            id="new-password"
                            name="password"
                            required
                            autoComplete="new-password"
                            placeholder="Enter a new password"
                            value={data.password}
                            hasError={Boolean(errors.password)}
                            disabled={processing}
                            onChange={(event) => {
                                setData('password', event.target.value);
                                if (errors.password) {
                                    clearErrors('password');
                                }
                            }}
                        />
                    </FormField>

                    <FormField
                        id="confirm-password"
                        label="Confirm New Password"
                        error={errors.password_confirmation}
                    >
                        <PasswordInput
                            id="confirm-password"
                            name="password_confirmation"
                            required
                            autoComplete="new-password"
                            placeholder="Confirm your new password"
                            value={data.password_confirmation}
                            hasError={Boolean(errors.password_confirmation)}
                            disabled={processing}
                            onChange={(event) => {
                                setData(
                                    'password_confirmation',
                                    event.target.value,
                                );
                                if (errors.password_confirmation) {
                                    clearErrors('password_confirmation');
                                }
                            }}
                        />
                    </FormField>

                    <div className="flex items-center justify-end pt-1">
                        <Button
                            type="submit"
                            variant="primary"
                            loading={processing}
                            leadingIcon={
                                <KeyIcon size={16} aria-hidden="true" />
                            }
                        >
                            {processing
                                ? 'Updating password...'
                                : 'Update password'}
                        </Button>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
