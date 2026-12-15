import { MoonIcon, SunIcon } from '@phosphor-icons/react';
import { useSyncExternalStore, type MouseEvent } from 'react';
import { flushSync } from 'react-dom';
import { cn } from '@/lib/utils';

const THEME_CHANGE_EVENT = 'theme-change';
const THEME_TRANSITION_CLASS = 'theme-transition';
const THEME_TRANSITION_DURATION_MS = 300;
const VIEW_TRANSITION_DURATION_MS = 450;

let fallbackTimerId: number | undefined;

type DocumentWithViewTransition = Document & {
    startViewTransition?: (updateCallback: () => void) => {
        ready: Promise<void>;
    };
};

function subscribeToMounted(): () => void {
    return () => {};
}

function subscribeToTheme(callback: () => void): () => void {
    window.addEventListener(THEME_CHANGE_EVENT, callback);
    window.addEventListener('storage', callback);

    return () => {
        window.removeEventListener(THEME_CHANGE_EVENT, callback);
        window.removeEventListener('storage', callback);
    };
}

function getIsDarkSnapshot(): boolean {
    return document.documentElement.classList.contains('dark');
}

function getServerSnapshot(): boolean {
    return false;
}

function applyTheme(nextIsDark: boolean): void {
    document.documentElement.classList.toggle('dark', nextIsDark);

    try {
        localStorage.setItem('theme', nextIsDark ? 'dark' : 'light');
    } catch {
        // Ignore storage errors (e.g., private browsing restrictions)
    }

    window.dispatchEvent(new Event(THEME_CHANGE_EVENT));
}

function applyThemeWithCssTransition(nextIsDark: boolean): void {
    const root = document.documentElement;

    if (fallbackTimerId !== undefined) {
        window.clearTimeout(fallbackTimerId);
    }

    root.classList.add(THEME_TRANSITION_CLASS);
    applyTheme(nextIsDark);

    fallbackTimerId = window.setTimeout(() => {
        root.classList.remove(THEME_TRANSITION_CLASS);
        fallbackTimerId = undefined;
    }, THEME_TRANSITION_DURATION_MS);
}

type ThemeToggleProps = {
    className?: string;
};

export function ThemeToggle({ className }: ThemeToggleProps) {
    const mounted = useSyncExternalStore(
        subscribeToMounted,
        () => true,
        getServerSnapshot,
    );
    const isDark = useSyncExternalStore(
        subscribeToTheme,
        getIsDarkSnapshot,
        getServerSnapshot,
    );

    function toggleTheme(event: MouseEvent<HTMLButtonElement>): void {
        const nextIsDark = !document.documentElement.classList.contains('dark');
        const prefersReducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;

        if (prefersReducedMotion) {
            applyTheme(nextIsDark);

            return;
        }

        const doc = document as DocumentWithViewTransition;

        if (typeof doc.startViewTransition === 'function') {
            const rect = event.currentTarget.getBoundingClientRect();
            const originX = rect.left + rect.width / 2;
            const originY = rect.top + rect.height / 2;
            const maxRadius = Math.hypot(
                Math.max(originX, window.innerWidth - originX),
                Math.max(originY, window.innerHeight - originY),
            );

            const transition = doc.startViewTransition(() => {
                flushSync(() => {
                    applyTheme(nextIsDark);
                });
            });

            void transition.ready
                .then(() => {
                    document.documentElement.animate(
                        {
                            clipPath: [
                                `circle(0px at ${originX}px ${originY}px)`,
                                `circle(${maxRadius}px at ${originX}px ${originY}px)`,
                            ],
                        },
                        {
                            duration: VIEW_TRANSITION_DURATION_MS,
                            easing: 'cubic-bezier(0.32, 0.72, 0, 1)',
                            pseudoElement: '::view-transition-new(root)',
                        },
                    );
                })
                .catch(() => {
                    // Ignore aborted transitions when toggled rapidly
                });

            return;
        }

        applyThemeWithCssTransition(nextIsDark);
    }

    const label = mounted
        ? isDark
            ? 'Switch to light mode'
            : 'Switch to dark mode'
        : 'Toggle theme';

    return (
        <button
            type="button"
            onClick={toggleTheme}
            aria-label={label}
            title={label}
            className={cn(
                'inline-flex h-9 w-9 items-center justify-center rounded-md text-foreground/80 transition-colors hover:bg-foreground/5 hover:text-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30',
                className,
            )}
        >
            <span className="relative inline-flex h-[18px] w-[18px] items-center justify-center">
                {mounted && (
                    <>
                        <SunIcon
                            size={18}
                            aria-hidden="true"
                            className={cn(
                                'absolute transition-[transform,opacity] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                                isDark
                                    ? 'scale-100 rotate-0 opacity-100'
                                    : 'scale-50 rotate-90 opacity-0',
                            )}
                        />
                        <MoonIcon
                            size={18}
                            aria-hidden="true"
                            className={cn(
                                'absolute transition-[transform,opacity] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                                isDark
                                    ? 'scale-50 -rotate-90 opacity-0'
                                    : 'scale-100 rotate-0 opacity-100',
                            )}
                        />
                    </>
                )}
            </span>
        </button>
    );
}
