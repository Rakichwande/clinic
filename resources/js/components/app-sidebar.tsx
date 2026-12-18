import { Link, usePage } from '@inertiajs/react';
import {
    BookOpen,
    ClipboardList,
    FolderGit2,
    LayoutGrid,
    ListOrdered,
    Package,
    Receipt,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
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
import { dashboard } from '@/routes';
import { index as billingIndex } from '@/routes/billing';
import { index as laboratoryIndex } from '@/routes/laboratory';
import { index as patientsIndex } from '@/routes/patients';
import { index as pharmacyIndex } from '@/routes/pharmacy';
import { index as queueIndex } from '@/routes/queue';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Users',
        href: usersIndex(),
        icon: Users,
    },
    {
        title: 'Reception',
        href: patientsIndex(),
        icon: Users,
    },
    {
        title: 'Queue',
        href: queueIndex(),
        icon: ListOrdered,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    const { auth } = usePage().props;
    const navItems = [
        ...mainNavItems,
        ...(auth.canViewBilling
            ? [
                  {
                      title: 'Billing',
                      href: billingIndex(),
                      icon: Receipt,
                  },
              ]
            : []),
        ...(auth.canViewLaboratory
            ? [
                  {
                      title: 'Laboratory',
                      href: laboratoryIndex(),
                      icon: ClipboardList,
                  },
              ]
            : []),
        ...(auth.canViewPharmacy
            ? [
                  {
                      title: 'Pharmacy',
                      href: pharmacyIndex(),
                      icon: Package,
                  },
              ]
            : []),
    ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
