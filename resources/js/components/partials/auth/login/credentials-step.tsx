import { useForm } from '@inertiajs/react';
import { ArrowRightIcon, UserIcon } from '@phosphor-icons/react';
import { useRef, type FormEvent } from 'react';
import { create as forgotPasswordCreate } from '@/actions/App/Http/Controllers/Auth/ForgotPasswordController';
import { store } from '@/actions/App/Http/Controllers/Auth/LoginController';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { FormField } from '@/components/ui/form-field';
import { Input } from '@/components/ui/input';
import { PasswordInput } from '@/components/ui/password-input';
import { TextLink } from '@/components/ui/text-link';
import { Turnstile, type TurnstileHandle } from '@/components/ui/turnstile';

type CredentialsStepProps = {
    turnstileSiteKey: string | null;
};

export function CredentialsStep({ turnstileSiteKey }: CredentialsStepProps) {
    const turnstileRef = useRef<TurnstileHandle | null>(null);
    const { data, setData, post, processing, errors, reset, clearErrors } =
        useForm({
            username: '',
            password: '',
            remember: false,
            'cf-turnstile-response': '',
        });

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const submittedWithToken = data['cf-turnstile-response'] !== '';

        post(store.url(), {
            preserveScroll: true,
            onError: () => reset('password'),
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
                id="login-username"
                label="Username"
                error={errors.username}
            >
                <Input
                    id="login-username"
                    name="username"
                    type="text"
                    required
                    autoFocus
                    autoComplete="username"
                    autoCapitalize="none"
                    spellCheck={false}
                    placeholder="Enter your username"
                    value={data.username}
                    hasError={Boolean(errors.username)}
                    disabled={processing}
                    leadingIcon={<UserIcon size={16} />}
                    onChange={(event) => {
                        setData('username', event.target.value);
                        if (errors.username) {
                            clearErrors('username');
                        }
                    }}
                />
            </FormField>

            <FormField
                id="login-password"
                label="Password"
                error={errors.password}
            >
                <PasswordInput
                    id="login-password"
                    name="password"
                    required
                    autoComplete="current-password"
                    placeholder="Enter your password"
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

            <div className="flex items-center justify-between gap-4">
                <Checkbox
                    id="login-remember"
                    name="remember"
                    label="Keep me signed in"
                    checked={data.remember}
                    disabled={processing}
                    onChange={(event) =>
                        setData('remember', event.target.checked)
                    }
                />

                <TextLink
                    href={forgotPasswordCreate.url()}
                    className="hidden text-xs sm:inline-flex"
                >
                    Forgot password?
                </TextLink>
            </div>

            <Turnstile
                ref={turnstileRef}
                siteKey={turnstileSiteKey}
                action="login"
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
                trailingIcon={<ArrowRightIcon size={16} aria-hidden="true" />}
                className="mt-1"
            >
                {processing ? 'Verifying credentials...' : 'Continue'}
            </Button>

            <div className="flex justify-center sm:hidden">
                <TextLink
                    href={forgotPasswordCreate.url()}
                    className="py-1 text-sm"
                >
                    Forgot password?
                </TextLink>
            </div>
        </form>
    );
}
