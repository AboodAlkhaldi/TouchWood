# Inputs

**Read when:** choosing or building the control for a form field or a filter.
**Owns:** which control holds which value, radios or a select, typed values, and how pickers behave.
**See also:** [forms.md](forms.md) (labels, hints, checks, errors) · [layouts.md](layouts.md#create-and-edit-pages) (widths, fields per row) · [components.md](components.md#shared-components)

## Which control

Every field is labelled through the shared fields, which wire the label, hint, check and error. A page never hand-builds a picker.

| The field holds | Control |
|---|---|
| Short text | `TextField` |
| Long text (notes, an address, a reason) | `TextareaField`, 3 lines that grow |
| A password | `PasswordInput` |
| An SMS code | `CodeInput`, its length from the server |
| A number (a count, a weight, a percentage) | `TextField` with `dir="ltr"`, `inputMode="numeric"` (or `"decimal"`), `tabular-nums` and its check; never `type="number"` |
| Money | the same, with `inputMode="decimal"` |
| A phone, a CR or tax number | `TextField` with `dir="ltr"`, `inputMode="numeric"` and a helper naming the format |
| An email | `TextField type="email"`, `dir="ltr"` |
| Arabic and English text | one field per language (`PairFields` in Content) |
| One of two to four options | `RadioGroup` in a row; choice cards (`field-choice-card`) when each needs a sentence (`RoleChoice`) |
| One of five or more fixed options | `StaticSelect` (`SelectField` in a form); never a native select |
| One of a long list (time zones, countries) | `SearchCombobox`; `CountryCombobox` for a country |
| Several of up to six | `Checkbox`es in a row |
| Several of more than six | `Checkbox`es in groups (`PermissionPicker`) |
| Yes / no inside a form with Save | a `Switch` before its label, in a bordered box |
| Yes / no that saves when flipped | `Switch` |
| A moment | `DateTimeField`: a day and a 24-hour time in the store's zone, the zone named |
| A range of days to filter by | `DateRangeField`, with presets, nothing after today |
| A store | `StoreFilter` on a screen; `SelectField` in a form |
| An image | `ImageBox` (Content) |
| YouTube videos | `VideosField` |
| A role, its reach, its permissions | `RoleChoice`, `RoleStores`, `PermissionPicker` |
| A value the person may see but not change | the same control, disabled |

- A record's status is never a form field ([workflows.md](workflows.md#changing-a-status)).
- `StaticSelect`'s list is searchable from ten options. Its list code loads on first use (pointer near, focus or click); shop pages preload it when idle (`preloadStaticSelect()` in `StorefrontLayout`).

## Radios or a select

A choice is a select when it shares a form row with other fields (radios or a switch beside a box break the row), picks a status, or its radios would run onto several lines. The select keeps the same options, order and label.

Radios stay for options that each need a sentence, and for two to four short options alone on their row. A switch stays for a yes / no alone on its row.

A choice with real consequences starts with nothing chosen; sending without one says "Choose …" under it.

## Typed values

- A number box takes only what its check allows (`useChecks`: whole number, range, digits only). The unit sits in the label or after the box in the reading direction.
- Arabic-Indic (٠–٩) and Extended Arabic-Indic (۰–۹) digits are accepted in number, phone, code and address fields and become 0–9 as typed (`toLatinDigits()`).
- An amount's value stays the plain decimal text the server expects (`"1250.50"`).

## Pickers

- A search list opens on a search field at its top; "no results" is muted text quoting the query.
- A select that depends on another clears when the parent changes and stays disabled, with a hint naming the parent ("Choose a store first"), until it is set.
- A list marks the picked option with a 16px ✓ at the start, in a slot every row keeps; a multi-pick shows a checkbox. The grey fill marks only the row under the pointer or keyboard.
- A `Checkbox` only picks several from a list (permissions, stores, days, table rows, select all).
- An optional value (an end, a reminder) is shown at once and left empty for none, with a hint saying what empty means; a start offers **Now**, an end **No End** (`DateTimeField`).
- Fields a switch reveals open under it on a grey panel (`Collapsible` with `animate-reveal-open`). A setting that would show them when off has its label turned round.
- `DateTimeField` and `DateRangeField` load their calendar when it opens. The picked day is the navy fill; today a 1px navy ring; day numbers in Latin digits.

## Verify

```bash
grep -rnE 'type="(date|time|number)"' resources/js/pages resources/js/components --include='*.tsx' | grep -v components/ui   # prints nothing
grep -rnE '<(Input|Textarea)\b' resources/js/pages --include='*.tsx'   # prints nothing: pages use the shared fields
./vendor/bin/pest tests/Architecture/FrontendUnitTest.php
```
