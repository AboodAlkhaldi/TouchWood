import { useState } from 'react';
import { IconX } from '@tabler/icons-react';
import { ImageBox } from '@/components/content/image-box';
import { SortableList } from '@/components/content/sortable';
import { Button } from '@/components/ui/button';
import { FieldDescription, FieldError, FieldLegend, FieldSet } from '@/components/ui/field';
import { useTranslator } from '@/lib/t';
import type { ContentImageData } from '@/types/generated/Modules/Content/Presentation/Http/Resource';

/*
| A published item's photos (content.md §1.13; a partner's, changes-2026-12.md §2.2): a grid dragged into order, a new one
| uploaded into the box under it, each removable, 20 at most. The projects' words (`content::admin_projects`).
*/

/** The photos: a grid dragged into order, a new one uploaded into the box under it, each removable. */
export function PhotosField({ photos, onChange, kind, store, error, helper }: { photos: ContentImageData[]; onChange: (photos: ContentImageData[]) => void; kind: string; store: string; error?: string; helper?: string }) {
    const t = useTranslator();
    // A fresh box after each upload: it holds only the file being added.
    const [round, setRound] = useState(0);

    return (
        <FieldSet className="min-w-0" data-test="photos">
            <FieldLegend variant="label">{t('content::admin_projects.fields.photos')}</FieldLegend>
            <FieldDescription>{helper ?? t('content::admin_projects.fields.photos_helper')}</FieldDescription>
            {photos.length === 0 ? (
                <p className="text-copy-14 text-muted-foreground">{t('content::admin_projects.fields.no_photos')}</p>
            ) : (
                <SortableList
                    layout="grid"
                    testPrefix="photo"
                    items={photos.map((photo, index) => ({
                        id: photo.id,
                        label: t('content::admin_projects.fields.photo', { number: index + 1 }),
                        content: photo.thumbnail ? <img src={photo.thumbnail} alt="" className="aspect-square w-full rounded-md object-cover" /> : <span className="text-copy-13 break-all text-muted-foreground">{photo.name}</span>,
                        extra: (
                            <Button type="button" variant="ghost" size="icon-sm" aria-label={t('content::admin_documents.fields.remove_named', { name: t('content::admin_projects.fields.photo', { number: index + 1 }) })} onClick={() => onChange(photos.filter((each) => each.id !== photo.id))} data-test={`remove-photo-${index}`}>
                                <IconX aria-hidden="true" />
                            </Button>
                        ),
                    }))}
                    onChange={(ids) => onChange(ids.flatMap((id) => photos.filter((photo) => photo.id === id)))}
                />
            )}
            {error ? <FieldError>{error}</FieldError> : null}
            {photos.length >= 20 ? (
                <p className="text-copy-14 text-muted-foreground">{t('content::admin_projects.fields.photos_full')}</p>
            ) : (
                <ImageBox
                    key={round}
                    id="add-photo"
                    label={t('content::admin_projects.fields.add_photo')}
                    kind={kind}
                    store={store}
                    image={null}
                    onChange={(image) => {
                        if (image !== null && !photos.some((photo) => photo.id === image.id)) {
                            onChange([...photos, image]);
                        }

                        setRound((was) => was + 1);
                    }}
                />
            )}
        </FieldSet>
    );
}
