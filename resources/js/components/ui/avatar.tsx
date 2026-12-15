import { useState } from 'react';
import { cn } from '@/lib/utils';

type AvatarSize = 'sm' | 'md' | 'lg';

const SIZE_CLASSES: Record<AvatarSize, string> = {
    sm: 'h-7 w-7 text-[11px]',
    md: 'h-8 w-8 text-xs',
    lg: 'h-10 w-10 text-sm',
};

function getInitials(name?: string | null): string {
    if (!name) {
        return '?';
    }

    const parts = name.trim().split(/\s+/).filter(Boolean);

    if (parts.length === 0) {
        return '?';
    }

    if (parts.length === 1) {
        return parts[0].slice(0, 2).toUpperCase();
    }

    const first = parts[0]?.[0] ?? '';
    const last = parts[parts.length - 1]?.[0] ?? '';

    return `${first}${last}`.toUpperCase();
}

type AvatarProps = {
    src?: string | null;
    name?: string | null;
    alt?: string;
    size?: AvatarSize;
    className?: string;
};

export function Avatar({
    src,
    name,
    alt,
    size = 'md',
    className,
}: AvatarProps) {
    const [failedSrc, setFailedSrc] = useState<string | null>(null);
    const showImage = Boolean(src) && failedSrc !== src;
    const initials = getInitials(name);

    return (
        <span
            className={cn(
                'relative inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full border border-foreground/15 bg-foreground/[.06] font-mono font-medium tracking-tight text-foreground select-none',
                SIZE_CLASSES[size],
                className,
            )}
        >
            {showImage && src ? (
                <img
                    src={src}
                    alt={alt ?? name ?? 'User avatar'}
                    onError={() => setFailedSrc(src)}
                    className="h-full w-full object-cover"
                />
            ) : (
                <span aria-hidden="true">{initials}</span>
            )}
        </span>
    );
}
