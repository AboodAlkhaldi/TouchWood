import { useMemo, useState } from 'react';
import {
    columnFilteringFeature,
    columnVisibilityFeature,
    createFilteredRowModel,
    filterFn_includesString,
    flexRender,
    tableFeatures,
    useTable,
    type ColumnDef,
} from '@tanstack/react-table';
import { IconCheck, IconColumns3, IconMinus } from '@tabler/icons-react';
import { SearchField } from '@/components/SearchField';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Empty, EmptyContent, EmptyDescription, EmptyHeader, EmptyTitle } from '@/components/ui/empty';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { useTranslator } from '@/lib/t';

/*
| "Permissions by role" (frontend.md §3.4, D1): every action down the side, the roles across the
| top (owner, 2026-09-24).
|
| **A plain table** (owner, §1.11 #5, 2026-10-02): the business area is its own column, named once
| at the head of its rows (a row-group header, so a screen reader still hears the area with every
| action under it), and nothing sticks - replacing the sticky area bands of 2026-09-24. The mark in
| each cell is kept as it was (§1.11 #6): a tick in a green square for yes, a minus for no.
|
| Built on TanStack Table, as the owner asked (2026-09-24), for the two things a person comparing
| roles needs once there are more than a handful: the actions can be narrowed by area or name, and
| roles can be hidden. shadcn's parts: its Table, its search field (`input-group`), and its
| `data-table` "Columns" menu - a DropdownMenu of DropdownMenuCheckboxItems, kept open while
| ticking, as Geist's Multi Select stays open. When the filter leaves nothing, the table gives way
| to an Empty State that quotes what was typed and offers to clear it.
|
| Only the features used are registered: anything not listed here is left out of the bundle, which
| is what TanStack's v9 feature list is for.
*/

const features = tableFeatures({
    columnFilteringFeature,
    columnVisibilityFeature,
    filteredRowModel: createFilteredRowModel(),
    filterFns: { includesString: filterFn_includesString },
});

type Features = typeof features;

export type ComparisonRole = {
    id: string;
    name: string;
};

export type ComparisonGroup = {
    key: string;
    label: string;
};

export type ComparisonPermission = {
    name: string;
    label: string;
    group: string;
};

/** One row: an action, and whether each role holds it. */
type AreaRow = {
    key: string;
    label: string;
    group: string;
    groupLabel: string;
    reach: Record<string, boolean>;
};

type Props = {
    roles: ComparisonRole[];
    groups: ComparisonGroup[];
    permissions: ComparisonPermission[];
    permissionsByRole: Record<string, string[]>;
};

