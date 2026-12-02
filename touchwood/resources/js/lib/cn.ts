import { createCn } from 'cn/config';

/*
| shadcn's class merger (`cn`), told about the type scale, the size tokens and the shadow names app.css defines.
| Unknown to it, `text-label-12` read as a colour (a badge given it lost its colour), `shadow-border-small` kept
| shadcn's own shadow beside it, and a Button given `size-9` kept its `size-control`, which won. Every `import { cn } from "cn"` is pointed here by vite.config.ts and tsconfig.json
| (tests/Architecture/ClassMergeTest keeps both lists in step with app.css).
*/

const TYPE_SCALE = /^(heading|label|copy|button)(-\d+)?$/;

const SPACING = ['control', 'control-sm', 'topbar', 'card', 'sidebar-row', 'sidebar-subrow'];

const SHADOWS = ['border', 'border-small', 'border-medium', 'border-large', 'tooltip', 'bar', 'menu', 'modal', 'focus-input', 'error-input'];

export const cn = createCn({
    extend: {
        theme: { spacing: SPACING },
        classGroups: {
            'font-size': [{ text: [(value: string) => TYPE_SCALE.test(value)] }],
            shadow: [{ shadow: SHADOWS }],
        },
    },
});
