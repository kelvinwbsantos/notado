import { Breadcrumbs } from '@/components/breadcrumbs';
import { PeopleSearch } from '@/components/people-search';
import { ThemeToggle } from '@/components/theme-toggle';
import { Badge } from '@/components/ui/badge';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-3 border-b bg-card px-4 md:h-20 md:px-10">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <div className="hidden min-w-0 md:block">
                    <Breadcrumbs breadcrumbs={breadcrumbs} />
                </div>
            </div>
            <div className="flex items-center gap-2 md:gap-3">
                <ThemeToggle />
                <Badge
                    variant="outline"
                    className="hidden rounded-full px-3 py-1.5 font-normal lg:inline-flex"
                >
                    Acme · Espaço de trabalho
                </Badge>
                <PeopleSearch />
            </div>
        </header>
    );
}
