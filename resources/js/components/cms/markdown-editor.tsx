import {
    Bold,
    Code,
    Heading2,
    Heading3,
    ImageIcon,
    Italic,
    Link2,
    List,
    Quote,
} from 'lucide-react';
import { useRef, useState } from 'react';
import { MediaPickerDialog } from '@/components/cms/media-picker-dialog';
import { Button } from '@/components/ui/button';
import { useI18n } from '@/lib/i18n';
import type { MediaItem } from '@/types/cms';

type Props = {
    id: string;
    name: string;
    value: string;
    onChange: (next: string) => void;
    canUploadMedia?: boolean;
    disabled?: boolean;
};

export function MarkdownEditor({
    id,
    name,
    value,
    onChange,
    canUploadMedia = true,
    disabled = false,
}: Props) {
    const { t } = useI18n();
    const textareaRef = useRef<HTMLTextAreaElement>(null);
    const [pickerOpen, setPickerOpen] = useState(false);

    const insertAround = (prefix: string, suffix = '', placeholder = '') => {
        const el = textareaRef.current;
        if (!el) {
            onChange(`${value}${prefix}${placeholder}${suffix}`);
            return;
        }
        const start = el.selectionStart ?? value.length;
        const end = el.selectionEnd ?? value.length;
        const selected = value.slice(start, end) || placeholder;
        const next = `${value.slice(0, start)}${prefix}${selected}${suffix}${value.slice(end)}`;
        onChange(next);
        requestAnimationFrame(() => {
            el.focus();
            const cursor = start + prefix.length + selected.length;
            el.setSelectionRange(cursor, cursor);
        });
    };

    const handleInsertMedia = (media: MediaItem) => {
        if (media.is_image) {
            const alt = media.alt_text || media.original_name;
            insertAround(`\n![${alt}](${media.url})\n`);
        } else {
            insertAround(`[${media.original_name}](${media.url})`);
        }
    };

    return (
        <div className="overflow-hidden rounded-lg border border-input bg-background">
            <div className="flex flex-wrap items-center gap-1 border-b bg-muted/40 p-1.5">
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label="Heading 2"
                    onClick={() => insertAround('\n## ', '', 'Subjudul')}
                >
                    <Heading2 className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label="Heading 3"
                    onClick={() => insertAround('\n### ', '', 'Bagian')}
                >
                    <Heading3 className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label="Bold"
                    onClick={() => insertAround('**', '**', 'teks tebal')}
                >
                    <Bold className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label="Italic"
                    onClick={() => insertAround('*', '*', 'teks miring')}
                >
                    <Italic className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label={t('Bulleted list')}
                    onClick={() => insertAround('\n- ', '', 'poin daftar')}
                >
                    <List className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label={t('Quote')}
                    onClick={() => insertAround('\n> ', '', 'kutipan')}
                >
                    <Quote className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label={t('Insert link')}
                    onClick={() =>
                        insertAround('[', '](https://)', 'teks tautan')
                    }
                >
                    <Link2 className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    disabled={disabled}
                    aria-label={t('Code block')}
                    onClick={() => insertAround('`', '`', 'kode')}
                >
                    <Code className="size-4" />
                </Button>
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={disabled}
                    className="ms-auto"
                    onClick={() => setPickerOpen(true)}
                >
                    <ImageIcon className="size-4" />
                    {t('Insert media')}
                </Button>
            </div>

            <textarea
                ref={textareaRef}
                id={id}
                name={name}
                value={value}
                disabled={disabled}
                onChange={(e) => onChange(e.target.value)}
                rows={16}
                placeholder={t(
                    'Write content in Markdown. Use headings (##), lists, links, and media.',
                )}
                className="w-full resize-y bg-background px-3.5 py-3 font-mono text-sm leading-relaxed outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
            />

            <MediaPickerDialog
                open={pickerOpen}
                onOpenChange={setPickerOpen}
                allowedType="all"
                canUpload={canUploadMedia}
                onSelect={handleInsertMedia}
            />
        </div>
    );
}
