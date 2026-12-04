import { useEffect, useId, useMemo, useRef, useState, type KeyboardEvent } from 'react';
import { IconCheck, IconSearch } from '@tabler/icons-react';
import { cn } from 'cn';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { useTranslator } from '@/lib/t';

import { SelectButton, type StaticOption, type StaticSelectProps } from '@/components/StaticSelect';

const SEARCHABLE_FROM = 10;

export default function StaticSelectList({ options, value, onValueChange, placeholder, size = 'default', name, disabled, className, contentClassName, 'aria-invalid': invalid, defaultOpen = false, ...button }: StaticSelectProps & { defaultOpen?: boolean }) {
    const t = useTranslator();
    const [open, setOpen] = useState(defaultOpen);
    const [query, setQuery] = useState('');
    const chosen = options.find((option) => option.value === (value ?? ''));
    const searchable = options.length >= SEARCHABLE_FROM;

    const sections = useMemo(() => {
        const wanted = query.trim().toLowerCase();
        const listed = wanted === '' ? options : options.filter((option) => option.label.toLowerCase().includes(wanted));

        return listed.reduce<{ group: string | null; options: StaticOption[] }[]>((all, option) => {
            const group = option.group ?? null;
            const last = all.at(-1);

            if (last !== undefined && last.group === group) {
                last.options.push(option);
            } else {
                all.push({ group, options: [option] });
            }

            return all;
        }, []);
    }, [options, query]);

    const listed = useMemo(() => sections.flatMap((section) => section.options).filter((option) => option.disabled !== true), [sections]);
    const [active, setActive] = useState<string | null>(null);
    const list = useRef<HTMLDivElement>(null);
    const fallbackId = useId();
    const listId = `${button.id ?? fallbackId}-list`;

    useEffect(() => {
        if (open) {
            setActive(listed.some((option) => option.value === (value ?? '')) ? (value ?? '') : (listed[0]?.value ?? null));
        }
    }, [open, listed, value]);

    useEffect(() => {
        if (open && active !== null) {
            list.current?.querySelector(`[data-option="${CSS.escape(active)}"]`)?.scrollIntoView({ block: 'nearest' });
        }
    }, [open, active]);

    const pick = (next: string) => {
        setOpen(false);
        setQuery('');

        if (next !== (value ?? '')) {
            onValueChange(next);
        }
    };

    const move = (event: KeyboardEvent) => {
        const at = listed.findIndex((option) => option.value === active);
        const to = { ArrowDown: at + 1, ArrowUp: at - 1, Home: 0, End: listed.length - 1 }[event.key];

        if (to !== undefined) {
            event.preventDefault();
            setActive(listed[Math.min(Math.max(to, 0), listed.length - 1)]?.value ?? null);
        } else if (event.key === 'Enter' && active !== null) {
            event.preventDefault();
            pick(active);
        }
    };

    return (
        <Popover
            open={open}
            onOpenChange={(next) => {
                setOpen(next);

                if (!next) {
                    setQuery('');
                }
            }}
        >
            <PopoverTrigger asChild disabled={disabled}>
                <SelectButton {...button} chosen={chosen} placeholder={placeholder} size={size} value={value} disabled={disabled} className={className} aria-invalid={invalid} aria-expanded={open} aria-controls={open ? listId : undefined} />
            </PopoverTrigger>
            {name === undefined ? null : <input type="hidden" name={name} value={value ?? ''} />}
            <PopoverContent
                align="start"
                sideOffset={2}
                data-slot="static-select-content"
                className={cn(
                    'w-auto min-w-(--radix-popover-trigger-width) max-w-[calc(100vw-var(--spacing)*4)] gap-0 p-0',
                    searchable ? 'flex max-h-80 w-(--radix-popover-trigger-width) min-w-60 flex-col overflow-hidden' : null,
                    contentClassName,
                )}
            >
                <div className="flex min-h-0 flex-col" onKeyDown={move}>
                    {searchable ? (
                        <div className="shrink-0 border-b p-2">
                            <div className="flex h-control items-center gap-2 rounded-md border border-input bg-background px-2.5 focus-within:border-focus focus-within:shadow-focus-input">
                                <IconSearch aria-hidden="true" className="size-4 shrink-0 text-muted-foreground" />
                                <input
                                    autoFocus
                                    value={query}
                                    onChange={(event) => setQuery(event.target.value)}
                                    placeholder={t('ui.select_search')}
                                    aria-label={t('ui.select_search')}
                                    aria-controls={listId}
                                    aria-activedescendant={active === null ? undefined : `${listId}-${active}`}
                                    className="h-full min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-gray-700"
                                />
                            </div>
                        </div>
                    ) : null}
                    {sections.length === 0 ? (
                        <p className="px-4 py-6 text-center text-copy text-muted-foreground">{t('ui.select_no_results', { query: query.trim() })}</p>
                    ) : (
                        <div
                            ref={list}
                            id={listId}
                            role="listbox"
                            tabIndex={searchable ? -1 : 0}
                            autoFocus={!searchable}
                            aria-activedescendant={active === null ? undefined : `${listId}-${active}`}
                            className={cn('space-y-0.5 p-2 outline-none', searchable ? 'min-h-0 overflow-y-auto' : 'max-h-80 overflow-y-auto')}
                        >
                            {sections.map((section, index) => (
                                <div key={section.group ?? `ungrouped-${index}`} role="group" aria-label={section.group ?? undefined} className="space-y-0.5">
                                    {section.group === null ? null : <div className="px-2 pt-2 pb-1 text-label-12 text-muted-foreground">{section.group}</div>}
                                    {section.options.map((option) => (
                                        <div
                                            key={option.value}
                                            id={`${listId}-${option.value}`}
                                            role="option"
                                            aria-selected={option.value === (value ?? '')}
                                            aria-disabled={option.disabled || undefined}
                                            data-option={option.value}
                                            data-active={option.value === active || undefined}
                                            onPointerMove={() => (option.disabled ? undefined : setActive(option.value))}
                                            onClick={() => (option.disabled ? undefined : pick(option.value))}
                                            className="flex min-h-control cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-sm select-none data-active:bg-gray-alpha-200 data-active:text-primary aria-disabled:cursor-not-allowed aria-disabled:opacity-50 max-sm:min-h-11"
                                        >
                                            <span className="flex size-4 shrink-0 items-center justify-center">
                                                {option.value === (value ?? '') ? <IconCheck aria-hidden="true" className="size-4" /> : null}
                                            </span>
                                            <span className="min-w-0 flex-1">{option.label}</span>
                                        </div>
                                    ))}
                                </div>
                            ))}
                        </div>
                    )}
                </div>
            </PopoverContent>
        </Popover>
    );
}
