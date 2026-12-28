import type { MediaItem } from '@/types/cms';

export type MadrasahUnitItem = {
    id: number;
    name: string;
    slug: string;
    level: string;
    accreditation: string | null;
    headmaster: string | null;
    summary: string | null;
    description_markdown: string | null;
    featured_programs: string[] | null;
    facilities: string[] | null;
    hero_media_id: number | null;
    hero_media?: MediaItem | null;
    sort_order: number;
    is_active: boolean;
    staff_count?: number;
};

export type MadrasahStaffItem = {
    id: number;
    name: string;
    position: string;
    group_type: 'yayasan' | 'pimpinan' | 'guru' | 'staf_tu';
    unit_id: number | null;
    unit?: { id: number; name: string; level: string } | null;
    subject_or_role: string | null;
    bio: string | null;
    photo_media_id: number | null;
    photo_media?: MediaItem | null;
    sort_order: number;
    is_active: boolean;
};

export type MadrasahAnnouncementItem = {
    id: number;
    title: string;
    slug: string;
    excerpt: string | null;
    content_markdown: string | null;
    attachment_media_id: number | null;
    attachment_media?: MediaItem | null;
    is_pinned: boolean;
    status: 'draft' | 'published';
    published_at: string | null;
    author?: { id: number; name: string } | null;
};

export type MadrasahEventItem = {
    id: number;
    title: string;
    slug: string;
    category: string;
    location: string | null;
    starts_at: string;
    ends_at: string | null;
    description: string | null;
    is_published: boolean;
};

export type MadrasahAdmissionStep = {
    title: string;
    description: string;
};

export type MadrasahAdmissionData = {
    id: number;
    academic_year: string;
    is_open: boolean;
    headline: string | null;
    summary: string | null;
    registration_mode: 'whatsapp' | 'form' | 'hybrid';
    committee_whatsapp: string | null;
    brochure_media_id: number | null;
    brochure_media?: MediaItem | null;
    flow_steps: MadrasahAdmissionStep[] | null;
    requirements: string[] | null;
    schedule_notes: string | null;
};

export type MadrasahApplicantItem = {
    id: number;
    unit_id: number | null;
    unit?: { id: number; name: string; level: string } | null;
    student_name: string;
    guardian_name: string;
    whatsapp_number: string;
    email: string | null;
    previous_school: string | null;
    notes: string | null;
    status: 'new' | 'reviewed' | 'accepted' | 'archived';
    created_at: string;
};

export type MadrasahAlbumMediaItem = {
    id: number;
    album_id: number;
    type: 'photo' | 'youtube';
    media_id: number | null;
    media?: MediaItem | null;
    youtube_url: string | null;
    caption: string | null;
    sort_order: number;
};

export type MadrasahAlbumData = {
    id: number;
    title: string;
    slug: string;
    description: string | null;
    event_date: string | null;
    cover_media_id: number | null;
    cover_media?: MediaItem | null;
    is_published: boolean;
    items: MadrasahAlbumMediaItem[];
};

export type MadrasahBankAccount = {
    bank: string;
    account_number: string;
    account_name: string;
};

export type MadrasahDonationProgramData = {
    id: number;
    title: string;
    slug: string;
    summary: string | null;
    description_markdown: string | null;
    bank_accounts: MadrasahBankAccount[] | null;
    qris_media_id: number | null;
    qris_media?: MediaItem | null;
    whatsapp_confirmation: string | null;
    is_active: boolean;
    sort_order: number;
};
