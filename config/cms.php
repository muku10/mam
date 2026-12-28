<?php

/*
|--------------------------------------------------------------------------
| Homepage CMS schema
|--------------------------------------------------------------------------
|
| Describes which parts of config/site.php can be edited in the admin panel
| (Admin → Site content). Each section key matches a top-level key of
| config/site.php; the values in site.php are the defaults, and anything
| saved in the admin is stored in the site_sections table and overrides
| them. "Reset to default" deletes the stored copy.
|
| The admin form, the validation rules and the save logic are all generated
| from this file, so adding an editable field is a one-line change here
| (the Blade component must of course output it).
|
| Field types
|   text        single line                     options: max (default 255)
|   textarea    multi-line plain text            options: max (default 2000), rows
|   lines       one line per row (<br> / bullets) options: max_lines (default 4), max (default 500)
|   paragraphs  blank line between paragraphs    options: max (default 6000)
|   url         #anchor, /path, https://, mailto:, tel:
|   email
|   select      options: [value => label]
|   image       upload (JPG / PNG / WebP, re-encoded) or keep the current one
|   group       nested fields                    options: fields
|   repeater    list of rows                     options: fields, min, max, item_label,
|                                                compact (text fields on one line), collapsible,
|                                                defines_columns / uses_columns (a table whose columns
|                                                the admin chooses; see $classTables)
|   slot        hidden, unique id of a column     options: options
|
| Any field accepts: label, help, required (default true).
| Sections accept: label, description, group (a key of 'pages' below, or
| global), toggleable.
|
*/

$cta = static fn (string $label = 'Button'): array => [
    'type' => 'group',
    'label' => $label,
    'fields' => [
        'label' => ['type' => 'text', 'label' => 'Button text', 'max' => 60],
        'url' => ['type' => 'url', 'label' => 'Button link'],
    ],
];

$link = [
    'label' => ['type' => 'text', 'label' => 'Text', 'max' => 80],
    'url' => ['type' => 'url', 'label' => 'Link'],
];

$heading = [
    'eyebrow' => ['type' => 'text', 'label' => 'Small label above the title', 'max' => 80],
    'title' => ['type' => 'lines', 'label' => 'Title', 'help' => 'Each line is shown on its own line.', 'max_lines' => 3],
    'text' => ['type' => 'textarea', 'label' => 'Intro text', 'max' => 600, 'rows' => 3],
];

// Icon + title + text rows on the School ERP page.
$emoji = ['type' => 'text', 'label' => 'Icon', 'max' => 16, 'help' => 'One emoji or symbol.'];
$erpItems = static fn (string $label, string $item, int $max): array => [
    'type' => 'repeater', 'label' => $label, 'item_label' => $item, 'min' => 1, 'max' => $max,
    'fields' => [
        'icon' => $emoji,
        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80],
        'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 240, 'rows' => 2],
    ],
];

// Tables on the Mandatory Public Disclosure page.
$disclosureTable = static fn (array $extra = []): array => [
    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120],
    'rows' => [
        'type' => 'repeater', 'label' => 'Rows', 'item_label' => 'Row', 'min' => 1, 'max' => 40,
        'fields' => [
            'label' => ['type' => 'text', 'label' => 'Information', 'max' => 255, 'help' => 'The number is added automatically.'],
            'value' => ['type' => 'text', 'label' => 'Details', 'required' => false, 'max' => 255, 'help' => 'Leave empty to show “—”, or “View” when there is a link.'],
            'url' => ['type' => 'url', 'label' => 'Link', 'required' => false, 'help' => 'Optional: document or video, e.g. a Google Drive link shared with “Anyone with the link”.'],
        ] + $extra,
    ],
];

// Staff and infrastructure rows can be split into sub-rows.
$disclosureBreakdown = ['breakdown' => ['type' => 'lines', 'label' => 'Breakdown', 'required' => false, 'max_lines' => 30, 'max' => 1500, 'rows' => 4, 'help' => 'Optional sub-rows, one per line, as “PGT: 40”.']];

$disclosureResults = [
    'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120],
    'rows' => [
        'type' => 'repeater', 'label' => 'Years', 'item_label' => 'Year', 'min' => 1, 'max' => 15,
        'fields' => [
            'year' => ['type' => 'text', 'label' => 'Year', 'max' => 20],
            'students' => ['type' => 'text', 'label' => 'No. of registered students', 'max' => 20],
            'pass' => ['type' => 'text', 'label' => 'Pass percentage', 'max' => 20],
            'remarks' => ['type' => 'text', 'label' => 'Remarks', 'required' => false, 'max' => 80],
            'url' => ['type' => 'url', 'label' => 'Link', 'required' => false, 'help' => 'Optional: result document.'],
        ],
    ],
];

// Fee Structure and Book List pages: banner, then one table per class.
$listPage = [
    'title' => ['type' => 'text', 'label' => 'Page name', 'max' => 80, 'help' => 'Shown on the banner, in the browser tab and on every menu or footer link to this page. The web address stays the same.'],
    'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
    'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
    'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
    'heading' => ['type' => 'text', 'label' => 'Heading above the classes', 'max' => 80],
];

