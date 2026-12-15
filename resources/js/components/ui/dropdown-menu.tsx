import { Link } from '@inertiajs/react';
import {
    createContext,
    useContext,
    useEffect,
    useId,
    useRef,
    useState,
    type ButtonHTMLAttributes,
    type KeyboardEvent,
    type ReactNode,
    type RefObject,
} from 'react';
import { cn } from '@/lib/utils';

type DropdownMenuContextValue = {
    open: boolean;
    setOpen: (nextOpen: boolean) => void;
    close: (restoreFocus?: boolean) => void;
    menuId: string;
    containerRef: RefObject<HTMLDivElement | null>;
    triggerRef: RefObject<HTMLButtonElement | null>;
};

const DropdownMenuContext = createContext<DropdownMenuContextValue | null>(
    null,
);

function useDropdownMenuContext(): DropdownMenuContextValue {
    const context = useContext(DropdownMenuContext);

    if (!context) {
        throw new Error(
            'DropdownMenu components must be rendered within <DropdownMenu>.',
        );
    }

    return context;
}

type DropdownMenuProps = {
    children: ReactNode;
    className?: string;
};

export function DropdownMenu({ children, className }: DropdownMenuProps) {
    const [open, setOpen] = useState(false);
    const menuId = useId();
    const containerRef = useRef<HTMLDivElement | null>(null);
    const triggerRef = useRef<HTMLButtonElement | null>(null);

    function close(restoreFocus = false): void {
        setOpen(false);

        if (restoreFocus) {
            triggerRef.current?.focus();
        }
    }

    useEffect(() => {
        if (!open) {
            return;
        }

        function handlePointerDown(event: PointerEvent): void {
            if (
                containerRef.current &&
                !containerRef.current.contains(event.target as Node)
            ) {
                setOpen(false);
            }
        }

        function handleKeyDown(event: globalThis.KeyboardEvent): void {
            if (event.key === 'Escape') {
                event.preventDefault();
                setOpen(false);
                triggerRef.current?.focus();
            }
        }

        document.addEventListener('pointerdown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('pointerdown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    return (
        <DropdownMenuContext.Provider
            value={{
                open,
                setOpen,
                close,
                menuId,
                containerRef,
                triggerRef,
            }}
        >
            <div ref={containerRef} className={cn('relative', className)}>
                {children}
            </div>
        </DropdownMenuContext.Provider>
    );
}

type DropdownMenuTriggerProps = Omit<
    ButtonHTMLAttributes<HTMLButtonElement>,
    'type'
>;

export function DropdownMenuTrigger({
    onClick,
    onKeyDown,
    className,
    children,
    ...props
}: DropdownMenuTriggerProps) {
    const { open, setOpen, menuId, triggerRef } = useDropdownMenuContext();

    function handleKeyDown(event: KeyboardEvent<HTMLButtonElement>): void {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            setOpen(true);
        }

        onKeyDown?.(event);
    }

    return (
        <button
            ref={triggerRef}
            type="button"
            aria-haspopup="menu"
            aria-expanded={open}
            aria-controls={open ? menuId : undefined}
            onClick={(event) => {
                setOpen(!open);
                onClick?.(event);
            }}
            onKeyDown={handleKeyDown}
            className={className}
            {...props}
        >
            {children}
        </button>
    );
}

type DropdownMenuSide = 'top' | 'bottom' | 'right';
type DropdownMenuAlign = 'start' | 'end';

const POSITION_CLASSES: Record<
    DropdownMenuSide,
    Record<DropdownMenuAlign, string>
> = {
    top: {
        start: 'bottom-full left-0 mb-2 origin-bottom-left',
        end: 'bottom-full right-0 mb-2 origin-bottom-right',
    },
    bottom: {
        start: 'top-full left-0 mt-2 origin-top-left',
        end: 'top-full right-0 mt-2 origin-top-right',
    },
    right: {
        start: 'left-full top-0 ml-2 origin-top-left',
        end: 'left-full bottom-0 ml-2 origin-bottom-left',
    },
};

const CLOSED_MOTION_CLASSES: Record<DropdownMenuSide, string> = {
    top: 'translate-y-1.5 scale-95 opacity-0',
    bottom: '-translate-y-1.5 scale-95 opacity-0',
    right: '-translate-x-1.5 scale-95 opacity-0',
};

type DropdownMenuContentProps = {
    side?: DropdownMenuSide;
    align?: DropdownMenuAlign;
    className?: string;
    children: ReactNode;
};

export function DropdownMenuContent({
    side = 'bottom',
    align = 'end',
    className,
    children,
}: DropdownMenuContentProps) {
    const { open, close, menuId } = useDropdownMenuContext();
    const contentRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        if (open) {
            contentRef.current?.focus({ preventScroll: true });
        }
    }, [open]);

    function getFocusableItems(): HTMLElement[] {
        if (!contentRef.current) {
            return [];
        }

        return Array.from(
            contentRef.current.querySelectorAll<HTMLElement>(
                '[role="menuitem"]:not([disabled]):not([aria-disabled="true"])',
            ),
        );
    }

    function handleKeyDown(event: KeyboardEvent<HTMLDivElement>): void {
        if (event.key === 'Tab') {
            close(false);

            return;
        }

        const items = getFocusableItems();

        if (items.length === 0) {
            return;
        }

        const activeIndex = items.findIndex(
            (item) => item === document.activeElement,
        );

        if (event.key === 'ArrowDown') {
            event.preventDefault();
            const nextIndex =
                activeIndex < 0 ? 0 : (activeIndex + 1) % items.length;
            items[nextIndex]?.focus();
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            const prevIndex =
                activeIndex <= 0 ? items.length - 1 : activeIndex - 1;
            items[prevIndex]?.focus();
        } else if (event.key === 'Home') {
            event.preventDefault();
            items[0]?.focus();
        } else if (event.key === 'End') {
            event.preventDefault();
            items[items.length - 1]?.focus();
        }
    }

    return (
        <div
            ref={contentRef}
            id={menuId}
            role="menu"
            tabIndex={-1}
            inert={!open}
            aria-hidden={!open}
            onKeyDown={handleKeyDown}
            className={cn(
                'absolute z-50 min-w-56 rounded-xl border border-foreground/10 bg-background p-1.5 text-foreground shadow-lg shadow-black/5 transition-[opacity,transform] duration-200 ease-[cubic-bezier(0.32,0.72,0,1)] focus:outline-none motion-reduce:transition-none dark:shadow-black/40',
                POSITION_CLASSES[side][align],
                open
                    ? 'pointer-events-auto translate-x-0 translate-y-0 scale-100 opacity-100'
                    : cn('pointer-events-none', CLOSED_MOTION_CLASSES[side]),
                className,
            )}
        >
            {children}
        </div>
    );
}

