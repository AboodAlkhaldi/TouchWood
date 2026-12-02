import { Link, router, usePage } from '@inertiajs/react';
import { IconChevronDown, IconLogout, IconSettings } from '@tabler/icons-react';
import { choosePreference } from '@/components/Preferences';
import { ThemeMenuSwitcher } from '@/components/geist-only/ThemeSwitcher';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useTranslator } from '@/lib/t';
import type { SharedProps } from '@/types/page';

export function AppUserMenu() {
    const { viewer, theme } = usePage<SharedProps>().props;
    const t = useTranslator();

    const name = viewer?.name ?? t('admin.panel');
    const role = viewer?.roleLabel ?? t('admin.super_admin');

    const avatar = (
        <Avatar aria-hidden="true" className="size-7">
            {viewer?.avatarUrl ? <AvatarImage src={viewer.avatarUrl} alt="" /> : null}
            <AvatarFallback>{name.slice(0, 1)}</AvatarFallback>
        </Avatar>
    );

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className="flex h-9 items-center gap-1.5 rounded-full ps-1 pe-2 text-foreground outline-none hover:bg-gray-alpha-100 focus-visible:focus-ring aria-expanded:bg-gray-alpha-100"
                aria-label={name}
                data-test="person-menu"
            >
                {avatar}
                <IconChevronDown aria-hidden="true" className="size-4 text-muted-foreground" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="min-w-60">
                <DropdownMenuLabel className="flex items-center gap-2">
                    {avatar}
                    <span className="grid min-w-0 text-start">
                        <span className="truncate text-label-13 font-semibold text-foreground">{name}</span>
                        <span className="truncate text-label-12 text-muted-foreground">{role}</span>
                    </span>
                </DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuGroup>
                    <DropdownMenuItem asChild>
                        <Link href="/admin/account">
                            <IconSettings />
                            {t('admin.account_settings')}
                        </Link>
                    </DropdownMenuItem>
                </DropdownMenuGroup>
                <DropdownMenuSeparator />
                <ThemeMenuSwitcher value={theme.choice} onChange={(choice) => choosePreference('theme', choice, '/admin/preferences')} />
                <DropdownMenuSeparator />
                <DropdownMenuItem variant="destructive" onSelect={() => router.post('/admin/sign-out')}>
                    <IconLogout />
                    {t('admin.sign_out')}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
