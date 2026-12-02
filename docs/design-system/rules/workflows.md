# Statuses and Workflows

**Read when:** showing a status, changing one, building an approval screen, a bulk status action, or asking for a reason.
**Owns:** status colours, how a status changes, approvals, bulk status buttons, reasons.
**See also:** [components.md](components.md#badges-tabs-and-accordions) (badge look) · [records.md](records.md#header-and-actions) · [lists.md](lists.md)

## Status colours

In the panel a status's colour follows its meaning, the same in every module. Each page maps its statuses to `tone()` (`resources/js/lib/tones.ts`) by this table until `StatusBadge` is built.

| Colour | The status means | Examples | Badge |
|---|---|---|---|
| green | new; live, switched on, online | جديد، مفعل، نشط | `variant="success"` / `tone('green')` |
| yellow | waiting: an approval, a payment, a reply; not due yet | انتظار، قيد المراجعة، غير مدفوعة، مجدول | `tone('yellow')` |
| cyan | accepted, work not started | قبول الطلب | `tone('cyan')` |
| orange | review or follow-up; under way; partly done | مراجعة، قيد التجهيز، مدفوعة جزئيًا | `variant="warning"` / `tone('amber')` |
| blue | finished well: completed, approved, paid, delivered, closed | مكتمل، معتمد، مدفوعة، تم التسليم | `variant="info"` / `tone('blue')` |
| red | ended badly: rejected, failed, expired; suspended | مرفوض، فشل، منتهي الصلاحية، موقوف | `variant="destructive"` / `tone('red')` |
| gray | neutral: draft, switched off, none | مسودة، غير مفعل، لا يوجد | `variant="secondary"` / `tone('gray')` |
| black | cancelled, void, deleted | ملغي، محذوف | `tone('black')` |

- One word, one colour, everywhere: «ملغي» black, «مرفوض» red, «مكتمل» blue. Time running out («منتهي الصلاحية») is red; a normal end is blue. A status that fits no row is raised with the person first.
- One word per meaning, spelled the same everywhere: «قيد …» under way, «تم …» done, «غير …» not, «منتهي الصلاحية» expired; it agrees with its record («فاتورة مدفوعة»، «طلب ملغي»).
- Navy and copper are never status colours.
- A status keeps its colour wherever it shows: badge, stat, chart series, tinted row.
- A status's colour is decided once, for its enum.
- **The shop's order statuses** use the customer's simpler map in `resources/js/components/sales/shop.tsx`: New blue, Processing and Shipped orange, Delivered green, Cancelled black, Refunded gray.

## Changing a status

- A status changes through a named action in the record's header (Approve, Reject, Cancel, Publish). Each opens a dialog asking only what that change needs (a reason, a date) and confirms with a toast.
- The record's history lists every change: who, when, from, to, and the reason.
- A status is never a field in a create or edit form; a new record starts in its first status.
- A status badge in a list row may open the same actions and dialogs.
- A plain on / off on a list row is a `Switch` that saves at once, with a toast.

## Approvals

- A record waiting for approval shows one notice under its header: who decides, then **Reject** (`outline`, red text) before **Approve** (navy) at the inline end. Reject asks a reason, which then shows once, in the notice.
- A change waiting for approval shows a table: Field · Current · Requested, one row per changed field.

## Bulk status actions

- Bulk buttons are verbs naming the action (Approve, Reject, Publish), `outline`; a destructive one `outline` with `text-red-900`; at most one navy. Never named or coloured after the target status.

## Reasons

- A reason is asked in one dialog: labelled, required, a reason list where the module has one, plus a note. The confirm waits until it is given, saying why (`DestructiveActionDialog waitingFor`).
- `ReasonDialog` lives in `components/sales/admin.tsx`; a second module that needs it moves it to `components/`.

## Verify

```bash
grep -rnE "Record<string, Tone>" resources/js --include='*.tsx'   # every status map; check each against the table
```
