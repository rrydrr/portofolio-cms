import { CheckIcon } from '@phosphor-icons/react';
import { Fragment } from 'react';
import { cn } from '@/lib/utils';

export type StepItem = {
    id: string;
    label: string;
};

type StepIndicatorProps = {
    steps: StepItem[];
    currentStepId: string;
    className?: string;
};

export function StepIndicator({
    steps,
    currentStepId,
    className,
}: StepIndicatorProps) {
    const currentIndex = Math.max(
        0,
        steps.findIndex((step) => step.id === currentStepId),
    );

    return (
        <ol
            aria-label="Authentication steps"
            className={cn('flex items-center gap-2', className)}
        >
            {steps.map((step, index) => {
                const isCompleted = index < currentIndex;
                const isActive = index === currentIndex;

                return (
                    <Fragment key={step.id}>
                        <li
                            aria-current={isActive ? 'step' : undefined}
                            className="flex items-center gap-2"
                        >
                            <span
                                className={cn(
                                    'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full border font-mono text-[11px] font-medium transition-colors',
                                    isCompleted &&
                                        'border-foreground bg-foreground text-background',
                                    isActive &&
                                        'border-foreground text-foreground',
                                    !isCompleted &&
                                        !isActive &&
                                        'border-foreground/15 text-foreground/40',
                                )}
                            >
                                {isCompleted ? (
                                    <CheckIcon
                                        size={12}
                                        weight="bold"
                                        aria-hidden="true"
                                    />
                                ) : (
                                    String(index + 1).padStart(2, '0')
                                )}
                            </span>
                            <span
                                className={cn(
                                    'font-mono text-xs tracking-wide transition-colors',
                                    isActive || isCompleted
                                        ? 'font-medium text-foreground'
                                        : 'text-foreground/45',
                                )}
                            >
                                {step.label}
                            </span>
                        </li>

                        {index < steps.length - 1 && (
                            <li
                                aria-hidden="true"
                                className={cn(
                                    'h-px flex-1 transition-colors',
                                    isCompleted
                                        ? 'bg-foreground/40'
                                        : 'bg-foreground/10',
                                )}
                            />
                        )}
                    </Fragment>
                );
            })}
        </ol>
    );
}
