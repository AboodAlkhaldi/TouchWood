# Permissions on a Page

**Read when:** showing, hiding or putting out of reach something by the person's permissions.
**Owns:** the `may*` fields of page data, what a page may and may not decide.
**See also:** [docs/CONVENTIONS.md](../../../../docs/CONVENTIONS.md) (Permissions) · [pages.md](pages.md) · [shell.md](shell.md)

## Who decides

- A page never works out a permission. The server decides and the page data says so in a `may*` field (`mayManage`, `mayEdit`, `mayDelete`, `mayEditPrices`).
- The page data class asks the module (or Access); no controller checks a permission itself, the handler does (`AccessDecisionsTest`).
- The panel's `menu` arrives holding only what the person may use; the page does not filter it again.
- Hiding is display only: every route checks permission in its own handler.
- Data the person may not see (costs, other stores' figures) is left out of the page data, not hidden: every prop is readable in the page source.

| Decided by | Where | Example |
|---|---|---|
| The permission alone | a `may*` field from Access | `mayManage` |
| The record (status, author, store) | the same field, from the module's rule | a record's `mayDelete` |
| Both | one field that joins them | |

```php
// ✅ the page data asks the module
public function mayManage(): bool { return $this->rules->mayManageRoles(); }
// ❌ the page data works the rule out itself
'mayManage' => $viewer->isSuperAdmin,
```

## What the page does

- An action the person may not use is left out: no button, no menu item.
- An action the person may use but that does not apply now is shown out of reach with its reason ([components.md](components.md#buttons)).
- A store filter offers only the stores the person may use there; a Super Admin also sees stores that are off, marked Off.
- A refused page reads as a page ([pages.md](pages.md#errors)): the panel's 403 says "You don't have access to this page."

## Verify

```bash
./vendor/bin/pest tests/Architecture/AccessDecisionsTest.php
grep -rnE "permissions\.(includes|has)\(|isSuperAdmin &&" resources/js --include='*.tsx'   # check each hit: a page never decides a permission
```
