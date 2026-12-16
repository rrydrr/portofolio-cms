import { ForgotPasswordForm } from '@/components/partials/auth/forgot-password/forgot-password-form';
import { Alert } from '@/components/ui/alert';
import { AuthLayout } from '@/layouts/auth-layout';

type ForgotPasswordPageProps = {
    status?: string | null;
    turnstileSiteKey: string | null;
};

export default function ForgotPassword({
    status,
    turnstileSiteKey,
}: ForgotPasswordPageProps) {
    return (
        <AuthLayout
            headTitle="Forgot Password"
            eyebrow="Account Recovery"
            title="Forgot your password?"
            description="Enter the email address associated with your account and we will send you a one-time link to reset your password."
        >
            <div className="flex flex-col gap-5">
                {status && <Alert variant="info">{status}</Alert>}

                <ForgotPasswordForm turnstileSiteKey={turnstileSiteKey} />
            </div>
        </AuthLayout>
    );
}