// The admin chooses the columns. Each keeps a slot (c1, c2, …) for life, and rows
// store their text by slot, so renaming or moving a column never mixes up data.
$slots = ['c1', 'c2', 'c3', 'c4', 'c5', 'c6', 'c7', 'c8'];
$classTables = [
    'columns' => [
        'type' => 'repeater', 'label' => 'Table columns', 'item_label' => 'Column', 'min' => 1, 'max' => count($slots), 'compact' => true, 'defines_columns' => true,
        'help' => 'Every class uses these columns. The S.No column is added automatically.',
        'fields' => [
            'slot' => ['type' => 'slot', 'label' => 'Column', 'options' => $slots],
            'label' => ['type' => 'text', 'label' => 'Column heading', 'max' => 60],
        ],
    ],
    'note' => ['type' => 'textarea', 'label' => 'Note above the classes', 'required' => false, 'max' => 600, 'rows' => 2],
    'empty_text' => ['type' => 'textarea', 'label' => 'Text for a class without rows', 'max' => 300, 'rows' => 2],
    'link_text' => ['type' => 'text', 'label' => 'Text of the document links', 'max' => 80],
    'items' => [
        'type' => 'repeater', 'label' => 'Classes', 'item_label' => 'Class', 'min' => 1, 'max' => 30, 'collapsible' => true,
        'fields' => [
            'title' => ['type' => 'text', 'label' => 'Class', 'max' => 80],
            'url' => ['type' => 'url', 'label' => 'Document link', 'required' => false, 'help' => 'Optional PDF, e.g. a Google Drive link shared with “Anyone with the link”.'],
            'rows' => [
                'type' => 'repeater', 'label' => 'Table rows', 'item_label' => 'Row', 'max' => 60, 'compact' => true, 'uses_columns' => true,
                'help' => 'To add many rows at once, copy them in Excel or Google Sheets and paste into the first box of a row.',
                'fields' => array_fill_keys($slots, ['type' => 'text', 'label' => 'Cell', 'max' => 255, 'required' => false]),
            ],
            'note' => ['type' => 'textarea', 'label' => 'Note below the table', 'required' => false, 'max' => 600, 'rows' => 2],
        ],
    ],
];

