import { Link, usePage } from '@inertiajs/react';
import {
    ArrowLeftRight,
    BookOpen,
    CalendarDays,
    ChartAreaIcon,
    FileArchive,
    FileBadge,
    LayoutDashboard,
    Library,
    User,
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
import { dashboard, kegiatan, profileEdit, users } from '@/routes/admin';
import { index as booksIndex } from '@/routes/books';
import { index as borrowingsIndex } from '@/routes/borrowings';
import { index as documentsIndex } from '@/routes/documents';
import { index as membersIndex } from '@/routes/members';
import { index as statsIndex } from '@/routes/stats/index';
import { create as sertifikatCreate } from '@/routes/users/sertifikat';
import type { NavItem } from '@/types';

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const { auth } = usePage().props;
    const isAdmin = auth.user?.role === 'admin';

    const coreNavItems: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutDashboard,
        },
        {
            title: 'Sirkulasi',
            href: borrowingsIndex(),
            icon: ArrowLeftRight,
        },
        {
            title: 'Katalog Buku',
            href: booksIndex(),
            icon: BookOpen,
        },
        {
            title: 'Anggota',
            href: membersIndex(),
            icon: Users,
        },
    ];

    const sideNavItems: NavItem[] = [
        {
            title: 'Kegiatan',
            href: kegiatan(),
            icon: CalendarDays,
        },
        {
            title: 'Dokumen',
            href: documentsIndex(),
            icon: FileArchive,
        },
        {
            title: 'Statistik Tahunan',
            href: statsIndex(),
            icon: ChartAreaIcon,
        },
        ...(isAdmin
            ? [
                  {
                      title: 'Profil & Aturan',
                      href: profileEdit(),
                      icon: Library,
                  },
              ]
            : []),
        ...(isAdmin
            ? [
                  {
                      title: 'Operator',
                      href: users(),
                      icon: User,
                  },
              ]
            : auth.user
              ? [
                    {
                        title: 'Sertifikat Saya',
                        href: sertifikatCreate(auth.user.id),
                        icon: FileBadge,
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

            <SidebarContent className="gap-4">
                <NavMain label="Layanan Utama" items={coreNavItems} />
                <NavMain label="Publikasi & Akreditasi" items={sideNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
