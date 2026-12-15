import { useForm } from '@inertiajs/react';
import {
    ArrowClockwiseIcon,
    ArrowLeftIcon,
    EnvelopeSimpleIcon,
    ShieldCheckIcon,
} from '@phosphor-icons/react';
import { useEffect, useState, type FormEvent } from 'react';
import {
    destroy,
    resend,
    store,
} from '@/actions/App/Http/Controllers/Auth/TwoFactorChallengeController';
import { Alert } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { FormField } from '@/components/ui/form-field';
import { OtpInput } from '@/components/ui/otp-input';
import type { TwoFactorChallengeState } from '@/types/auth';

type TwoFactorStepProps = {
    challenge: TwoFactorChallengeState;
};

function remainingSecondsUntil(isoTimestamp: string): number {
    const targetMs = Date.parse(isoTimestamp);

    if (Number.isNaN(targetMs)) {
        return 0;
    }

    return Math.max(0, Math.ceil((targetMs - Date.now()) / 1000));
}

export function TwoFactorStep({ challenge }: TwoFactorStepProps) {
    const verifyForm = useForm({
        code: '',
    });
    const resendForm = useForm({});
    const cancelForm = useForm({});

    const [cooldownSeconds, setCooldownSeconds] = useState<number>(() =>
        remainingSecondsUntil(challenge.resendAvailableAt),
    );

    useEffect(() => {
        if (cooldownSeconds <= 0) {
            return;
        }

        const intervalId = window.setInterval(() => {
            const next = remainingSecondsUntil(challenge.resendAvailableAt);
            setCooldownSeconds(next);

            if (next <= 0) {
                window.clearInterval(intervalId);
            }
        }, 1000);

        return () => window.clearInterval(intervalId);
    }, [challenge.resendAvailableAt, cooldownSeconds]);

    const busy =
        verifyForm.processing || resendForm.processing || cancelForm.processing;
    const codeError =
        verifyForm.errors.code ??
        (resendForm.errors as Record<string, string | undefined>).code;

    function handleVerify(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        verifyForm.post(store.url(), {
            preserveScroll: true,
            onError: () => verifyForm.reset('code'),
        });
    }

    function handleResend(): void {
        resendForm.post(resend.url(), {
            preserveScroll: true,
            onSuccess: () => {
                verifyForm.reset('code');
                verifyForm.clearErrors();
            },
        });
    }

    function handleCancel(): void {
        cancelForm.delete(destroy.url(), {
            preserveScroll: true,
        });
    }

    return (
        <div className="flex flex-col gap-5">
            <Alert
                variant="info"
                icon={<EnvelopeSimpleIcon size={18} aria-hidden="true" />}
            >
                <p>
                    We sent a {challenge.codeLength}-digit verification code to{' '}
                    <span className="font-mono font-medium text-foreground">
                        {challenge.maskedEmail}
                    </span>
                    . The code expires in {challenge.expiresInMinutes} minutes.
                </p>
            </Alert>

            <form
                onSubmit={handleVerify}
                className="flex flex-col gap-5"
                noValidate
            >
                <FormField
                    id="two-factor-code"
                    label="Verification Code"
                    error={codeError}
                    hint="Paste or type the 6-digit code from your email."
                >
                    <OtpInput
                        id="two-factor-code"
                        length={challenge.codeLength}
                        value={verifyForm.data.code}
                        hasError={Boolean(codeError)}
                        disabled={busy}
                        autoFocus
                        onChange={(nextCode) => {
                            verifyForm.setData('code', nextCode);
                            if (verifyForm.errors.code) {
                                verifyForm.clearErrors('code');
                            }
                        }}
                    />
                </FormField>

                <Button
                    type="submit"
                    variant="primary"
                    fullWidth
                    loading={verifyForm.processing}
                    disabled={
                        busy ||
                        verifyForm.data.code.length < challenge.codeLength
                    }
                    leadingIcon={
                        <ShieldCheckIcon size={16} aria-hidden="true" />
                    }
                >
                    {verifyForm.processing
                        ? 'Verifying code...'
                        : 'Verify & Sign In'}
                </Button>
            </form>

            <div className="flex flex-col gap-2 border-t border-foreground/10 pt-4">
                <Button
                    type="button"
                    variant="secondary"
                    fullWidth
                    loading={resendForm.processing}
                    disabled={busy || cooldownSeconds > 0}
                    leadingIcon={
                        <ArrowClockwiseIcon size={16} aria-hidden="true" />
                    }
                    onClick={handleResend}
                >
                    {cooldownSeconds > 0
                        ? `Resend code in ${cooldownSeconds}s`
                        : 'Resend verification code'}
                </Button>

                <Button
                    type="button"
                    variant="ghost"
                    fullWidth
                    loading={cancelForm.processing}
                    disabled={busy}
                    leadingIcon={<ArrowLeftIcon size={15} aria-hidden="true" />}
                    onClick={handleCancel}
                >
                    Use a different account
                </Button>
            </div>
        </div>
    );
}
