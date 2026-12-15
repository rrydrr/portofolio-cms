import { cn } from '@/lib/utils';

type SeparatorProps = {
    orientation?: 'horizontal' | 'vertical';
    decorative?: boolean;
    className?: string;
};

export function Separator({
    orientation = 'horizontal',
    decorative = true,
    className,
}: SeparatorProps) {
    return (
        <div
            role={decorative ? 'none' : 'separator'}
            aria-orientation={decorative ? undefined : orientation}
            className={cn(
                'shrink-0 bg-foreground/10',
                orientation === 'horizontal' ? 'h-px w-full' : 'h-full w-px',
                className,
            )}
        />
    );
}
