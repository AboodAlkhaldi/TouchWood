import type { ReactNode } from 'react';
import { cn } from 'cn';
import { Alert, AlertDescription } from '@/components/ui/alert';

/*
| A message in the page, next to what it describes, on the Alert: it stays until its cause is gone, has no close
| button and holds at most one action. A plain note says role="note"; only one that appears after something the
| person did announces itself (`alert`).
*/

export type NoteVariant = 'default' | 'secondary' | 'success' | 'warning' | 'error';

const VARIANT: Record<NoteVariant, 'info' | 'default' | 'success' | 'warning' | 'destructive'> = {
    default: 'info',
    secondary: 'default',
    success: 'success',
    warning: 'warning',
    error: 'destructive',
};

type NoteProps = {
    variant?: NoteVariant;
    /** 1-2 Title Case words naming the topic. No period. */
    label?: ReactNode;
    children: ReactNode;
    /** One inline action, never two. */
    action?: ReactNode;
    size?: 'small' | 'medium';
    /** Announce it: for a message that appears after something the person did. */
    alert?: boolean;
    className?: string;
    /** For a field that the note describes (aria-describedby). */
    id?: string;
    'data-test'?: string;
};

export function Note({ variant = 'default', label, children, action, size = 'medium', alert = false, className, ...rest }: NoteProps) {
    return (
        <Alert {...rest} variant={VARIANT[variant]} role={alert ? 'alert' : 'note'} action={action} className={cn(size === 'small' ? 'py-2' : undefined, className)}>
            <AlertDescription className={size === 'small' ? 'text-copy-13' : 'text-copy-14'}>
                {label === undefined ? null : <span className="me-1 font-semibold">{label}:</span>}
                {children}
            </AlertDescription>
        </Alert>
    );
}