type DropdownMenuLabelProps = {
    className?: string;
    children: ReactNode;
};

export function DropdownMenuLabel({
    className,
    children,
}: DropdownMenuLabelProps) {
    return (
        <div className={cn('px-2.5 py-2 text-xs', className)}>{children}</div>
    );
}

type DropdownMenuSeparatorProps = {
    className?: string;
};

export function DropdownMenuSeparator({
    className,
}: DropdownMenuSeparatorProps) {
    return (
        <div
            role="separator"
            className={cn('-mx-1.5 my-1.5 h-px bg-foreground/10', className)}
        />
    );
}

type DropdownMenuItemVariant = 'default' | 'destructive';

const ITEM_VARIANT_CLASSES: Record<DropdownMenuItemVariant, string> = {
    default:
        'text-foreground/80 hover:bg-foreground/5 hover:text-foreground focus-visible:bg-foreground/5 focus-visible:text-foreground',
    destructive:
        'text-red-600 hover:bg-red-500/10 focus-visible:bg-red-500/10 dark:text-red-400',
};

type DropdownMenuItemProps = {
    variant?: DropdownMenuItemVariant;
    leadingIcon?: ReactNode;
    href?: string;
    disabled?: boolean;
    closeOnSelect?: boolean;
    onSelect?: () => void;
    className?: string;
    children: ReactNode;
};

export function DropdownMenuItem({
    variant = 'default',
    leadingIcon,
    href,
    disabled = false,
    closeOnSelect = true,
    onSelect,
    className,
    children,
}: DropdownMenuItemProps) {
    const { close } = useDropdownMenuContext();

    const itemClasses = cn(
        'flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm transition-colors focus:outline-none disabled:cursor-not-allowed disabled:opacity-50',
        ITEM_VARIANT_CLASSES[variant],
        className,
    );

    if (href && !disabled) {
        return (
            <Link
                role="menuitem"
                href={href}
                onClick={() => {
                    onSelect?.();

                    if (closeOnSelect) {
                        close(false);
                    }
                }}
                className={itemClasses}
            >
                {leadingIcon && (
                    <span aria-hidden="true" className="shrink-0">
                        {leadingIcon}
                    </span>
                )}
                <span className="min-w-0 flex-1 truncate">{children}</span>
            </Link>
        );
    }

    return (
        <button
            type="button"
            role="menuitem"
            disabled={disabled}
            onClick={() => {
                onSelect?.();

                if (closeOnSelect) {
                    close(false);
                }
            }}
            className={itemClasses}
        >
            {leadingIcon && (
                <span aria-hidden="true" className="shrink-0">
                    {leadingIcon}
                </span>
            )}
            <span className="min-w-0 flex-1 truncate">{children}</span>
        </button>
    );
}
