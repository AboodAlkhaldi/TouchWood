import { forwardRef, lazy, Suspense, useState, type ComponentProps, type KeyboardEvent } from 'react';
import { IconChevronDown } from '@tabler/icons-react';
import { cn } from 'cn';

export type StaticOption = {
    value: string;
    label: string;
    /** Heads its run of options. */
    group?: string;
    disabled?: boolean;
};

export type StaticSelectProps = Omit<ComponentProps<'button'>, 'value' | 'onChange' | 'children'> & {
    options: StaticOption[];
    value: string | null | undefined;
    onValueChange: (value: string) => void;
    placeholder?: string;
    size?: 'default' | 'sm';
    /** Sends the value with a plain form submit. */
    name?: string;
    contentClassName?: string;
};

type ButtonProps = Omit<ComponentProps<'button'>, 'value' | 'children'> & {
    chosen: StaticOption | undefined;
    placeholder?: string;
    size?: 'default' | 'sm';
    value: string | null | undefined;
};

export const SelectButton = forwardRef<HTMLButtonElement, ButtonProps>(function SelectButton({ chosen, placeholder, size = 'default', value, disabled, className, ...button }, ref) {
    return (
        <button
            ref={ref}
            type="button"
            role="combobox"
            aria-haspopup="listbox"
            aria-expanded={false}
            data-slot="static-select"
            data-size={size}
            data-value={value ?? ''}
            disabled={disabled}
            className={cn(
                'flex w-full min-w-0 items-center gap-1 rounded-md border border-input bg-background px-3 text-start text-sm outline-none',
                'h-control data-[size=sm]:h-control-sm',
                'hover-control:border-gray-alpha-500 focus-visible:border-focus focus-visible:shadow-focus-input',
                'aria-invalid:border-red-800 aria-invalid:shadow-error-input',
                'disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-muted-foreground',
                className,
            )}
            {...button}
        >
            <span className={cn('min-w-0 flex-1 truncate', chosen === undefined && 'text-muted-foreground')}>{chosen?.label ?? placeholder ?? ''}</span>
            {disabled ? null : <IconChevronDown aria-hidden="true" className="size-4 shrink-0 text-muted-foreground" />}
        </button>
    );
});

const load = () => import('@/components/StaticSelectList');

/** Fetches the list's code ahead of the first open, once the page has nothing else to do. */
export function preloadStaticSelect(): void {
    const idle = window.requestIdleCallback ?? ((run: () => void) => window.setTimeout(run, 1500));
    idle(() => void load());
}
const StaticSelectList = lazy(load);

/*
| One of a fixed list sent with the page: a button that opens the list, with a search inside from ten options. The
| page carries only the button; the list and its positioning load the first time it is asked for (or the pointer
| comes near it), which keeps every page that has a select inside its JavaScript budget.
*/
export function StaticSelect(props: StaticSelectProps) {
    const [wanted, setWanted] = useState<'no' | 'closed' | 'open'>('no');
    const { options, value, onValueChange, placeholder, size, name, contentClassName, ...button } = props;
    const chosen = options.find((option) => option.value === (value ?? ''));

    const plain = (
        <>
            <SelectButton
                {...button}
                chosen={chosen}
                placeholder={placeholder}
                size={size}
                value={value}
                onPointerEnter={(event) => {
                    button.onPointerEnter?.(event);
                    void load();
                }}
                onFocus={(event) => {
                    button.onFocus?.(event);
                    void load();
                }}
                onClick={(event) => {
                    button.onClick?.(event);
                    setWanted('open');
                }}
                onKeyDown={(event: KeyboardEvent<HTMLButtonElement>) => {
                    button.onKeyDown?.(event);

                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        event.preventDefault();
                        setWanted('open');
                    }
                }}
            />
            {name === undefined ? null : <input type="hidden" name={name} value={value ?? ''} />}
        </>
    );

    if (wanted === 'no') {
        return plain;
    }

    return (
        <Suspense fallback={plain}>
            <StaticSelectList {...props} defaultOpen={wanted === 'open'} autoFocus />
        </Suspense>
    );
}