export function PermissionsByRole({ roles, groups, permissions, permissionsByRole }: Props) {
    const t = useTranslator();
    const [hidden, setHidden] = useState<Record<string, boolean>>({});
    const [filter, setFilter] = useState('');

    const data = useMemo<AreaRow[]>(() => {
        const areaLabel = new Map(groups.map((group) => [group.key, group.label]));

        return permissions.map((permission) => ({
            key: permission.name,
            label: permission.label,
            group: permission.group,
            groupLabel: areaLabel.get(permission.group) ?? permission.group,
            reach: Object.fromEntries(roles.map((role) => [role.id, (permissionsByRole[role.id] ?? []).includes(permission.name)])),
        }));
    }, [groups, permissions, permissionsByRole, roles]);

    const columns = useMemo<ColumnDef<Features, AreaRow>[]>(
        () => [
            {
                id: 'action',
                // The area's name is searched too, so typing "media" finds every media action
                // rather than only the ones with "media" in their own name.
                accessorFn: (row: AreaRow) => `${row.label} ${row.groupLabel}`,
                header: t('access::roles.action'),
                filterFn: 'includesString',
                enableHiding: false,
                cell: ({ row }) => <span className="text-foreground">{row.original.label}</span>,
            },
            ...roles.map(
                (role): ColumnDef<Features, AreaRow> => ({
                    id: role.id,
                    header: role.name,
                    enableColumnFilter: false,
                    cell: ({ row }) =>
                        // In the same green the system says "active" in, rather than a bare tick
                        // floating in a cell (owner, 2026-09-24): a wall of marks reads as a pattern
                        // when each one has a shape, and as noise when they do not.
                        row.original.reach[role.id] === true ? (
                            <span className="grid size-6 place-items-center rounded-sm bg-green-100 text-green-900">
                                <IconCheck className="size-4" aria-label={t('access::roles.reaches')} />
                            </span>
                        ) : (
                            <span className="grid size-6 place-items-center text-gray-700">
                                <IconMinus className="size-4" aria-label={t('access::roles.does_not_reach')} />
                            </span>
                        ),
                }),
            ),
        ],
        [roles, t],
    );

    // The two generics are given rather than inferred: the column list is typed against this
    // table's own feature set, and without them TypeScript widens the table to "any features" and
    // the two no longer line up.
    const table = useTable<Features, AreaRow>({
        features,
        data,
        columns,
        state: { columnVisibility: hidden, columnFilters: filter === '' ? [] : [{ id: 'action', value: filter }] },
        onColumnVisibilityChange: setHidden,
    });

    const hideable = table.getAllColumns().filter((column) => column.getCanHide());
    const shown = hideable.filter((column) => column.getIsVisible()).length;
    const rows = table.getRowModel().rows;

    return (
        <div className="grid gap-3">
            <div className="flex flex-wrap items-end gap-3">
                <SearchField
                    id="filter-areas"
                    className="w-64"
                    label={t('access::roles.filter_areas')}
                    placeholder={t('access::roles.filter_areas')}
                    value={filter}
                    onValueChange={setFilter}
                />

                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button variant="outline" data-test="columns">
                            <IconColumns3 aria-hidden="true" />
                            <span className="tabular-nums">{t('access::roles.columns', { shown, total: hideable.length })}</span>
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="start" className="max-h-80 overflow-y-auto">
                        <DropdownMenuLabel>{t('access::roles.columns_hint')}</DropdownMenuLabel>
                        {hideable.map((column) => (
                            <DropdownMenuCheckboxItem
                                key={column.id}
                                checked={column.getIsVisible()}
                                // Kept open: hiding six of ten roles one at a time is the whole
                                // point, and a menu that shuts after each is six trips.
                                onSelect={(event) => event.preventDefault()}
                                onCheckedChange={(on) => column.toggleVisibility(on === true)}
                            >
                                {roles.find((role) => role.id === column.id)?.name ?? column.id}
                            </DropdownMenuCheckboxItem>
                        ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            </div>

            {/* Always there, so a screen reader hears the filter leave nothing (Geist's Empty State). */}
            <p role="status" className="sr-only">
                {rows.length === 0 ? t('access::roles.no_areas_title') : ''}
            </p>

            {rows.length === 0 ? (
                <Empty>
                    <EmptyHeader>
                        <EmptyTitle>{t('access::roles.no_areas_title')}</EmptyTitle>
                        <EmptyDescription>{t('access::roles.no_areas', { query: filter })}</EmptyDescription>
                    </EmptyHeader>
                    <EmptyContent>
                        <Button
                            variant="outline"
                            onClick={() => {
                                setFilter('');
                                // The button goes with the empty state; focus goes back to the filter.
                                requestAnimationFrame(() => document.getElementById('filter-areas')?.focus());
                            }}
                        >
                            {t('access::roles.clear_filter')}
                        </Button>
                    </EmptyContent>
                </Empty>
            ) : (
                <div className="bg-card rounded-xl shadow-border overflow-hidden">
                    <Table>
                        <TableHeader>
                            {table.getHeaderGroups().map((headerGroup) => (
                                <TableRow key={headerGroup.id}>
                                    <TableHead className="text-label-13 text-muted-foreground">{t('access::roles.area')}</TableHead>
                                    {headerGroup.headers.map((header) => (
                                        <TableHead key={header.id} className="text-label-13 text-muted-foreground">
                                            {header.isPlaceholder ? null : flexRender(header.column.columnDef.header, header.getContext())}
                                        </TableHead>
                                    ))}
                                </TableRow>
                            ))}
                        </TableHeader>

                        {/* One body per area, worked out from the rows that survived the filter - so an
                            area never stands over nothing - and its name a row-group header, so it
                            belongs to its own rows only. Each action is its row's header, so a cell is
                            read as "this action, this role" (the review of batch A). */}
                        {areasOf(rows).map((area) => (
                            <TableBody key={area.key} className="border-t-2 border-border">
                                {area.rows.map((row, index) => (
                                    <TableRow key={row.id}>
                                        {index === 0 ? (
                                            <TableHead scope="rowgroup" rowSpan={area.rows.length} className="align-top py-2 text-label-13 font-medium text-foreground">
                                                {area.label}
                                            </TableHead>
                                        ) : null}
                                        {row.getVisibleCells().map((cell) =>
                                            cell.column.id === 'action' ? (
                                                <TableHead key={cell.id} scope="row" className="whitespace-nowrap font-medium text-foreground">
                                                    {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                                </TableHead>
                                            ) : (
                                                <TableCell key={cell.id}>{flexRender(cell.column.columnDef.cell, cell.getContext())}</TableCell>
                                            ),
                                        )}
                                    </TableRow>
                                ))}
                            </TableBody>
                        ))}
                    </Table>
                </div>
            )}
        </div>
    );
}

/** The rows that survived the filter, in runs of one area each, in the order they came. */
function areasOf<T extends { original: AreaRow }>(rows: T[]): { key: string; label: string; rows: T[] }[] {
    const areas: { key: string; label: string; rows: T[] }[] = [];

    for (const row of rows) {
        const last = areas[areas.length - 1];

        if (last !== undefined && last.key === row.original.group) {
            last.rows.push(row);
        } else {
            areas.push({ key: row.original.group, label: row.original.groupLabel, rows: [row] });
        }
    }

    return areas;
}