return [

    // Uploaded images: public disk folder, longest side after resizing, max upload size (KB).
    'uploads' => [
        // Disk for uploaded images: "public" (this server) or "wasabi" (the bucket).
        'disk' => env('UPLOADS_DISK', 'public'),
        'directory' => 'cms',
        'max_dimension' => 2400,
        'max_kilobytes' => 8192,
    ],

    // Resumes and admission documents: "local" (private folder on this server)
    // or "wasabi" (private folder of the bucket).
    'documents' => [
        'disk' => env('DOCUMENTS_DISK', 'local'),
    ],

    /*
    | Public pages, in the order the admin lists them (also the "Site content"
    | sub-menu). Each section's "group" names one of these; anything else is
    | listed under "Header & footer" (site-wide). menu = sidebar label,
    | label = page heading, route = public page for the "View page" buttons.
    */
    'pages' => [
        'page' => ['menu' => 'Homepage', 'label' => 'Homepage', 'route' => 'home'],
        'about' => ['menu' => 'About School', 'label' => 'About School page', 'route' => 'about'],
        'inspiration' => ['menu' => 'Our Inspiration', 'label' => 'Our Inspiration page', 'route' => 'inspiration'],
        'leader' => ['menu' => 'Visionary Leader', 'label' => 'Our Visionary Leader page', 'route' => 'leader'],
        'vision' => ['menu' => 'Vision & Mission', 'label' => 'Our Vision & Mission page', 'route' => 'vision'],
        'principal' => ['menu' => 'Principal Message', 'label' => 'Principal Message page', 'route' => 'principal'],
        'objectives' => ['menu' => 'School Objectives', 'label' => 'School Objectives page', 'route' => 'objectives'],
        'admission_rules' => ['menu' => 'Admission Rules', 'label' => 'Admission Rules page', 'route' => 'admission-rules'],
        'app_assistance' => ['menu' => 'App Assistance', 'label' => 'App Assistance page', 'route' => 'app-assistance'],
        'alumni' => ['menu' => 'Alumni', 'label' => 'Alumni page', 'route' => 'alumni'],
        'gallery_page' => ['menu' => 'Gallery', 'label' => 'Gallery page', 'route' => 'gallery'],
        'contact_us' => ['menu' => 'Contact Us', 'label' => 'Contact Us page', 'route' => 'contact'],
        'resume' => ['menu' => 'Resume', 'label' => 'Resume page', 'route' => 'resume'],
        'registration' => ['menu' => 'Online Registration', 'label' => 'Online Registration page', 'route' => 'registration'],
        'disclosure' => ['menu' => 'Public Disclosure', 'label' => 'Mandatory Public Disclosure page', 'route' => 'disclosure'],
        // named_by: the page name comes from this section's title, in the admin and in every link to the page.
        'fee_structure' => ['menu' => 'Fee Structure', 'label' => 'Fee Structure page', 'route' => 'fee-structure', 'named_by' => 'fee_page'],
        'book_list' => ['menu' => 'Book List', 'label' => 'Book List page', 'route' => 'book-list', 'named_by' => 'book_page'],
        'school_erp' => ['menu' => 'School ERP', 'label' => 'School ERP page', 'route' => 'school-erp'],
    ],

    'sections' => [

        /* ---------------- Homepage sections (in page order) ---------------- */

        'hero' => [
            'label' => 'Hero banner',
            'description' => 'Large image, headline and button at the top of the page.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Background image', 'help' => 'Landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'title' => ['type' => 'lines', 'label' => 'Headline', 'max_lines' => 3],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 400, 'rows' => 3],
                'crest_alt' => ['type' => 'text', 'label' => 'Crest description (alt text)', 'max' => 160],
                'cta' => $cta(),
            ],
        ],

        'about' => [
            'label' => 'Welcome / about',
            'description' => 'Image with the “Welcome to…” introduction.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Image'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'title_prefix' => ['type' => 'text', 'label' => 'Title – first part', 'max' => 60],
                'title_highlight' => ['type' => 'lines', 'label' => 'Title – highlighted (gold) part', 'max_lines' => 3],
                'title_suffix' => ['type' => 'text', 'label' => 'Title – last part', 'max' => 60, 'required' => false],
                'lead' => ['type' => 'textarea', 'label' => 'Lead paragraph', 'max' => 800, 'rows' => 3],
                'text' => ['type' => 'textarea', 'label' => 'Paragraph', 'max' => 1200, 'rows' => 4],
                'cta' => $cta(),
            ],
        ],

        'academics' => [
            'label' => 'Academic journey',
            'description' => 'Heading and the numbered learning stages.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => $heading + [
                'cta' => $cta(),
                'stages' => [
                    'type' => 'repeater', 'label' => 'Stages', 'item_label' => 'Stage', 'min' => 1, 'max' => 8,
                    'fields' => [
                        'number' => ['type' => 'text', 'label' => 'Number', 'max' => 10],
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80],
                        'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 400, 'rows' => 2],
                        'url' => ['type' => 'url', 'label' => '“Learn more” link'],
                    ],
                ],
            ],
        ],

        'campus' => [
            'label' => 'Campus life',
            'description' => 'Dark section with the list of principles and a photo.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => $heading + [
                'image' => ['type' => 'image', 'label' => 'Image'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'cta' => $cta(),
                'principles' => [
                    'type' => 'repeater', 'label' => 'Principles', 'item_label' => 'Principle', 'min' => 0, 'max' => 8,
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 80],
                        'text' => ['type' => 'text', 'label' => 'Text', 'max' => 200],
                    ],
                ],
            ],
        ],

        'news' => [
            'label' => 'News & notices',
            'description' => '“Latest from M.A.M.” cards.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => $heading + [
                'cta' => $cta(),
                'items' => [
                    'type' => 'repeater', 'label' => 'News items', 'item_label' => 'News item', 'min' => 0, 'max' => 12,
                    'fields' => [
                        'icon' => ['type' => 'image', 'label' => 'Icon / image', 'help' => 'Square image, shown small.'],
                        'category' => ['type' => 'text', 'label' => 'Category', 'max' => 40],
                        'title' => ['type' => 'textarea', 'label' => 'Headline', 'max' => 200, 'rows' => 2],
                        'date' => ['type' => 'text', 'label' => 'Date', 'help' => 'Shown as written, e.g. “18 Apr”.', 'max' => 30],
                        'url' => ['type' => 'url', 'label' => '“Learn more” link'],
                    ],
                ],
            ],
        ],

        'principal' => [
            'label' => 'Principal’s message',
            'description' => 'Photo and short message from the principal on the homepage.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Photo'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
                'kicker' => ['type' => 'text', 'label' => 'Small label above the title', 'max' => 120],
                'title' => ['type' => 'lines', 'label' => 'Title', 'max_lines' => 3],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Message', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 12],
            ],
        ],

        'birthdays' => [
            'label' => 'Birthdays',
            'description' => 'Students and staff celebrating today.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => $heading + [
                'people' => [
                    'type' => 'repeater', 'label' => 'People', 'item_label' => 'Person', 'min' => 0, 'max' => 24,
                    'fields' => [
                        'name' => ['type' => 'text', 'label' => 'Name', 'max' => 80],
                        'role' => ['type' => 'text', 'label' => 'Role', 'help' => 'e.g. Student, Staff, Class 5-A.', 'max' => 60],
                        'photo' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Square photo; shown as a circle.'],
                    ],
                ],
            ],
        ],

        'gallery' => [
            'label' => 'Gallery',
            'description' => 'Row of photos.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => $heading + [
                'cta' => $cta(),
                'images' => [
                    'type' => 'repeater', 'label' => 'Photos', 'item_label' => 'Photo', 'min' => 0, 'max' => 24,
                    'fields' => [
                        'src' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Portrait photos fit the design best.'],
                        'alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
                    ],
                ],
            ],
        ],

        'admission' => [
            'label' => 'Admission banner',
            'description' => 'Full-width call to action near the bottom.',
            'group' => 'page',
            'toggleable' => true,
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Background image'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'title' => ['type' => 'lines', 'label' => 'Title', 'max_lines' => 3],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 400, 'rows' => 3],
                'cta' => $cta(),
            ],
        ],

        /* ---------------- About page (/about) ---------------- */

        'about_page' => [
            'label' => 'About page – banner & SEO',
            'description' => 'Banner image and title at the top of the About page.',
            'group' => 'about',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'about_history' => [
            'label' => 'About page – History',
            'description' => 'History text and the wide photo below it.',
            'group' => 'about',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Text', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 14],
                'image' => ['type' => 'image', 'label' => 'Wide photo'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
            ],
        ],

        'about_education' => [
            'label' => 'About page – Education system',
            'description' => 'Gold card at the bottom of the About page.',
            'group' => 'about',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Text', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 8],
                'icon' => ['type' => 'image', 'label' => 'Decorative icon', 'help' => 'Shown faded on the right. Transparent PNG works best.'],
            ],
        ],

        /* ---------------- Our Inspiration page (/inspiration) ---------------- */

        'inspiration_page' => [
            'label' => 'Inspiration page – banner & SEO',
            'description' => 'Banner image and title at the top of the Our Inspiration page.',
            'group' => 'inspiration',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'inspiration_profile' => [
            'label' => 'Inspiration page – Portrait & story',
            'description' => 'Portrait on the left, heading and text on the right.',
            'group' => 'inspiration',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Text', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 12],
                'image' => ['type' => 'image', 'label' => 'Portrait', 'help' => 'Upright (portrait) photo works best.'],
                'image_alt' => ['type' => 'text', 'label' => 'Portrait description (alt text)', 'max' => 160],
            ],
        ],

        /* ---------------- Our Visionary Leader page (/visionary-leader) ---------------- */

        'leader_page' => [
            'label' => 'Leader page – banner & SEO',
            'description' => 'Banner image and title at the top of the Our Visionary Leader page.',
            'group' => 'leader',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'leader_profile' => [
            'label' => 'Leader page – Photo & message',
            'description' => 'Photo with name card on the left; greeting, quote and message on the right.',
            'group' => 'leader',
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Upright (portrait) photo works best.'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
                'name' => ['type' => 'text', 'label' => 'Name (gold card under the photo)', 'max' => 80],
                'dates' => ['type' => 'text', 'label' => 'Dates / subtitle', 'max' => 80, 'required' => false],
                'title' => ['type' => 'text', 'label' => 'Greeting heading', 'max' => 120],
                'intro' => ['type' => 'paragraphs', 'label' => 'Text above the quote', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 3, 'required' => false],
                'quote' => ['type' => 'textarea', 'label' => 'Quote (cream box)', 'max' => 600, 'rows' => 3, 'required' => false, 'help' => 'Leave empty to hide the quote box.'],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Text below the quote', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 10],
            ],
        ],

        'leader_prayer' => [
            'label' => 'Leader page – Prayer card',
            'description' => 'Navy card at the end of the message.',
            'group' => 'leader',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 600, 'rows' => 3],
                'icon' => ['type' => 'image', 'label' => 'Icon', 'help' => 'Transparent PNG works best.'],
            ],
        ],

        /* ---------------- Our Vision & Mission page (/vision-mission) ---------------- */

        'vision_page' => [
            'label' => 'Vision page – banner & SEO',
            'description' => 'Banner image and title at the top of the Our Vision & Mission page.',
            'group' => 'vision',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'vision_statement' => [
            'label' => 'Vision page – Vision',
            'description' => 'Photo on the left, vision text with a blue highlight on the right.',
            'group' => 'vision',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'highlight' => ['type' => 'textarea', 'label' => 'Highlighted statement (coloured box)', 'max' => 400, 'rows' => 2, 'required' => false, 'help' => 'Leave empty to hide the box.'],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Text', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 8],
                'image' => ['type' => 'image', 'label' => 'Photo (left)'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
            ],
        ],

        'mission_statement' => [
            'label' => 'Vision page – Mission',
            'description' => 'Mission text with a gold highlight on the left, photo on the right.',
            'group' => 'vision',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'highlight' => ['type' => 'textarea', 'label' => 'Highlighted statement (coloured box)', 'max' => 400, 'rows' => 2, 'required' => false, 'help' => 'Leave empty to hide the box.'],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Text', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 8],
                'image' => ['type' => 'image', 'label' => 'Photo (right)'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
            ],
        ],

        /* ---------------- Principal Message page (/principal-message) ---------------- */

        'principal_page' => [
            'label' => 'Principal page – banner & SEO',
            'description' => 'Banner image and title at the top of the Principal Message page.',
            'group' => 'principal',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'principal_page_message' => [
            'label' => 'Principal page – Message',
            'description' => 'Full message on the Principal Message page (same layout as the homepage block, separate text).',
            'group' => 'principal',
            'fields' => [
                'image' => ['type' => 'image', 'label' => 'Photo'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
                'kicker' => ['type' => 'text', 'label' => 'Small label above the title', 'max' => 120],
                'title' => ['type' => 'lines', 'label' => 'Title', 'max_lines' => 3],
                'paragraphs' => ['type' => 'paragraphs', 'label' => 'Message', 'help' => 'Leave an empty line between paragraphs. Wrap words in **double asterisks** to make them bold.', 'rows' => 14],
            ],
        ],

        /* ---------------- School Objectives page (/school-objectives) ---------------- */

        'objectives_page' => [
            'label' => 'Objectives page – banner & SEO',
            'description' => 'Banner image and title at the top of the School Objectives page.',
            'group' => 'objectives',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'objectives_list' => [
            'label' => 'Objectives page – Objectives',
            'description' => 'Photo on the left, bullet list of objectives on the right.',
            'group' => 'objectives',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'points' => ['type' => 'lines', 'label' => 'Objectives', 'help' => 'One point per line.', 'max_lines' => 12, 'max' => 2000, 'rows' => 8],
                'image' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Landscape photo; shown at 16:9.'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
            ],
        ],

        'objectives_curriculum' => [
            'label' => 'Objectives page – Curriculum card',
            'description' => 'Navy card with an icon between the two lists.',
            'group' => 'objectives',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 800, 'rows' => 3],
                'icon' => ['type' => 'image', 'label' => 'Icon', 'help' => 'Transparent PNG works best.'],
            ],
        ],

        'objectives_syllabus' => [
            'label' => 'Objectives page – Syllabus',
            'description' => 'Bullet list on the left, photo on the right. The menu’s “Our Syllabus” links here.',
            'group' => 'objectives',
            'toggleable' => true,
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 80],
                'points' => ['type' => 'lines', 'label' => 'Syllabus points', 'help' => 'One point per line.', 'max_lines' => 12, 'max' => 2000, 'rows' => 8],
                'image' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Landscape photo; shown at 16:9.'],
                'image_alt' => ['type' => 'text', 'label' => 'Photo description (alt text)', 'max' => 160],
            ],
        ],

        /* ---------------- Admission Rules page (/admission-rules) ---------------- */

        'admission_rules_page' => [
            'label' => 'Admission Rules page – banner & SEO',
            'description' => 'Banner image and title at the top of the Admission Rules page.',
            'group' => 'admission_rules',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'admission_rules' => [
            'label' => 'Admission Rules page – Rules',
            'description' => 'Numbered sections, each with text and/or a list. Numbers follow the order.',
            'group' => 'admission_rules',
            'fields' => [
                'sections' => [
                    'type' => 'repeater', 'label' => 'Sections', 'item_label' => 'Section', 'min' => 1, 'max' => 15,
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 120, 'help' => 'The number is added automatically.'],
                        'text' => ['type' => 'paragraphs', 'label' => 'Text', 'required' => false, 'max' => 4000, 'rows' => 4, 'help' => 'Optional. Leave a blank line between paragraphs. **bold** is supported.'],
                        'list_style' => ['type' => 'select', 'label' => 'List style', 'options' => ['bullets' => '• Bullets', 'letters' => 'A. B. C. Letters', 'numbers' => '1. 2. 3. Numbers']],
                        'points' => ['type' => 'lines', 'label' => 'List items', 'required' => false, 'max_lines' => 25, 'max' => 5000, 'rows' => 6, 'help' => 'Optional. One item per line.'],
                    ],
                ],
            ],
        ],

        /* ---------------- App Assistance page (/app-assistance) ---------------- */

        'app_assistance_page' => [
            'label' => 'App Assistance page – banner & SEO',
            'description' => 'Banner image and title at the top of the App Assistance page.',
            'group' => 'app_assistance',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'app_assistance_guide' => [
            'label' => 'App Assistance page – Login guide',
            'description' => 'Heading, numbered login steps and notes, shown beside the phone illustration.',
            'group' => 'app_assistance',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Heading', 'max' => 120],
                'subtitle' => ['type' => 'text', 'label' => 'Gold sub-heading', 'max' => 160, 'required' => false],
                'steps' => ['type' => 'lines', 'label' => 'Steps', 'max_lines' => 12, 'max' => 3000, 'rows' => 6, 'help' => 'One step per line; they are numbered automatically. Use **bold** and [link text](https://…).'],
                'notes' => ['type' => 'paragraphs', 'label' => 'Notes below the steps', 'required' => false, 'max' => 4000, 'rows' => 6, 'help' => 'Leave a blank line between paragraphs. Use **bold** and [link text](https://…).'],
            ],
        ],

        /* ---------------- Alumni page (/alumni) ---------------- */

        'alumni_page' => [
            'label' => 'Alumni page – banner & SEO',
            'description' => 'Banner image and title at the top of the Alumni page.',
            'group' => 'alumni',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'alumni_list' => [
            'label' => 'Alumni page – Alumni',
            'description' => 'Photo cards with name and achievement, centred in rows of three.',
            'group' => 'alumni',
            'fields' => [
                'people' => [
                    'type' => 'repeater', 'label' => 'Alumni', 'item_label' => 'Alumnus', 'min' => 1, 'max' => 60,
                    'fields' => [
                        'photo' => ['type' => 'image', 'label' => 'Photo', 'help' => 'Portrait or square photo; the face should be in the upper half.'],
                        'name' => ['type' => 'text', 'label' => 'Name', 'max' => 80],
                        'text' => ['type' => 'text', 'label' => 'Achievement / now', 'max' => 120, 'required' => false],
                    ],
                ],
            ],
        ],

        /* ---------------- Gallery page (/gallery); photos: Admin → Gallery ---------------- */

        'gallery_page' => [
            'label' => 'Gallery page – banner & SEO',
            'description' => 'Banner image and title at the top of the Gallery page.',
            'group' => 'gallery_page',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'gallery_intro' => [
            'label' => 'Gallery page – Heading',
            'description' => 'Heading and text above the photos. Add categories and photos under Gallery in the sidebar.',
            'group' => 'gallery_page',
            'toggleable' => true,
            'fields' => $heading,
        ],

        /* ---------------- Contact Us page (/contact) ---------------- */

        'contact_page' => [
            'label' => 'Contact Us page',
            'description' => 'Banner, form texts, phone, map link and the automatic reply emailed to visitors. Email and address come from “Contact details”.',
            'group' => 'contact_us',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'kicker' => ['type' => 'text', 'label' => 'Small heading', 'max' => 60],
                'heading' => ['type' => 'text', 'label' => 'Heading', 'max' => 120],
                'button' => ['type' => 'text', 'label' => 'Button text', 'max' => 30],
                'success' => ['type' => 'textarea', 'label' => 'Message shown after sending', 'max' => 300, 'rows' => 2],
                'phone_display' => ['type' => 'text', 'label' => 'Phone (shown)', 'max' => 40],
                'phone_href' => ['type' => 'url', 'label' => 'Phone link', 'help' => 'Format: tel:+918283822326'],
                'map_url' => ['type' => 'url', 'label' => 'Google Maps link', 'help' => 'Opened by the “Open in Google Maps” button.'],
                'map_place' => ['type' => 'text', 'label' => 'Place shown on the map', 'required' => false, 'max' => 200, 'help' => 'What you would type in Google Maps: the school’s name and town, or exact coordinates such as 30.8361, 76.1933. Leave empty to hide the map.'],
                'reply_text' => ['type' => 'paragraphs', 'label' => 'Automatic reply email – message', 'max' => 2000, 'help' => 'Emailed to the visitor after "Dear {first name},". Leave a blank line between paragraphs. The reference number, phone, email and address are added automatically.'],
                'reply_signoff' => ['type' => 'text', 'label' => 'Automatic reply email – signed by', 'max' => 80],
            ],
        ],

        /* ---------------- Resume page (/resume) ---------------- */

        'resume_page' => [
            'label' => 'Resume page',
            'description' => 'Banner, form texts, list of subjects and the automatic reply emailed to applicants.',
            'group' => 'resume',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'heading' => ['type' => 'text', 'label' => 'Form heading', 'max' => 80],
                'text' => ['type' => 'text', 'label' => 'Text under the heading', 'max' => 160],
                'subjects' => ['type' => 'lines', 'label' => 'Teaching subjects', 'help' => 'Choices in the “Teaching Subject(s)” list, one per line.', 'max_lines' => 40, 'max' => 2000, 'rows' => 9],
                'button' => ['type' => 'text', 'label' => 'Button text', 'max' => 30],
                'success' => ['type' => 'textarea', 'label' => 'Message shown after sending', 'max' => 300, 'rows' => 2],
                'reply_text' => ['type' => 'paragraphs', 'label' => 'Automatic reply email – message', 'max' => 2000, 'help' => 'Emailed to the applicant after "Dear {first name},". Leave a blank line between paragraphs. The reference number, phone, email and address are added automatically.'],
                'reply_signoff' => ['type' => 'text', 'label' => 'Automatic reply email – signed by', 'max' => 80],
            ],
        ],

        /* ---------------- Online Registration page (/online-registration) ---------------- */

        'registration_page' => [
            'label' => 'Online Registration page',
            'description' => 'Banner, “Now open” strip, form texts and list of classes.',
            'group' => 'registration',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'promo_kicker' => ['type' => 'text', 'label' => 'Strip – small heading', 'max' => 60],
                'promo_title' => ['type' => 'lines', 'label' => 'Strip – heading', 'max_lines' => 2, 'max' => 80],
                'promo_text' => ['type' => 'text', 'label' => 'Strip – text above the button', 'max' => 60],
                'promo_button' => ['type' => 'text', 'label' => 'Strip – button text', 'help' => 'The button jumps to the form.', 'max' => 30],
                'school_name' => ['type' => 'text', 'label' => 'School name above the form', 'max' => 120],
                'classes' => ['type' => 'lines', 'label' => 'Classes', 'help' => 'Choices in the “Class” and “Previous Qualification” lists, one per line, lowest first.', 'max_lines' => 30, 'max' => 1000, 'rows' => 14],
                'button' => ['type' => 'text', 'label' => 'Button text', 'max' => 30],
                'success' => ['type' => 'textarea', 'label' => 'Message shown after sending', 'max' => 300, 'rows' => 2, 'help' => 'The reference number is added automatically.'],
            ],
        ],

        /* ---------------- Mandatory Public Disclosure page (/mandatory-public-disclosure) ---------------- */

        'disclosure_page' => [
            'label' => 'Disclosure page – banner & SEO',
            'description' => 'Banner image and titles at the top of the Mandatory Public Disclosure page.',
            'group' => 'disclosure',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
                'heading' => ['type' => 'text', 'label' => 'Heading above the tables', 'max' => 80],
            ],
        ],

        'disclosure_general' => [
            'label' => 'Disclosure page – A – General Information',
            'description' => 'School name, affiliation, address, principal and contact.',
            'group' => 'disclosure',
            'fields' => $disclosureTable(),
        ],

        'disclosure_documents' => [
            'label' => 'Disclosure page – B – Documents',
            'description' => 'Certificates and committee lists. Paste a link to each document.',
            'group' => 'disclosure',
            'fields' => $disclosureTable(),
        ],

        'disclosure_academic' => [
            'label' => 'Disclosure page – C – Result and Academic',
            'description' => 'Fee structure, academic calendar and results.',
            'group' => 'disclosure',
            'fields' => $disclosureTable(),
        ],

        'disclosure_class_x' => [
            'label' => 'Disclosure page – Result Class X',
            'description' => 'Board results, one row per year.',
            'group' => 'disclosure',
            'fields' => $disclosureResults,
        ],

        'disclosure_class_xii' => [
            'label' => 'Disclosure page – Result Class XII',
            'description' => 'Board results, one row per year.',
            'group' => 'disclosure',
            'fields' => $disclosureResults,
        ],

        'disclosure_staff' => [
            'label' => 'Disclosure page – D – Staff',
            'description' => 'Number of staff, with an optional breakdown.',
            'group' => 'disclosure',
            'fields' => $disclosureTable($disclosureBreakdown),
        ],

        'disclosure_infrastructure' => [
            'label' => 'Disclosure page – E – Infrastructure',
            'description' => 'Campus, rooms, laboratories, toilets and inspection video.',
            'group' => 'disclosure',
            'fields' => $disclosureTable($disclosureBreakdown),
        ],

        /* ---------------- Fee Structure (/fee-structure) and Book List (/book-list) pages ---------------- */

        'fee_page' => [
            'label' => 'Fee Structure page – name, banner & SEO',
            'description' => 'Page name, banner image and heading of the Fee Structure page.',
            'group' => 'fee_structure',
            'fields' => $listPage,
        ],

        'fee_list' => [
            'label' => 'Fee Structure page – Classes',
            'description' => 'One accordion per class, each with its own table.',
            'group' => 'fee_structure',
            'fields' => $classTables,
        ],

        'book_page' => [
            'label' => 'Book List page – name, banner & SEO',
            'description' => 'Page name, banner image and heading of the Book List page.',
            'group' => 'book_list',
            'fields' => $listPage,
        ],

        'book_list' => [
            'label' => 'Book List page – Classes',
            'description' => 'One accordion per class, each with its own table.',
            'group' => 'book_list',
            'fields' => $classTables,
        ],

        /* ---------------- School ERP page (/school-erp-software) ---------------- */

        'erp_page' => [
            'label' => 'School ERP page – banner & SEO',
            'description' => 'Banner image and title at the top of the School ERP page.',
            'group' => 'school_erp',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 80],
                'meta_description' => ['type' => 'textarea', 'label' => 'Meta description (search results)', 'max' => 300, 'rows' => 2],
                'image' => ['type' => 'image', 'label' => 'Banner image', 'help' => 'Wide landscape photo, at least 1920px wide.'],
                'image_alt' => ['type' => 'text', 'label' => 'Image description (alt text)', 'max' => 160],
            ],
        ],

        'erp_intro' => [
            'label' => 'School ERP page – Introduction',
            'description' => 'Heading, text and two buttons beside the phone drawing.',
            'group' => 'school_erp',
            'fields' => [
                'pill' => ['type' => 'text', 'label' => 'Yellow label', 'max' => 40],
                'title' => ['type' => 'lines', 'label' => 'Heading', 'help' => 'Each line is shown on its own line.', 'max_lines' => 3],
                'subtitle' => ['type' => 'text', 'label' => 'Second heading', 'max' => 120],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 600, 'rows' => 3],
                'cta' => $cta('Blue button'),
                'cta_secondary' => $cta('White button'),
            ],
        ],

        'erp_stats' => [
            'label' => 'School ERP page – Figures',
            'description' => 'Yellow strip with key figures of the software.',
            'group' => 'school_erp',
            'toggleable' => true,
            'fields' => [
                'items' => [
                    'type' => 'repeater', 'label' => 'Figures', 'item_label' => 'Figure', 'min' => 1, 'max' => 4,
                    'fields' => [
                        'icon' => $emoji,
                        'value' => ['type' => 'text', 'label' => 'Number', 'max' => 12],
                        'label' => ['type' => 'text', 'label' => 'Label', 'max' => 40],
                    ],
                ],
            ],
        ],

        'erp_overview' => [
            'label' => 'School ERP page – Overview',
            'description' => 'What the software is, with ticked points.',
            'group' => 'school_erp',
            'toggleable' => true,
            'fields' => [
                'eyebrow' => $heading['eyebrow'],
                'title' => $heading['title'],
                'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 600, 'rows' => 3],
                'points' => ['type' => 'lines', 'label' => 'Points', 'help' => 'One point per line.', 'max_lines' => 8, 'max' => 800, 'rows' => 4],
            ],
        ],

        'erp_parents' => [
            'label' => 'School ERP page – Parent app',
            'description' => 'Cards with what parents can do in the app.',
            'group' => 'school_erp',
            'toggleable' => true,
            'fields' => ['eyebrow' => $heading['eyebrow'], 'title' => $heading['title'], 'cards' => $erpItems('Cards', 'Card', 12)],
        ],

        'erp_operations' => [
            'label' => 'School ERP page – School operations',
            'description' => 'How the school uses the software, beside a drawing.',
            'group' => 'school_erp',
            'toggleable' => true,
            'fields' => ['eyebrow' => $heading['eyebrow'], 'title' => ['type' => 'text', 'label' => 'Title', 'max' => 160], 'items' => $erpItems('Items', 'Item', 6)],
        ],

        'erp_modules' => [
            'label' => 'School ERP page – Modules',
            'description' => 'Cards with the software modules.',
            'group' => 'school_erp',
            'toggleable' => true,
            'fields' => ['eyebrow' => $heading['eyebrow'], 'title' => $heading['title'], 'cards' => $erpItems('Cards', 'Card', 18)],
        ],

        'erp_ecosystem' => [
            'label' => 'School ERP page – Who it is for',
            'description' => 'Blue panel with parents, teachers and administration.',
            'group' => 'school_erp',
            'toggleable' => true,
            'fields' => ['tag' => ['type' => 'text', 'label' => 'Small label', 'max' => 60], 'title' => ['type' => 'textarea', 'label' => 'Title', 'max' => 240, 'rows' => 2], 'roles' => $erpItems('Groups', 'Group', 5)],
        ],

        'erp_faq' => [
            'label' => 'School ERP page – FAQ',
            'description' => 'Questions that open to show the answer. The first one starts open.',
            'group' => 'school_erp',
            'toggleable' => true,
            'fields' => $heading + [
                'items' => [
                    'type' => 'repeater', 'label' => 'Questions', 'item_label' => 'Question', 'min' => 1, 'max' => 20,
                    'fields' => [
                        'question' => ['type' => 'text', 'label' => 'Question', 'max' => 200],
                        'answer' => ['type' => 'textarea', 'label' => 'Answer', 'max' => 1000, 'rows' => 3],
                    ],
                ],
            ],
        ],

        /* ---------------- Site-wide content ---------------- */

        'topbar' => [
            'label' => 'Top bar',
            'description' => 'Thin bar above the header.',
            'group' => 'global',
            'fields' => [
                'tagline' => ['type' => 'text', 'label' => 'Tagline', 'max' => 120],
                'links' => ['type' => 'repeater', 'label' => 'Links', 'item_label' => 'Link', 'min' => 0, 'max' => 8, 'fields' => $link],
                'erp_url' => ['type' => 'url', 'label' => '“School ERP” link'],
            ],
        ],

        'navigation' => [
            'label' => 'Navigation menu',
            'description' => 'Header menu, “School” dropdown and mobile menu.',
            'group' => 'global',
            'fields' => [
                'school_menu' => ['type' => 'repeater', 'label' => '“School” dropdown (also the mobile menu)', 'item_label' => 'Link', 'min' => 0, 'max' => 20, 'fields' => $link],
                'main' => ['type' => 'repeater', 'label' => 'Main menu', 'item_label' => 'Link', 'min' => 0, 'max' => 8, 'fields' => $link],
                'cta' => $cta('Header button'),
                'mobile_cta' => $cta('Mobile menu button'),
            ],
        ],

        'contact' => [
            'label' => 'Contact details',
            'description' => 'Shown in the top bar and footer.',
            'group' => 'global',
            'fields' => [
                'email' => ['type' => 'email', 'label' => 'Email'],
                'phone_display' => ['type' => 'text', 'label' => 'Phone (footer)', 'max' => 40],
                'phone_topbar' => ['type' => 'text', 'label' => 'Phone (top bar)', 'max' => 40],
                'phone_href' => ['type' => 'url', 'label' => 'Phone link', 'help' => 'Format: tel:01628263853'],
                'address' => ['type' => 'textarea', 'label' => 'Address', 'max' => 300, 'rows' => 2],
                'whatsapp_url' => ['type' => 'url', 'label' => 'WhatsApp link', 'help' => 'e.g. https://wa.me/911628263853 — also used by the floating button.'],
            ],
        ],

        'social' => [
            'label' => 'Social media',
            'description' => 'Icons in the top bar and footer.',
            'group' => 'global',
            'fields' => [
                'links' => [
                    'type' => 'repeater', 'label' => 'Profiles', 'item_label' => 'Profile', 'min' => 0, 'max' => 4,
                    'fields' => [
                        'icon' => ['type' => 'select', 'label' => 'Network', 'options' => ['facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn']],
                        'label' => ['type' => 'text', 'label' => 'Name (for screen readers)', 'max' => 40],
                        'url' => ['type' => 'url', 'label' => 'Profile link'],
                    ],
                ],
            ],
        ],

        'footer' => [
            'label' => 'Footer',
            'description' => 'Link columns, newsletter text and copyright.',
            'group' => 'global',
            'fields' => [
                'columns' => [
                    'type' => 'repeater', 'label' => 'Link columns', 'item_label' => 'Column', 'min' => 0, 'max' => 2,
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Column title', 'max' => 60],
                        'links' => ['type' => 'repeater', 'label' => 'Links', 'item_label' => 'Link', 'min' => 0, 'max' => 12, 'fields' => $link],
                    ],
                ],
                'contacts_title' => ['type' => 'text', 'label' => 'Contacts column title', 'max' => 60],
                'newsletter' => [
                    'type' => 'group', 'label' => 'Newsletter box',
                    'fields' => [
                        'title' => ['type' => 'text', 'label' => 'Title', 'max' => 60],
                        'text' => ['type' => 'textarea', 'label' => 'Text', 'max' => 300, 'rows' => 2],
                        'placeholder' => ['type' => 'text', 'label' => 'Email field placeholder', 'max' => 60],
                        'button' => ['type' => 'text', 'label' => 'Button text', 'max' => 30],
                    ],
                ],
                'copyright' => ['type' => 'text', 'label' => 'Copyright line', 'max' => 120],
                'region' => ['type' => 'text', 'label' => 'Region line', 'max' => 120],
            ],
        ],

        'seo' => [
            'label' => 'Search & sharing (SEO)',
            'description' => 'Page title, description and the image shown when the site is shared.',
            'group' => 'global',
            'fields' => [
                'title' => ['type' => 'text', 'label' => 'Page title', 'max' => 70],
                'description' => ['type' => 'textarea', 'label' => 'Meta description', 'max' => 300, 'rows' => 3],
                'og_image' => ['type' => 'image', 'label' => 'Sharing image', 'help' => '1200×630 works best.'],
            ],
        ],

    ],

];
