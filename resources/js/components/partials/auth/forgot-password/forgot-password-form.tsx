import { useForm } from '@inertiajs/react';
import { EnvelopeSimpleIcon, PaperPlaneTiltIcon } from '@phosphor-icons/react';
import type { FormEvent } from 'react';
import { store } from '@/actions/App/Http/Controllers/Auth/ForgotPasswordController';
import { create as loginCreate } from '@/actions/App/Http/Controllers/Auth/LoginController';
import { BackLink } from '@/components/ui/back-link';
import { Button } from '@/components/ui/button';
import { FormField } from '@/components/ui/form-field';
import { Input } from '@/components/ui/input';

export function ForgotPasswordForm() {
    const { data, setData, post, processing, errors, clearErrors, reset } =
        useForm({
            email: '',
        });

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        post(store.url(), {
            preserveScroll: true,
            onSuccess: () => reset('email'),
        });
    }

    return (
        <form
            onSubmit={handleSubmit}
            className="flex flex-col gap-5"
            noValidate
        >
            <FormField
                id="forgot-email"
                label="Email Address"
                error={errors.email}
                hint="We will email a one-time password reset link if your address is registered."
            >
                <Input
                    id="forgot-email"
                    name="email"
                    type="email"
                    required
                    autoFocus
                    autoComplete="email"
                    autoCapitalize="none"
                    spellCheck={false}
                    placeholder="you@example.com"
                    value={data.email}
                    hasError={Boolean(errors.email)}
                    disabled={processing}
                    leadingIcon={<EnvelopeSimpleIcon size={16} />}
                    onChange={(event) => {
                        setData('email', event.target.value);
                        if (errors.email) {
                            clearErrors('email');
                        }
                    }}
                />
            </FormField>

            <Button
                type="submit"
                variant="primary"
                fullWidth
                loading={processing}
                trailingIcon={
                    <PaperPlaneTiltIcon size={16} aria-hidden="true" />
                }
            >
                {processing ? 'Sending reset link...' : 'Send reset link'}
            </Button>

            <BackLink href={loginCreate.url()} />
        </form>
    );
}
