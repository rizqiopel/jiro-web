import {
    Bell,
    BookOpen,
    CircleHelp,
    ClipboardCheck,
    FileCode2,
    FileText,
    Globe,
    GraduationCap,
    HeartHandshake,
    History,
    ImageIcon,
    Images,
    KeyRound,
    LayoutDashboard,
    ListTree,
    Megaphone,
    Paintbrush,
    Palette,
    PenTool,
    SearchCheck,
    Settings,
    ShieldCheck,
    Tags,
    UserRound,
    Users,
} from 'lucide-react';
import { dashboard, documentation, help } from '@/routes';
import { index as activity } from '@/routes/activity';
import { index as aiStudio } from '@/routes/ai-studio';
import { edit as appearance } from '@/routes/appearance';
import { edit as applicationSettings } from '@/routes/application-settings';
import { edit as madrasahAdmissions } from '@/routes/madrasah/admissions';
import { index as madrasahAlbums } from '@/routes/madrasah/albums';
import { index as madrasahAnnouncements } from '@/routes/madrasah/announcements';
import { index as madrasahDonations } from '@/routes/madrasah/donations';
import { index as madrasahStaff } from '@/routes/madrasah/staff';
import { index as madrasahUnits } from '@/routes/madrasah/units';
import { index as media } from '@/routes/media';
import { edit as menus } from '@/routes/menus';
import { index as notifications } from '@/routes/notifications';
import { index as pages } from '@/routes/pages';
import { index as posts } from '@/routes/posts';
import { edit as profile } from '@/routes/profile';
import { index as roles } from '@/routes/roles';
import { edit as security } from '@/routes/security';
import { index as seo } from '@/routes/seo';
import { edit as siteSettings } from '@/routes/site-settings';
import { index as taxonomies } from '@/routes/taxonomies';
import { index as themes } from '@/routes/themes';
import { index as users } from '@/routes/users';
import type { NavItem } from '@/types';

type NavigationEntry = NavItem & { permission?: string; verified?: boolean };

export const workspaceNavigation: NavigationEntry[] = [
    {
        title: 'Overview',
        href: dashboard(),
        icon: LayoutDashboard,
        permission: 'dashboard.view',
        verified: true,
    },
    {
        title: 'Posts',
        href: posts(),
        icon: FileText,
        permission: 'entries.view',
        verified: true,
    },
    {
        title: 'Pages',
        href: pages(),
        icon: FileCode2,
        permission: 'entries.view',
        verified: true,
    },
    {
        title: 'Categories & Tags',
        href: taxonomies(),
        icon: Tags,
        permission: 'entries.view',
        verified: true,
    },
    {
        title: 'Media Library',
        href: media(),
        icon: ImageIcon,
        permission: 'media.view',
        verified: true,
    },
    {
        title: 'AI Content Studio',
        href: aiStudio(),
        icon: PenTool,
        permission: 'ai.generate',
        verified: true,
    },
    {
        title: 'Menus',
        href: menus(),
        icon: ListTree,
        permission: 'menus.manage',
        verified: true,
    },
    {
        title: 'Public Themes',
        href: themes(),
        icon: Paintbrush,
        permission: 'themes.manage',
        verified: true,
    },
    {
        title: 'SEO & Instant Indexing',
        href: seo(),
        icon: SearchCheck,
        permission: 'seo.manage',
        verified: true,
    },
];

export const madrasahNavigation: NavigationEntry[] = [
    {
        title: 'Educational Units',
        href: madrasahUnits(),
        icon: GraduationCap,
        permission: 'madrasah.manage',
        verified: true,
    },
    {
        title: 'Leaders, Teachers & Staff',
        href: madrasahStaff(),
        icon: Users,
        permission: 'madrasah.manage',
        verified: true,
    },
    {
        title: 'Announcements & Agenda',
        href: madrasahAnnouncements(),
        icon: Megaphone,
        permission: 'madrasah.manage',
        verified: true,
    },
    {
        title: 'Admissions (PPDB)',
        href: madrasahAdmissions(),
        icon: ClipboardCheck,
        permission: 'madrasah.manage',
        verified: true,
    },
    {
        title: 'Activity Gallery',
        href: madrasahAlbums(),
        icon: Images,
        permission: 'madrasah.manage',
        verified: true,
    },
    {
        title: 'Infaq, Wakaf & Donations',
        href: madrasahDonations(),
        icon: HeartHandshake,
        permission: 'madrasah.manage',
        verified: true,
    },
];

export const accountNavigation: NavigationEntry[] = [
    { title: 'Profile', href: profile(), icon: UserRound },
    { title: 'Security', href: security(), icon: ShieldCheck, verified: true },
    { title: 'Appearance', href: appearance(), icon: Palette, verified: true },
];

export const systemNavigation: NavigationEntry[] = [
    {
        title: 'Public Site Settings',
        href: siteSettings(),
        icon: Globe,
        permission: 'site_settings.manage',
        verified: true,
    },
    {
        title: 'Application Settings',
        href: applicationSettings(),
        icon: Settings,
        permission: 'settings.view',
        verified: true,
    },
    {
        title: 'Notifications',
        href: notifications(),
        icon: Bell,
        verified: true,
    },
    {
        title: 'Activity Log',
        href: activity(),
        icon: History,
        permission: 'activity.view',
        verified: true,
    },
    {
        title: 'Users',
        href: users(),
        icon: UserRound,
        permission: 'users.view',
        verified: true,
    },
    {
        title: 'Roles & Permissions',
        href: roles(),
        icon: KeyRound,
        permission: 'roles.view',
        verified: true,
    },
    { title: 'Help & Support', href: help(), icon: CircleHelp, verified: true },
];

export const documentationNavigation: NavigationEntry[] = [
    {
        title: 'Documentation',
        href: documentation(),
        icon: BookOpen,
        verified: true,
    },
];

export function visibleNavigation(
    items: NavigationEntry[],
    permissions: string[],
    verified: boolean,
) {
    return items.filter(
        (item) =>
            (!item.permission || permissions.includes(item.permission)) &&
            (!item.verified || verified),
    );
}
