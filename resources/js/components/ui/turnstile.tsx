import {
    useEffect,
    useImperativeHandle,
    useRef,
    useState,
    useSyncExternalStore,
    type Ref,
} from 'react';
import { cn } from '@/lib/utils';
import type { TurnstileApi } from '@/types/global';

const TURNSTILE_SCRIPT_ID = 'cf-turnstile-api-script';
const TURNSTILE_SCRIPT_SRC =
    'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
const THEME_CHANGE_EVENT = 'theme-change';

let scriptLoadPromise: Promise<TurnstileApi> | null = null;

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

function loadTurnstileScript(): Promise<TurnstileApi> {
    if (typeof window === 'undefined') {
        return Promise.reject(new Error('Turnstile requires a browser environment.'));
    }

    if (window.turnstile) {
        return Promise.resolve(window.turnstile);
    }

    if (scriptLoadPromise !== null) {
        return scriptLoadPromise;
    }

    scriptLoadPromise = new Promise<TurnstileApi>((resolve, reject) => {
        const existingScript = document.getElementById(
            TURNSTILE_SCRIPT_ID,
        ) as HTMLScriptElement | null;

        const handleLoad = (): void => {
            if (window.turnstile) {
                resolve(window.turnstile);

                return;
            }

            scriptLoadPromise = null;
            reject(new Error('Cloudflare Turnstile failed to initialize.'));
        };

        const handleError = (): void => {
            scriptLoadPromise = null;
            document.getElementById(TURNSTILE_SCRIPT_ID)?.remove();
            reject(new Error('Failed to load Cloudflare Turnstile script.'));
        };

        if (existingScript) {
            if (window.turnstile) {
                resolve(window.turnstile);

                return;
            }

            existingScript.addEventListener('load', handleLoad, { once: true });
            existingScript.addEventListener('error', handleError, {
                once: true,
            });

            return;
        }

        const script = document.createElement('script');
        script.id = TURNSTILE_SCRIPT_ID;
        script.src = TURNSTILE_SCRIPT_SRC;
        script.async = true;
        script.defer = true;
        script.addEventListener('load', handleLoad, { once: true });
        script.addEventListener('error', handleError, { once: true });
        document.head.appendChild(script);
    });

    return scriptLoadPromise;
}

export type TurnstileHandle = {
    reset: () => void;
};

type TurnstileProps = {
    siteKey: string | null;
    action: 'login' | 'forgot-password';
    onTokenChange: (token: string) => void;
    error?: string;
    className?: string;
    ref?: Ref<TurnstileHandle>;
};

export function Turnstile({
    siteKey,
    action,
    onTokenChange,
    error,
    className,
    ref,
}: TurnstileProps) {
    const containerRef = useRef<HTMLDivElement | null>(null);
    const widgetIdRef = useRef<string | null>(null);
    const onTokenChangeRef = useRef(onTokenChange);
    const [widgetError, setWidgetError] = useState<string | null>(null);

    const isDark = useSyncExternalStore(
        subscribeToTheme,
        getIsDarkSnapshot,
        getServerSnapshot,
    );
    const theme = isDark ? 'dark' : 'light';

    useEffect(() => {
        onTokenChangeRef.current = onTokenChange;
    }, [onTokenChange]);

    useImperativeHandle(
        ref,
        () => ({
            reset(): void {
                setWidgetError(null);
                onTokenChangeRef.current('');

                if (widgetIdRef.current !== null && window.turnstile) {
                    window.turnstile.reset(widgetIdRef.current);
                }
            },
        }),
        [],
    );

    useEffect(() => {
        if (!siteKey) {
            return;
        }

        let cancelled = false;

        void loadTurnstileScript()
            .then((turnstile) => {
                if (cancelled || !containerRef.current) {
                    return;
                }

                containerRef.current.innerHTML = '';
                setWidgetError(null);

                widgetIdRef.current = turnstile.render(containerRef.current, {
                    sitekey: siteKey,
                    action,
                    theme,
                    size: 'flexible',
                    callback: (token) => {
                        setWidgetError(null);
                        onTokenChangeRef.current(token);
                    },
                    'expired-callback': () => {
                        onTokenChangeRef.current('');
                    },
                    'timeout-callback': () => {
                        onTokenChangeRef.current('');
                    },
                    'error-callback': () => {
                        onTokenChangeRef.current('');
                        setWidgetError(
                            'Security verification could not be completed. Please try again.',
                        );
                    },
                });
            })
            .catch(() => {
                if (!cancelled) {
                    onTokenChangeRef.current('');
                    setWidgetError(
                        'Unable to load security verification. Please refresh and try again.',
                    );
                }
            });

        return () => {
            cancelled = true;
            const currentWidgetId = widgetIdRef.current;
            widgetIdRef.current = null;

            if (currentWidgetId !== null) {
                onTokenChangeRef.current('');

                if (window.turnstile) {
                    window.turnstile.remove(currentWidgetId);
                }
            }
        };
    }, [siteKey, action, theme]);

    const displayError =
        error ??
        (!siteKey
            ? 'Security verification is not configured.'
            : (widgetError ?? undefined));

    return (
        <div className={cn('flex flex-col gap-2', className)}>
            <div
                ref={containerRef}
                className="min-h-[65px] w-full overflow-x-auto"
                aria-label="Security verification"
            />

            {displayError && (
                <p
                    role="alert"
                    className="text-xs leading-5 text-red-600 dark:text-red-400"
                >
                    {displayError}
                </p>
            )}
        </div>
    );
}
