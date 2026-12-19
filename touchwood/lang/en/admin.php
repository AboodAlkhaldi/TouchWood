<?php

declare(strict_types=1);

// The admin shell's own words: the frame around every screen, belonging to no single module
// (frontend.md §2.2). A module's screens keep their words in the module's own lang files.
return [
    'panel' => 'Admin Panel',
    // The sidebar's own controls, read aloud in the page's language (shadcn writes them in English).
    'sidebar_toggle' => 'Toggle Sidebar',
    // Said after a menu entry's name, for a screen reader on the rail of icons (owner's #2, 2026-10-02);
    // the pause before it is the language's own comma.
    'menu_waiting' => ', :count waiting',
    'open_menu' => 'Open the menu',
    'close_menu' => 'Close the menu',
    'super_admin' => 'Super Admin',
    'coming_soon' => 'Soon',
    'coming_soon_title' => 'Coming Soon',
    'coming_soon_subtitle' => 'Not built yet.',
    'coming_soon_body' => 'This screen is next in the build queue.',

    // The header search over the pages the person may open (flags-2026-11.md S7).
    'search' => [
        'button' => 'Search pages…',
        'title' => 'Search pages',
        'empty' => 'No pages found.',
    ],

    'theme' => [
        // The switch's own name, read aloud (Geist's Switch carries an aria-label).
        'label' => 'Theme',
        'system' => 'System',
        'light' => 'Light',
        'dark' => 'Dark',
    ],

    // A screen's own store filter, Home's switcher and the View Store menu (frontend.md §2.2; the
    // owner, 2026-10-06, access.md amendment 64).
    'store' => [
        'label' => 'Store',
        'stores' => 'Stores',
        'all' => 'All Stores',
        // The mark on an off store, which only a Super Admin is offered (access.md amendment 58(a)).
        'off' => 'Off',
        // The same mark inside a select's option, where a badge cannot go.
        'option_off' => ':store (Off)',
    ],

    'home' => [
        'title' => 'Home',
        'subtitle' => 'The admin panel.',
        'empty' => 'Everything you can open is in the menu.',
        'empty_title' => 'Nothing Here Yet',
        // Above the rows of what waits (frontend.md E7; owner, 2026-10-03): Geist's Note, a label
        // and one sentence; each row then opens its screen and shows its count.
        'waiting_label' => 'Waiting',
        'waiting_note' => 'A few things need your attention.',
        // The dashboard (dashboard.md): the greeting by the store's clock (D1), the periods (§3.3), when the
        // figures were read and Refresh (§7, D11), Needs Attention (§2 J), and the words around the figures.
        'greeting' => [
            'morning' => 'Good morning',
            'morning_named' => 'Good morning, :name',
            'afternoon' => 'Good afternoon',
            'afternoon_named' => 'Good afternoon, :name',
            'evening' => 'Good evening',
            'evening_named' => 'Good evening, :name',
        ],
        'period' => [
            'label' => 'Period',
            'today' => 'Today',
            '7days' => '7 Days',
            'month' => 'This Month',
            '3months' => '3 Months',
            'year' => 'Year',
        ],
        // Whose money the figures read (changes-2026-12.md §3.8 #3; dashboard.md §11): offered only with a dealerships store.
        'money' => [
            'label' => 'Money',
            'all' => 'All',
            'site' => 'Site',
            'dealerships' => 'Dealerships',
            'whole_store' => 'Whole store',
        ],
        'updated' => 'Updated',
        'refresh' => 'Refresh',
        'attention' => 'Needs Attention',
        'store_tabs' => 'Store',
        'day' => 'Day',
        'month' => 'Month',
        'total' => 'Total',
        'nothing' => 'Nothing in this period.',
        'change' => [
            'new' => 'New',
            'up' => 'Up :percent on the period before',
            'down' => 'Down :percent on the period before',
            'none' => 'No change on the period before',
        ],
    ],

    // The panel's error page (frontend.md §2.6): its title and sentence come translated with it; this is
    // its way back.
    'error' => [
        'back' => 'Back to Home',
    ],

    // The staff view (access.md §1.11): the panel's way to the shop, and the shop's way back. The
    // shop reads these too, as it ships this file (StorefrontArea::WORDS).
    'staff_view' => [
        'open' => 'View Store',
        'line' => 'Staff view: you see this store as a visitor does, and can\'t order.',
        'back' => 'Back to Admin Panel',
        'leave' => 'Leave Staff View',
    ],

    // The person block at the foot of the sidebar (frontend.md §3.1): their own account, and the
    // way out. It belongs to the frame rather than to any one module's screens.
    'account_settings' => 'Account & Settings',
    // The person menu's way out, carried by every panel page with the rest of this file.
    'sign_out' => 'Sign Out',

    // Shared components may read the frame's words, because every admin page ships this file.
    'close' => 'Close',
];
