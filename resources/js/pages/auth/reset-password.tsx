import { InvalidResetLink } from '@/components/partials/auth/reset-password/invalid-reset-link';
import { ResetPasswordForm } from '@/components/partials/auth/reset-password/reset-password-form';
import { AuthLayout } from '@/layouts/auth-layout';

type ResetPasswordPageProps = {
    token: string | null;
    isValid: boolean;
    maskedEmail: string | null;
};

export default function ResetPassword({
    token,
    isValid,
    maskedEmail,
}: ResetPasswordPageProps) {
    const canReset = isValid && token !== null;

    return (
        <AuthLayout
            headTitle="Reset Password"
            eyebrow="Account Recovery"
            title={canReset ? 'Choose a new password' : 'Reset link expired'}
            description={
                canReset
                    ? 'Create a new password for your account. You will need to sign in again with two-factor verification.'
                    : 'This one-time password reset link can no longer be used.'
            }
        >
            {canReset ? (
                <ResetPasswordForm token={token} maskedEmail={maskedEmail} />
            ) : (
                <InvalidResetLink />
            )}
        </AuthLayout>
    );
}
