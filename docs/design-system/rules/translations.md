# Translations

**Read when:** adding, moving or wording a text a page shows, or a message a Form Request or domain error sends to a page.
**Owns:** where words live, what reaches the browser, `t()`, the writing rules, Arabic wording.
**See also:** [pages.md](pages.md) · [forms.md](forms.md) · [docs/modules/frontend.md](../../../../docs/modules/frontend.md) §1.5, §1.10

## Where words live

- Laravel's lang files only: the app's `lang/{ar,en}/*.php` (`ui`, `admin`, `errors`) and each module's `src/Modules/{Name}/Presentation/lang/{ar,en}/*.php` (`access::auth`). No frontend translation files.
- A page names the files it reads (`self::WORDS`, passed to `Page::render`) and receives only those, plus `ui`, in its language.
- React reads them with `const t = useTranslator()`: `t('access::auth.sign_in')`, `t('ui.range', { from, to, total })`. Outside a component, `translate(translations, key)`.
- Enum labels and validation messages are written on the server. React never builds a label from an enum value, except for a closed set in a group of its own.
- A word belongs in `ui` when it is the design system's own (Cancel, Close, Previous, Next, the checks' sentences, the sidebar's screen-reader words); otherwise in the module's file. A module never copies a `ui` word.

## A module file

- Keys are `snake_case`, grouped by the part of the page (`fields`, `actions`, `toasts`, `messages`, `errors`).
- Values are full sentences with `:placeholders`; never glue keys into one sentence, because Arabic word order differs.
- A count is a label and the number, or a key per plural category, written with `figure()`.
- A list of names joins with `useList()`, never a hard-coded comma.
- A key built from a variable only for a closed set in its own group (`t(\`admin.theme.${next}\`)`); the test checks the prefix exists.

```tsx
// ✅
t('ui.range', { from: figure(locale, from), to: figure(locale, to), total: figure(locale, total) });
// ❌ an enum label built in the browser; a sentence glued from keys
t(`catalog::enums.status.${status}`);
`${t('ui.delete')} ${t('access::roles.title')}`;
```

## Writing rules

Arabic is formal (فصحى); English follows these rules; both say the same.

| Where | Rule | Example |
|---|---|---|
| Buttons, menu items | Title Case, Verb + Noun; never "Submit", "OK", "Confirm" | Approve Company |
| A destructive button and its toast | the same verb | Delete Address → Address deleted |
| An item that opens a dialog | ends with "…" | Rename… |
| Labels, headings, column heads, tabs, badges, dialog titles | Title Case nouns, never a question | Email Address |
| Descriptions, hints, notes, tooltips | sentence case, one sentence, a period | Changing this store's zone changes every moment it shows. |
| Toasts | one line: the noun and its past participle, no period | Settings saved · «تم حفظ الإعدادات» |
| Errors | "Couldn't …" for the person's state, "Failed to …" for the system's, then the fix; «تعذّر …» / «فشل …» | Couldn't verify the code. Try again. |
| Checks | names the field and the rule, a period | Email address is required. |
| Placeholders | an example value | name@example.com |
| Unknown values | an em dash | — |
| Never | "please", "successfully", "Unable to", "Something went wrong", "Oops" | |

## Arabic wording

- A finished action is «تم» and its verbal noun: «تم الحفظ», never «تمت …».
- Who did it is masculine: «حُذف بواسطة».
- Status words: [workflows.md](workflows.md#status-colours).

## Toasts

A toast's text comes from its module's `toasts` group or the flash `status`. When to show one: [components.md](components.md#toasts).

## Verify

```bash
./vendor/bin/pest tests/Architecture/TranslationKeysTest.php tests/Architecture/WritingRulesTest.php tests/Architecture/LatinDigitsTest.php
grep -rnE "join\(['\"]،? ?['\"]\)|'، '" resources/js --include='*.tsx' --include='*.ts' | grep -v lib/list.ts   # prints nothing: lists join with useList()
```
