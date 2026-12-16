import { useForm } from '@inertiajs/react';
import { EnvelopeSimpleIcon, PaperPlaneTiltIcon } from '@phosphor-icons/react';
import { useRef, type FormEvent } from 'react';
import { store } from '@/actions/App/Http/Controllers/Auth/ForgotPasswordController';
import { create as loginCreate } from '@/actions/App/Http/Controllers/Auth/LoginController';
import { BackLink } from '@/components/ui/back-link';
import { Button } from '@/components/ui/button';
import { FormField } from '@/components/ui/form-field';
import { Input } from '@/components/ui/input';
import { Turnstile, type TurnstileHandle } from '@/components/ui/turnstile';

type ForgotPasswordFormProps = {
    turnstileSiteKey: string | null;
};

export function ForgotPasswordForm({
    turnstileSiteKey,
}: ForgotPasswordFormProps) {
    const turnstileRef = useRef<TurnstileHandle | null>(null);
    const { data, setData, post, processing, errors, clearErrors, reset } =
        useForm({
            email: '',
            'cf-turnstile-response': '',
        });

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const submittedWithToken = data['cf-turnstile-response'] !== '';

        post(store.url(), {
            preserveScroll: true,
            onSuccess: () => reset('email'),
            onFinish: () => {
                if (submittedWithToken) {
                    turnstileRef.current?.reset();
                }
            },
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

            <Turnstile
                ref={turnstileRef}
                siteKey={turnstileSiteKey}
                action="forgot-password"
                error={errors['cf-turnstile-response']}
                onTokenChange={(token) => {
                    setData('cf-turnstile-response', token);

                    if (token !== '' && errors['cf-turnstile-response']) {
                        clearErrors('cf-turnstile-response');
                    }
                }}
            />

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
