<?php

declare(strict_types=1);

/*
| The shop's own Content pages (content.md §4.5, H1-H7): the words around what staff type. Approved for now; the owner
| reads the whole site's wording later (reminder 16).
*/

return [
    'home' => [
        'banners' => 'Offers',
        'banner_of' => 'Offer :number of :count',
        'banner_previous' => 'Previous Offer',
        'banner_next' => 'Next Offer',
        'all_projects' => 'All Projects',
        'guides' => 'Guides',
        'points_earn' => ':points points for every 1 :currency you spend',
        'points_off' => ':points points take 1 :currency off',
    ],
    'blog' => [
        'title' => 'Blog',
        'all' => 'All',
        'empty' => 'No posts yet.',
        'categories' => 'Categories',
    ],
    'projects' => [
        'title' => 'Projects',
    ],
    // changes-2026-12.md §2.3: our clients and dealerships, and each one's page (`partner` in code). The map loads from Google only once Show Map is pressed.
    'partners' => [
        'title' => 'Our Clients and Dealerships',
        'kind' => 'Kind',
        'country' => 'Country',
        'all_kinds' => 'All kinds',
        'all_countries' => 'All countries',
        'empty' => 'No clients or dealerships match these choices.',
        'clear' => 'Show all',
    ],
    'partner' => [
        'back' => 'Our Clients and Dealerships',
        'kinds' => [
            'PARTNER' => 'Client',
            'DEALERSHIP' => 'Dealership',
        ],
        'photos' => 'Photos',
        'viewer_title' => 'Photos',
        'contact' => 'Contact',
        'phones' => 'Phones',
        'hours' => 'Opening hours',
        'website' => 'Website',
        'address' => 'Address',
        'map' => 'Map',
        'show_map' => 'Show Map',
        'map_note' => 'The map loads from Google Maps when you press Show Map.',
        'open_map' => 'Open in Google Maps',
        'map_title' => 'The map of :name',
        'categories' => 'Categories We Worked On',
        'products' => 'Products',
    ],
    'post' => [
        'published' => 'Published :date',
        'products' => 'Products in This Post',
        'back' => 'Blog',
    ],
    'project' => [
        'photos' => 'Photos',
        'with' => 'With :client',
        'client_site' => 'Client\'s site',
        'client_box' => 'Client',
        'photo_open' => 'Open photo :number of :total',
        'viewer_title' => 'Project photos',
        'viewer_previous' => 'Previous photo',
        'viewer_next' => 'Next photo',
        'viewer_count' => ':number of :total',
        // flags-2026-11.md S4.4: a project's videos, after its photos; YouTube's player is loaded only once Play is pressed.
        'video_play' => 'Play Video',
        'products' => 'Products Used',
        'back' => 'Projects',
    ],
    // A policy's page (flags-2026-11.md S3.2, F15): when its text last changed. A text no longer valid in the store - a
    // past version, or a policy switched off there - says so, with its dates there (the owner's decisions of 2026-11-20).
    'policy' => [
        'updated' => 'Last updated :date',
        'old' => 'This is an old version of the :title. It is no longer valid.',
        'in_force' => 'In force from :from to :to.',
        'current' => 'Read the current :kind',
    ],
    'campaign' => [
        'ends' => 'Ends :date',
        'empty' => 'No products to show right now.',
    ],
];
