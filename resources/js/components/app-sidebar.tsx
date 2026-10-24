import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    ChartColumn,
    Contact,
    Network,
    Plug,
    Sparkles,
    Users,
    Zap,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { show as adminJira } from '@/routes/admin/jira-connection';
import { index as adminPeople } from '@/routes/admin/people';
import { index as adminTeams } from '@/routes/admin/teams';
import { index as leadership } from '@/routes/leadership';
import { company, create, team } from '@/routes/recognitions';
import { index as triggers } from '@/routes/triggers';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { can } = usePage().props.auth;
    const mainNavItems: NavItem[] = [
        { title: 'Minha equipe', href: team(), icon: Users },
        { title: 'Na empresa', href: company(), icon: Building2 },
        ...(can.manageTeam
            ? [{ title: 'Gatilhos do gestor', href: triggers(), icon: Zap }]
            : []),
        ...(can.viewLeadership
            ? [
                  {
                      title: 'Visão da liderança',
                      href: leadership(),
                      icon: ChartColumn,
                  },
              ]
            : []),
        { title: 'Reconhecer alguém', href: create(), icon: Sparkles },
    ];
    const adminNavItems: NavItem[] = [
        { title: 'Equipes', href: adminTeams(), icon: Network },
        { title: 'Pessoas', href: adminPeople(), icon: Contact },
        { title: 'Jira', href: adminJira(), icon: Plug },
    ];

    return (
        <Sidebar collapsible="icon">
            <SidebarHeader className="pt-6">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="hover:bg-transparent active:bg-transparent"
                        >
                            <Link href={team()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <p className="px-2 text-xs text-sidebar-foreground/80 group-data-[collapsible=icon]:hidden">
                    O que faz a diferença merece ser visto.
                </p>
            </SidebarHeader>

            <SidebarContent className="pt-6">
                <NavMain label="Seu espaço" items={mainNavItems} />
                {can.administer && (
                    <NavMain label="Administração" items={adminNavItems} />
                )}
            </SidebarContent>

            <SidebarFooter className="border-t border-sidebar-border">
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
