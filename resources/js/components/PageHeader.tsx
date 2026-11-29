import { Fragment, type ReactNode } from 'react';
import { Link } from '@inertiajs/react';
import {
    Breadcrumb,
    BreadcrumbEllipsis,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { useTranslator } from '@/lib/t';

export type Crumb = {
    label: string;
    href?: string;
};

type Props = {
    items: Crumb[];
    /** On a phone: the page alone, or the step above it too with the rest folded into a menu. */
    phoneTrail?: 'page' | 'lastTwo';
    badge?: ReactNode;
    actions?: ReactNode;
};

/** Every page's first row: the breadcrumb names the page, its status beside it, its actions at the end. */
export function PageHeader({ items, phoneTrail = 'page', badge, actions }: Props) {
    const t = useTranslator();
    const phoneFrom = phoneTrail === 'lastTwo' ? Math.max(items.length - 2, 0) : items.length - 1;
    const folded = phoneTrail === 'lastTwo' ? items.slice(0, phoneFrom) : [];

    return (
        <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-3" data-test="page-header">
            <div className="flex min-w-0 flex-wrap items-center gap-3">
                <Breadcrumb aria-label={t('ui.breadcrumbs')} className="min-w-0">
                    <BreadcrumbList>
                        {folded.length > 0 ? (
                            <>
                                <BreadcrumbItem className="md:hidden">
                                    <DropdownMenu>
                                        <DropdownMenuTrigger className="rounded-md focus-visible:focus-ring" aria-label={t('ui.breadcrumbs_more')} data-test="trail-more">
                                            <BreadcrumbEllipsis />
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent align="start">
                                            {folded.map((crumb, index) =>
                                                crumb.href === undefined ? null : (
                                                    <DropdownMenuItem key={`${index}-${crumb.label}`} asChild>
                                                        <Link href={crumb.href}>{crumb.label}</Link>
                                                    </DropdownMenuItem>
                                                ),
                                            )}
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                </BreadcrumbItem>
                                <BreadcrumbSeparator className="md:hidden" />
                            </>
                        ) : null}
                        {items.map((crumb, index) => {
                            const last = index === items.length - 1;
                            const onPhone = index >= phoneFrom;

                            return (
                                <Fragment key={`${index}-${crumb.label}`}>
                                    {index > 0 ? <BreadcrumbSeparator className={onPhone ? undefined : 'hidden md:flex'} /> : null}
                                    <BreadcrumbItem className={onPhone ? 'min-w-0' : 'hidden md:inline-flex'}>
                                        {last || crumb.href === undefined ? (
                                            <BreadcrumbPage className="block truncate" data-test={last ? 'trail-page' : undefined}>
                                                {last ? (
                                                    <h1 className="inline text-heading-16 text-foreground">
                                                        <bdi>{crumb.label}</bdi>
                                                    </h1>
                                                ) : (
                                                    <bdi>{crumb.label}</bdi>
                                                )}
                                            </BreadcrumbPage>
                                        ) : (
                                            <BreadcrumbLink asChild>
                                                <Link href={crumb.href} className="block truncate">
                                                    <bdi>{crumb.label}</bdi>
                                                </Link>
                                            </BreadcrumbLink>
                                        )}
                                    </BreadcrumbItem>
                                </Fragment>
                            );
                        })}
                    </BreadcrumbList>
                </Breadcrumb>
                {badge}
            </div>
            {actions ? <div className="flex flex-wrap items-center gap-2">{actions}</div> : null}
        </div>
    );
}
