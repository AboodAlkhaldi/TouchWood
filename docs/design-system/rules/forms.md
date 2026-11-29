# Forms

**Read when:** building a form on an Inertia page, or sending anything from React.
**Owns:** `useForm`, browser checks and when their errors show, labels, placeholders, hints, optional marks, server feedback, fields that apply only sometimes, leaving a form, boxes that save themselves.
**See also:** [inputs.md](inputs.md) (which control) · [pages.md](pages.md) · [layouts.md](layouts.md) · [docs/modules/frontend.md](../../../../docs/modules/frontend.md) §1.7

## `useForm`

- Every form uses Inertia's `useForm` and sends with `form.post(link('route.name'))` (or `put`, `patch`, `delete`); never `<Form>`. An action with no fields (a menu item, a confirm) sends with `router.post(link(...))`.

```tsx
const form = useForm({ email: '' });
const checks = useChecks([{ id: 'email', label: t('access::auth.customer_email'), value: form.data.email, rules: { required: true, email: true } }]);

<form onSubmit={(event) => { event.preventDefault(); checks.submit(() => form.post(link('storefront.account.password.forgot'))); }}>
    <TextField id="email" label={t('access::auth.customer_email')} check={checks.box('email', form.errors.email)}
        value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} dir="ltr" />
    <ActionButton type="submit" loading={form.processing}>{t('access::auth.send_link')}</ActionButton>
</form>
```

- A form that stays on screen after saving (a box, a dialog) sends with `preserveScroll` and `preserveState`, and calls `form.setDefaults()` on success.
- A dialog's form passes its `open` to `useChecks(boxes, open)`, so opening it again starts fresh.

## Browser checks

Every box declares its rules once, in the form, beside the source it copies them from (the Form Request or the domain object), through `useChecks()` (`@/lib/use-checks`). The server still checks everything; where the two could differ, the page is the looser.

- **Errors appear only when Save or Send is pressed**: never while typing, never when a box loses focus.
- On that press nothing is sent while a box is wrong: every wrong box says its rule and the focus goes to the first (`checks.submit`).
- After the press each box follows its value as it is typed, so a fixed box falls silent at once.
- Save is never disabled for a wrong box (`checks.reason` is always `undefined`).
- A rule names the box and the rule ("Weight takes numbers only."), in the shared `ui.check` sentences; it is the box's description for a screen reader, announced politely.
- The rules live in `resources/js/lib/checks.ts`; their unit tests in `tests/Frontend`, run by `FrontendUnitTest`.
- The self-saving company form (`pages/B2B/Storefront/Company/CompanyForm.tsx`) follows the same rule: its fields turn red only after Send is pressed, or at once for a saved value that was cleared or no longer passes the rules. Send stays pressable while something is missing; the press marks what is wrong and focuses the first field. It is out of reach only while a save is still out, or until the Company Terms are ticked.

## Labels

- Each field has an `id` unique on the page; the shared fields tie label, hint and error to it (`aria-describedby`). A form shown twice builds its ids with `useId()`.
- The label sits above its control, `gap-2` apart. A checkbox, radio or switch comes first, then its label.
- A field the server does not require says "Optional" in muted text after its label; required fields carry no mark.
- A placeholder only shows a format the label cannot (`name@example.com`, `5XXXXXXXX`); never the label again or an instruction.
- A search box with no visible label (`SearchField`) has a scoped placeholder ("Search staff") and a screen-reader label.
- Help is a muted hint under the field (`helper`), never only a tooltip or `title`.
- One kind of input behaves the same on every page: length cap, keyboard (`inputMode`), direction and check. A change to one goes to all in the same change.

## Server feedback

- A validation error comes back in `form.errors`, under its field (`check={checks.box(id, form.errors.id)}`). It belongs to the value it refused: typing another value takes it away.
- A business error (`DomainError`) comes back as `errors.form` in the person's language: `FormError` at the top of the form (`DialogError` in a dialog) and a red toast. It stays until the form changes. Never a toast alone for a field error.
- A success flashes `status` and redirects; the layout shows the toast. A save's result is never a dialog to click away.
- A page that cannot work shows `Note variant="error"`. Never the raw response text, never `alert()`.

## Fields that apply only sometimes

- A field that does not apply to the current choices is hidden and its value cleared, so it is never sent.

## Leaving a form

- A page of boxes that can lose typed changes (the store screens' rows, an editor) shows `SaveBar` while any box is changed and asks before an Inertia visit drops them (`useLeaveGuard(dirty, words)`); the guard stands down once the save succeeds.
- A dialog does not ask: Cancel and Escape close it at once; a click outside it does nothing.

## Boxes that save themselves

- A setting saved on its own is a box ([layouts.md](layouts.md#settings-pages)) whose Save is out of reach until the value changes, with Cancel beside it.
- A switch setting saves when it flips, with no Save.
- Each box saves only itself.

## Verify

```bash
grep -rnE '<Form[ >]' resources/js --include='*.tsx'   # prints nothing
grep -rln 'useForm(' resources/js --include='*.tsx' | xargs grep -L 'useChecks'   # each hit is a form with no box to check, or a gap
./vendor/bin/pest tests/Architecture/FrontendUnitTest.php
```
