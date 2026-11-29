import { useRef, useState } from 'react';
import { usePage } from '@inertiajs/react';
import { problemOf, type Rules, sentenceOf, subjectOf } from '@/lib/checks';
import { useTranslator } from '@/lib/t';
import type { SharedProps } from '@/types/page';

/*
| A form's boxes checked in the browser (frontend.md §1.7), for the shared fields (components/Fields.tsx) and any
| control that takes a `BoxCheck`. The rules and their words are lib/checks.ts; this is when each is said:
|
| - **nothing before Save**: typing in a box or leaving it says nothing, and Save is never out of reach;
| - **pressing Save** (`submit`) sends nothing while any box is wrong: every wrong box then says its rule, and the
|   focus goes to the first one;
| - **after that press**, each box follows its value as it is typed, so a fixed box falls silent at once.
|
| A refusal the server sent for a box belongs to the value it refused (b2b.md amendment 17): typing another value
| takes it away. The server still checks everything; this saves a round trip, never replaces one.
*/

export type Box = {
    /** The control's id: the focus goes there when Save finds it wrong, unless `focus` names another. */
    id: string;
    /**
     * The control the focus goes to when Save finds the box wrong, where a box is more than one control
     * and the one at fault differs - a moment's date button or its time box (lib/moments.ts).
     */
    focus?: string;
    /** The box's label, named as the sentence's subject. */
    label: string;
    value: string;
    rules: Rules;
    /** The words naming it in a sentence, when its label will not do ("Note (Optional)"). */
    subject?: string;
    /** Not checked while it is switched off - a period when "For Life" is ticked. */
    off?: boolean;
};

/** What one box needs from its form's checks. */
export type BoxCheck = {
    /** What the box says is wrong, or undefined: its own check once shown, else the server's refusal. */
    message: string | undefined;
    /** Whether that message is the box's own, said as it is typed - announced politely, not as an alert. */
    typed: boolean;
    required: boolean;
    /** Call as the person types in it. */
    onType: () => void;
    /** Call as the person leaves it; says nothing, as nothing is said before Save. */
    onLeave: () => void;
};

export type Checks = {
    /** One box's check; `refusal` is the server's answer for it, if any. */
    box: (id: string, refusal?: string) => BoxCheck;
    /** Why Save is out of reach: never, since wrong boxes are said when Save is pressed. */
    reason: string | undefined;
    /** Sends when every box passes; otherwise says every box's rule and focuses the first wrong one. */
    submit: (send: () => void) => void;
};

/**
 * @param fresh  Anything that changes when the form starts again - a dialog that stays on the page
 *   opening or closing (`open`): the boxes it said were wrong before are forgotten, as on a new form.
 */
export function useChecks(boxes: Box[], fresh?: unknown): Checks {
    const t = useTranslator();
    const { locale } = usePage<SharedProps>().props;
    const [pressed, setPressed] = useState(false);
    // What each box held when the form was last sent: the server's refusal is about that value, and
    // stands only while the box still holds it.
    const sent = useRef(new Map<string, string>());
    const [was, setWas] = useState(() => fresh);

    if (was !== fresh) {
        // Set while rendering, as React's docs do for state that follows a prop: no frame shows the
        // boxes of the form before. What was sent is kept: a refusal still belongs to its value.
        setWas(() => fresh);
        setPressed(false);
    }

    const problems = new Map<string, string>();

    for (const box of boxes) {
        const problem = box.off === true ? null : problemOf(box.value, box.rules);

        if (problem !== null) {
            problems.set(box.id, sentenceOf(problem, box.subject ?? subjectOf(box.label, locale), t, locale));
        }
    }

    return {
        box: (id, refusal) => {
            const box = boxes.find((each) => each.id === id);
            const own = pressed ? problems.get(id) : undefined;
            const held = sent.current.get(id);
            // A refusal the page arrived with, before anything was sent from it, stands as it is.
            const server = refusal !== undefined && refusal !== '' && (held === undefined || held === box?.value) ? refusal : undefined;

            return {
                message: own ?? server,
                typed: own !== undefined,
                required: box?.rules.required === true,
                onType: () => undefined,
                onLeave: () => undefined,
            };
        },
        reason: undefined,
        submit: (send) => {
            const wrong = boxes.filter((box) => problems.has(box.id));

            if (wrong.length === 0) {
                sent.current = new Map(boxes.map((box) => [box.id, box.value]));
                // A form emptied once it is saved (a password changed, a number confirmed) starts fresh.
                setPressed(false);
                send();

                return;
            }

            setPressed(true);
            document.getElementById(wrong[0]?.focus ?? wrong[0]?.id ?? '')?.focus();
        },
    };
}
