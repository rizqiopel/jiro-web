import type { TranslationKey } from '@/lib/i18n';

export const activityEventLabels: Record<string, TranslationKey> = {
    'auth.login': 'Signed in',
    'auth.logout': 'Signed out',
    'auth.two-factor-enabled': 'Two-factor enabled',
    'auth.two-factor-confirmed': 'Two-factor confirmed',
    'auth.two-factor-disabled': 'Two-factor disabled',
    'entry.created': 'Content entry created',
    'entry.updated': 'Content entry updated',
    'entry.published': 'Content entry published',
    'entry.deleted': 'Content entry deleted',
    'taxonomy.created': 'Taxonomy created',
    'taxonomy.updated': 'Taxonomy updated',
    'taxonomy.deleted': 'Taxonomy deleted',
    'media.uploaded': 'Media uploaded',
    'media.updated': 'Media details updated',
    'media.deleted': 'Media deleted',
    'menu.updated': 'Navigation menu updated',
    'site_settings.updated': 'Public site settings updated',
    'seo.settings_updated': 'SEO & indexing settings updated',
    'seo.urls_submitted': 'URLs submitted for instant indexing',
    'ai.draft_generated': 'AI content draft generated',
    'ai.internal_links_applied': 'Auto internal links applied',
    'ai.cover_generated': 'AI cover image generated',
    'madrasah.updated': 'Madrasah module updated',
    'theme.activated': 'Public theme activated',
    'theme.created': 'Custom theme created',
    'theme.updated': 'Custom theme updated',
    'theme.deleted': 'Custom theme deleted',
    'user.created': 'User created',
    'user.updated': 'User updated',
    'user.password-link-sent': 'Password reset link sent',
    'profile.updated': 'Profile updated',
    'profile.password-updated': 'Password updated',
    'profile.deleted': 'Profile deleted',
    'sessions.other-revoked': 'Other sessions revoked',
    'role.created': 'Role created',
    'role.updated': 'Role updated',
    'role.deleted': 'Role deleted',
    'settings.updated': 'Application settings updated',
};

export function getActivityEventLabel(
    event: string,
    t: (key: TranslationKey) => string,
): string {
    return Object.hasOwn(activityEventLabels, event)
        ? t(activityEventLabels[event])
        : event;
}
