import {
    useRef,
    type ClipboardEvent,
    type KeyboardEvent,
} from 'react';
import { cn } from '@/lib/utils';

type OtpInputProps = {
    id: string;
    value: string;
    onChange: (value: string) => void;
    length?: number;
    disabled?: boolean;
    hasError?: boolean;
    autoFocus?: boolean;
    className?: string;
};

export function OtpInput({
    id,
    value,
    onChange,
    length = 6,
    disabled = false,
    hasError = false,
    autoFocus = false,
    className,
}: OtpInputProps) {
    const inputRefs = useRef<Array<HTMLInputElement | null>>([]);
    const digits = Array.from({ length }, (_, index) => value[index] ?? '');

    function focusSlot(index: number): void {
        const clamped = Math.max(0, Math.min(length - 1, index));
        inputRefs.current[clamped]?.focus();
        inputRefs.current[clamped]?.select();
    }

    function updateFromIndex(startIndex: number, raw: string): void {
        const cleaned = raw.replace(/\D/g, '');

        if (cleaned.length === 0) {
            const next = [...digits];
            next[startIndex] = '';
            onChange(next.join('').slice(0, length));
            return;
        }

        const next = [...digits];

        for (let offset = 0; offset < cleaned.length; offset++) {
            const target = startIndex + offset;

            if (target >= length) {
                break;
            }

            next[target] = cleaned[offset];
        }

        onChange(next.join('').slice(0, length));
        focusSlot(Math.min(startIndex + cleaned.length, length - 1));
    }

    function handleKeyDown(
        index: number,
        event: KeyboardEvent<HTMLInputElement>,
    ): void {
        if (event.key === 'Backspace') {
            event.preventDefault();
            const next = [...digits];

            if (next[index]) {
                next[index] = '';
                onChange(next.join(''));
                return;
            }

            if (index > 0) {
                next[index - 1] = '';
                onChange(next.join(''));
                focusSlot(index - 1);
            }

            return;
        }

        if (event.key === 'ArrowLeft' && index > 0) {
            event.preventDefault();
            focusSlot(index - 1);
        }

        if (event.key === 'ArrowRight' && index < length - 1) {
            event.preventDefault();
            focusSlot(index + 1);
        }
    }

    function handlePaste(
        index: number,
        event: ClipboardEvent<HTMLInputElement>,
    ): void {
        event.preventDefault();
        const pasted = event.clipboardData.getData('text');
        const cleaned = pasted.replace(/\D/g, '');

        if (!cleaned) {
            return;
        }

        const start = cleaned.length >= length ? 0 : index;
        updateFromIndex(start, cleaned);
    }

    return (
        <div
            role="group"
            aria-label={`Enter ${length}-digit verification code`}
            className={cn('grid grid-cols-6 gap-2 sm:gap-2.5', className)}
        >
            {digits.map((digit, index) => (
                <input
                    key={index}
                    ref={(element) => {
                        inputRefs.current[index] = element;
                    }}
                    id={index === 0 ? id : `${id}-${index + 1}`}
                    type="text"
                    inputMode="numeric"
                    pattern="[0-9]*"
                    autoComplete={index === 0 ? 'one-time-code' : 'off'}
                    autoFocus={autoFocus && index === 0}
                    maxLength={length}
                    disabled={disabled}
                    value={digit}
                    aria-label={`Digit ${index + 1} of ${length}`}
                    aria-invalid={hasError || undefined}
                    onChange={(event) =>
                        updateFromIndex(index, event.target.value)
                    }
                    onKeyDown={(event) => handleKeyDown(index, event)}
                    onPaste={(event) => handlePaste(index, event)}
                    onFocus={(event) => event.currentTarget.select()}
                    className={cn(
                        'h-12 w-full rounded-lg border border-foreground/15 bg-background text-center font-mono text-lg font-semibold text-foreground transition-colors focus:border-foreground/45 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50',
                        hasError &&
                            'border-red-500/60 focus:border-red-500 dark:border-red-400/60 dark:focus:border-red-400',
                    )}
                />
            ))}
        </div>
    );
}
