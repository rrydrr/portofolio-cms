import { CredentialsStep } from '@/components/partials/auth/login/credentials-step';
import { TwoFactorStep } from '@/components/partials/auth/login/two-factor-step';
import { Alert } from '@/components/ui/alert';
import { StepIndicator, type StepItem } from '@/components/ui/step-indicator';
import { AuthLayout } from '@/layouts/auth-layout';
import type { TwoFactorChallengeState } from '@/types/auth';

type LoginStep = 'credentials' | 'two-factor';

type LoginPageProps = {
    step: LoginStep;
    twoFactor: TwoFactorChallengeState | null;
    status?: string | null;
    turnstileSiteKey: string | null;
};

const LOGIN_STEPS: StepItem[] = [
    { id: 'credentials', label: 'Credentials' },
    { id: 'two-factor', label: 'Verification' },
];

export default function Login({
    step,
    twoFactor,
    status,
    turnstileSiteKey,
}: LoginPageProps) {
    const isTwoFactor = step === 'two-factor' && twoFactor !== null;

    return (
        <AuthLayout
            headTitle={isTwoFactor ? 'Two-Factor Verification' : 'Sign In'}
            eyebrow={isTwoFactor ? 'Step 02 / Security' : 'Authentication'}
            title={isTwoFactor ? 'Check your email' : 'Sign in to continue'}
            description={
                isTwoFactor
                    ? 'Enter the one-time verification code sent to your inbox to finish signing in.'
                    : 'Enter your username and password. We will send a verification code to your email.'
            }
            headerSlot={
                <StepIndicator
                    steps={LOGIN_STEPS}
                    currentStepId={isTwoFactor ? 'two-factor' : 'credentials'}
                />
            }
        >
            <div className="flex flex-col gap-5">
                {status && <Alert variant="success">{status}</Alert>}

                {isTwoFactor ? (
                    <TwoFactorStep
                        key={twoFactor.resendAvailableAt}
                        challenge={twoFactor}
                    />
                ) : (
                    <CredentialsStep turnstileSiteKey={turnstileSiteKey} />
                )}
            </div>
        </AuthLayout>
    );
}
