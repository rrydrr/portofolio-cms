import { EyeIcon, EyeSlashIcon, LockSimpleIcon } from '@phosphor-icons/react';
import { useState } from 'react';
import { Input, type InputProps } from '@/components/ui/input';

type PasswordInputProps = Omit<InputProps, 'type' | 'trailingAction'> & {
    showLeadingIcon?: boolean;
};

export function PasswordInput({
    showLeadingIcon = true,
    leadingIcon,
    ...props
}: PasswordInputProps) {
    const [visible, setVisible] = useState(false);

    return (
        <Input
            {...props}
            type={visible ? 'text' : 'password'}
            leadingIcon={
                leadingIcon ??
                (showLeadingIcon ? <LockSimpleIcon size={16} /> : undefined)
            }
            trailingAction={
                <button
                    type="button"
                    disabled={props.disabled}
                    onClick={() => setVisible((prev) => !prev)}
                    aria-label={visible ? 'Hide password' : 'Show password'}
                    aria-pressed={visible}
                    className="inline-flex h-8 w-8 items-center justify-center rounded-md text-foreground/55 transition-colors hover:bg-foreground/5 hover:text-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    {visible ? (
                        <EyeSlashIcon size={16} aria-hidden="true" />
                    ) : (
                        <EyeIcon size={16} aria-hidden="true" />
                    )}
                </button>
            }
        />
    );
}
