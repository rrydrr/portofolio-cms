import type { Auth } from '@/types/auth';
import type { SharedNavGroup } from '@/types/navigation';

export type TurnstileRenderOptions = {
    sitekey: string;
    action?: string;
    theme?: 'light' | 'dark' | 'auto';
    size?: 'normal' | 'flexible' | 'compact';
    callback?: (token: string) => void;
    'expired-callback'?: () => void;
    'timeout-callback'?: () => void;
    'error-callback'?: (errorCode?: string) => void;
};

export type TurnstileApi = {
    render: (
        container: HTMLElement | string,
        options: TurnstileRenderOptions,
    ) => string;
    reset: (widgetId?: string) => void;
    remove: (widgetId: string) => void;
};

declare global {
    interface Window {
        turnstile?: TurnstileApi;
    }
}

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            navigation: SharedNavGroup[];
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}
