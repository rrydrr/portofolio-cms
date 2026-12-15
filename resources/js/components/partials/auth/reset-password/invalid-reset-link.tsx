import { Link } from '@inertiajs/react';
import { ArrowRightIcon } from '@phosphor-icons/react';
import { create as forgotPasswordCreate } from '@/actions/App/Http/Controllers/Auth/ForgotPasswordController';
import { create as loginCreate } from '@/actions/App/Http/Controllers/Auth/LoginController';
import { Alert } from '@/components/ui/alert';
import { BackLink } from '@/components/ui/back-link';
import { buttonClasses } from '@/components/ui/button';

export function InvalidResetLink() {
    return (
        <div className="flex flex-col gap-5">
            <Alert variant="error">
                <p>
                    This password reset link is invalid, expired, or has already
                    been used. Request a fresh link to continue.
                </p>
            </Alert>

            <Link
                href={forgotPasswordCreate.url()}
                className={buttonClasses({
                    variant: 'primary',
                    fullWidth: true,
                })}
            >
                Request a new link
                <ArrowRightIcon size={16} aria-hidden="true" />
            </Link>

            <BackLink href={loginCreate.url()} />
        </div>
    );
}
