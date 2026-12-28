import { Link, usePage } from '@inertiajs/react';
import {
    Activity,
    ClipboardList,
    LayoutGrid,
    ListOrdered,
    Package,
    Receipt,
    Stethoscope,
    Users,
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
import { dashboard } from '@/routes';
import { index as billingIndex } from '@/routes/billing';
import { index as consultationsIndex } from '@/routes/consultations';
import { index as laboratoryIndex } from '@/routes/laboratory';
import { index as patientsIndex } from '@/routes/patients';
import { index as pharmacyIndex } from '@/routes/pharmacy';
import { index as queueIndex } from '@/routes/queue';
import { index as triageIndex } from '@/routes/triage';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const dashboardNavItem: NavItem = {
    title: 'Dashboard',
    href: dashboard(),
    icon: LayoutGrid,
};

export function AppSidebar() {
    const { auth } = usePage().props;
    const canViewStandaloneQueue =
        auth.canViewQueue &&
        (auth.canViewPatients ||
            (!auth.canViewTriage && !auth.canViewConsultations));
    const navItems: NavItem[] = [
        dashboardNavItem,
        ...(auth.canViewPatients
            ? [
                  {
                      title: 'Reception',
                      href: patientsIndex(),
                      icon: Users,
                  },
              ]
            : []),
        ...(canViewStandaloneQueue
            ? [
                  {
                      title: 'Queue',
                      href: queueIndex(),
                      icon: ListOrdered,
                  },
              ]
            : []),
        ...(auth.canViewTriage
            ? [
                  {
                      title: 'Triage',
                      href: triageIndex(),
                      icon: Activity,
                  },
              ]
            : []),
        ...(auth.canViewConsultations
            ? [
                  {
                      title: 'Consultations',
                      href: consultationsIndex(),
                      icon: Stethoscope,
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
        ...(auth.canViewBilling
            ? [
                  {
                      title: 'Billing',
                      href: billingIndex(),
                      icon: Receipt,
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
        ...(auth.canViewUsers
            ? [
                  {
                      title: 'Users',
                      href: usersIndex(),
                      icon: Users,
                  },
              ]
            : []),
        ...(auth.isAdmin
            ? [
                  {
                      title: 'Setup',
                      href: '/setup',
                      icon: ClipboardList,
                  },
                  {
                      title: 'Branch access',
                      href: '/branch-access',
                      icon: Users,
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
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
