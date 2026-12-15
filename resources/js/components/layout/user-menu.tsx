import { useForm, usePage } from '@inertiajs/react';
import {
    CaretUpDownIcon,
    CircleNotchIcon,
    KeyIcon,
    SignOutIcon,
} from '@phosphor-icons/react';
import { destroy } from '@/actions/App/Http/Controllers/Auth/LoginController';
import { edit as editPassword } from '@/actions/App/Http/Controllers/Settings/PasswordController';
import { Avatar } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

type UserMenuProps = {
    collapsed?: boolean;
};

export function UserMenu({ collapsed = false }: UserMenuProps) {
    const { auth } = usePage().props;
    const logoutForm = useForm({});
    const user = auth.user;

    if (!user) {
        return null;
    }

    function handleLogout(): void {
        logoutForm.post(destroy.url());
    }

    return (
        <DropdownMenu className="w-full">
            <DropdownMenuTrigger
                aria-label={`Account menu for ${user.name}`}
                title={collapsed ? user.name : undefined}
                className="flex w-full items-center overflow-hidden rounded-lg px-1.5 py-1.5 text-left transition-colors hover:bg-foreground/5 focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30"
            >
                <Avatar src={user.avatar} name={user.name} size="md" />

                <span
                    aria-hidden={collapsed || undefined}
                    className={cn(
                        'flex min-w-0 flex-1 items-center gap-2 overflow-hidden whitespace-nowrap transition-[max-width,opacity,margin] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                        collapsed
                            ? 'ml-0 max-w-0 opacity-0'
                            : 'ml-2.5 max-w-48 opacity-100',
                    )}
                >
                    <span className="flex min-w-0 flex-1 flex-col leading-tight">
                        <span className="truncate text-sm font-medium text-foreground">
                            {user.name}
                        </span>
                        <span className="truncate font-mono text-[11px] text-foreground/50">
                            @{user.username}
                        </span>
                    </span>
                    <CaretUpDownIcon
                        size={14}
                        aria-hidden="true"
                        className="shrink-0 text-foreground/45"
                    />
                </span>
            </DropdownMenuTrigger>

            <DropdownMenuContent
                side={collapsed ? 'right' : 'top'}
                align={collapsed ? 'end' : 'start'}
                className={collapsed ? 'w-60' : 'w-full min-w-56'}
            >
                <DropdownMenuLabel className="flex items-center gap-2.5">
                    <Avatar src={user.avatar} name={user.name} size="sm" />
                    <div className="flex min-w-0 flex-1 flex-col">
                        <span className="truncate text-sm font-medium text-foreground">
                            {user.name}
                        </span>
                        <span className="truncate font-mono text-[11px] text-foreground/50">
                            {user.email}
                        </span>
                    </div>
                </DropdownMenuLabel>

                <DropdownMenuSeparator />

                <DropdownMenuItem
                    href={editPassword.url()}
                    leadingIcon={<KeyIcon size={16} />}
                >
                    Change password
                </DropdownMenuItem>

                <DropdownMenuSeparator />

                <DropdownMenuItem
                    variant="destructive"
                    disabled={logoutForm.processing}
                    closeOnSelect={false}
                    onSelect={handleLogout}
                    leadingIcon={
                        logoutForm.processing ? (
                            <CircleNotchIcon
                                size={16}
                                className="animate-spin"
                            />
                        ) : (
                            <SignOutIcon size={16} />
                        )
                    }
                >
                    {logoutForm.processing ? 'Signing out...' : 'Log out'}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
