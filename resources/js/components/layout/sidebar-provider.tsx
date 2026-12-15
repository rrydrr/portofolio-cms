import { router, usePage } from '@inertiajs/react';
import {
    createContext,
    useContext,
    useEffect,
    useState,
    type ReactNode,
} from 'react';

const SIDEBAR_COOKIE_NAME = 'sidebar_state';
const SIDEBAR_COOKIE_MAX_AGE = 60 * 60 * 24 * 365;

function persistSidebarOpen(nextOpen: boolean): void {
    try {
        document.cookie = `${SIDEBAR_COOKIE_NAME}=${nextOpen ? 'true' : 'false'}; path=/; max-age=${SIDEBAR_COOKIE_MAX_AGE}; SameSite=Lax`;
    } catch {
        // Ignore cookie write errors in restricted browsing contexts
    }
}

function isEditableElement(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    const tagName = target.tagName;

    return (
        tagName === 'INPUT' ||
        tagName === 'TEXTAREA' ||
        tagName === 'SELECT' ||
        target.isContentEditable
    );
}

type SidebarContextValue = {
    isCollapsed: boolean;
    isMobileOpen: boolean;
    toggleCollapsed: () => void;
    setCollapsed: (collapsed: boolean) => void;
    openMobile: () => void;
    closeMobile: () => void;
    toggleMobile: () => void;
};

const SidebarContext = createContext<SidebarContextValue | null>(null);

export function useSidebar(): SidebarContextValue {
    const context = useContext(SidebarContext);

    if (!context) {
        throw new Error('useSidebar must be used within <SidebarProvider>.');
    }

    return context;
}

type SidebarProviderProps = {
    children: ReactNode;
};

export function SidebarProvider({ children }: SidebarProviderProps) {
    const { sidebarOpen } = usePage().props;
    const [isCollapsed, setIsCollapsed] = useState<boolean>(() => !sidebarOpen);
    const [isMobileOpen, setIsMobileOpen] = useState<boolean>(false);

    function setCollapsed(nextCollapsed: boolean): void {
        setIsCollapsed(nextCollapsed);
        persistSidebarOpen(!nextCollapsed);
    }

    function toggleCollapsed(): void {
        setIsCollapsed((previous) => {
            const nextCollapsed = !previous;
            persistSidebarOpen(!nextCollapsed);

            return nextCollapsed;
        });
    }

    function openMobile(): void {
        setIsMobileOpen(true);
    }

    function closeMobile(): void {
        setIsMobileOpen(false);
    }

    function toggleMobile(): void {
        setIsMobileOpen((previous) => !previous);
    }

    useEffect(() => {
        function handleKeyDown(event: KeyboardEvent): void {
            if (
                (event.metaKey || event.ctrlKey) &&
                !event.altKey &&
                !event.shiftKey &&
                event.key.toLowerCase() === 'b' &&
                !isEditableElement(event.target)
            ) {
                event.preventDefault();
                setIsCollapsed((previous) => {
                    const nextCollapsed = !previous;
                    persistSidebarOpen(!nextCollapsed);

                    return nextCollapsed;
                });
            }
        }

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            window.removeEventListener('keydown', handleKeyDown);
        };
    }, []);

    useEffect(() => {
        return router.on('navigate', () => {
            setIsMobileOpen(false);
        });
    }, []);

    useEffect(() => {
        if (!isMobileOpen) {
            return;
        }

        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        function handleEscape(event: KeyboardEvent): void {
            if (event.key === 'Escape') {
                setIsMobileOpen(false);
            }
        }

        window.addEventListener('keydown', handleEscape);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', handleEscape);
        };
    }, [isMobileOpen]);

    return (
        <SidebarContext.Provider
            value={{
                isCollapsed,
                isMobileOpen,
                toggleCollapsed,
                setCollapsed,
                openMobile,
                closeMobile,
                toggleMobile,
            }}
        >
            {children}
        </SidebarContext.Provider>
    );
}
