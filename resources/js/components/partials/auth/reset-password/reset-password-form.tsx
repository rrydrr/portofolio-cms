import { useForm } from '@inertiajs/react';
import { EnvelopeSimpleIcon, KeyIcon } from '@phosphor-icons/react';
import type { FormEvent } from 'react';
import { create as loginCreate } from '@/actions/App/Http/Controllers/Auth/LoginController';
import { store } from '@/actions/App/Http/Controllers/Auth/ResetPasswordController';
import { Alert } from '@/components/ui/alert';
import { BackLink } from '@/components/ui/back-link';
import { Button } from '@/components/ui/button';
import { FormField } from '@/components/ui/form-field';
import { PasswordInput } from '@/components/ui/password-input';

type ResetPasswordFormProps = {
    token: string;
    maskedEmail: string | null;
};

export function ResetPasswordForm({
    token,
    maskedEmail,
}: ResetPasswordFormProps) {
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({
            token,
            password: '',
            password_confirmation: '',
        });

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        post(store.url(), {
            preserveScroll: true,
            onError: () => reset('password', 'password_confirmation'),
        });
    }

    return (
        <div className="flex flex-col gap-5">
            {maskedEmail && (
                <Alert
                    variant="info"
                    icon={<EnvelopeSimpleIcon size={18} aria-hidden="true" />}
                >
                    <p>
                        Setting a new password for{' '}
                        <span className="font-mono font-medium text-foreground">
                            {maskedEmail}
                        </span>
                        . All active sessions will be signed out.
                    </p>
                </Alert>
            )}

            {errors.token && <Alert variant="error">{errors.token}</Alert>}

            <form
                onSubmit={handleSubmit}
                className="flex flex-col gap-5"
                noValidate
            >
                <FormField
                    id="reset-password"
                    label="New Password"
                    error={errors.password}
                    hint="Use a strong password with at least 8 characters."
                >
                    <PasswordInput
                        id="reset-password"
                        name="password"
                        required
                        autoFocus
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
                    id="reset-password-confirmation"
                    label="Confirm Password"
                    error={errors.password_confirmation}
                >
                    <PasswordInput
                        id="reset-password-confirmation"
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

                <Button
                    type="submit"
                    variant="primary"
                    fullWidth
                    loading={processing}
                    leadingIcon={<KeyIcon size={16} aria-hidden="true" />}
                >
                    {processing ? 'Updating password...' : 'Reset password'}
                </Button>

                <BackLink href={loginCreate.url()} />
            </form>
        </div>
    );
}
