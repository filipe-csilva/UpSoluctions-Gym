<?php

use App\AdminLte\Filters\GateFilter;
use ColorlibHQ\AdminLte\Menu\Filters\ActiveFilter;
use ColorlibHQ\AdminLte\Menu\Filters\HrefFilter;
use ColorlibHQ\AdminLte\Menu\Filters\SearchFilter;

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | The default page title, and an optional prefix/postfix applied to every
    | page title set with @section('title', ...).
    |
    */

    'title' => 'GymControl',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    */

    'use_ico_only' => false,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | AdminLTE 4 uses Source Sans 3. Set to false to self-host or skip.
    |
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Logo
    |--------------------------------------------------------------------------
    |
    | The brand logo shown in the sidebar. `logo` accepts HTML and is
    | rendered UNESCAPED ({!! !!}) — only ever put trusted, hardcoded
    | markup here, never user-supplied or database-driven content.
    |
    */

    'logo' => '',
    'logo_img' => 'vendor/adminlte/img/AdminLTELogo.png',
    'logo_img_class' => 'brand-image opacity-75 shadow',
    'logo_img_alt' => '',

    /*
    |--------------------------------------------------------------------------
    | Authentication logo
    |--------------------------------------------------------------------------
    */

    'auth_logo' => [
        'enabled' => true,
        'img' => [
            'path' => 'vendor/adminlte/img/AdminLTELogo.png',
            'alt' => 'Auth Logo',
            'class' => '',
            'width' => 60,
            'height' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User menu (topbar dropdown)
    |--------------------------------------------------------------------------
    |
    | `usermenu_profile_url` is passed through `url()`, so set it to a path or
    | an absolute URL — not a route name. `adminlte:scaffold` prefixes its
    | routes with `admin`, so use 'admin/profile' once the profile section is
    | scaffolded. `false` hides the "Profile" button and lets "Sign out" fill
    | the footer.
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'text-bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => 'meus-dados',

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Body-level layout switches. These map directly to AdminLTE 4 body classes.
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => false,   // .layout-fixed
    'layout_fixed_navbar' => true,    // .fixed-header
    'layout_fixed_footer' => null,    // .fixed-footer
    'layout_dark_mode' => null,       // null = respect system / user toggle
    'layout_rtl' => false,            // Enable right-to-left layout

    /*
    |--------------------------------------------------------------------------
    | Footer & Preloader
    |--------------------------------------------------------------------------
    |
    | `footer_left` / `footer_right` accept HTML and are rendered UNESCAPED
    | ({!! !!}) — only ever put trusted, hardcoded markup here, never
    | user-supplied or database-driven content.
    |
    */

    'footer_left' => 'Copyright &copy; 2024-'.date('Y').' <a href="" class="text-decoration-none">Logic Sharp</a>. All rights reserved.',
    'footer_right' => '<span class="gym-footer-brand"><span>Gym</span><strong>Control</strong></span>',
    'preloader' => false,
    'control_sidebar' => false,
    'control_sidebar_theme' => 'dark',

    // Documentation URL used by the navbar "Documentation" link and the sidebar
    // "View documentation" CTA (false to hide the CTA). Defaults to the in-app
    // docs viewer served at /docs (see the `docs` keys below).
    'sidebar_docs_url' => false,

    // Bundled demo/showcase pages (Dashboard v2/v3, Widgets, UI, Forms, Tables,
    // Layout Options, Theme Generate, auth variants, error pages). Set false to
    // skip registering their routes in production.
    'demo' => false,
    'demo_middleware' => ['web', 'auth'],

    // In-app documentation viewer: renders this package's docs/*.md files at
    // /docs and /docs/{page}. Set 'docs' => false to disable the route.
    'docs' => false,
    'docs_middleware' => ['web'],

    'sidebar_breakpoint' => 'lg',     // sidebar-expand-{breakpoint}
    'sidebar_mini' => true,           // .sidebar-mini
    'sidebar_collapse' => false,      // start collapsed
    'sidebar_collapse_auto_size' => false,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'leave',

    /*
    |--------------------------------------------------------------------------
    | Color theme
    |--------------------------------------------------------------------------
    |
    | The sidebar uses data-bs-theme="dark" by default (dark sidebar on a
    | light page, matching the AdminLTE 4 demos). Set to 'light' for a light
    | sidebar.
    |
    | The four *_color keys repaint the chrome without touching SCSS: each one
    | is injected into the layout <head> as a CSS custom-property override
    | (see ColorlibHQ\AdminLte\Support\ThemeColors). Leave a key null to keep
    | the stock AdminLTE colour. `primary_color` also recolours links and the
    | primary button variants. Values must be hex — '#rgb' or '#rrggbb';
    | anything else is ignored. The /demo/theme-generator page previews these
    | live and writes the snippet for you.
    |
    */

    'sidebar_theme' => 'dark',  // 'dark' | 'light'

    'primary_color' => null,    // brand colour: links, .btn-primary, --bs-primary
    'sidebar_color' => null,    // .app-sidebar background
    'navbar_color' => null,     // .app-header background
    'footer_color' => null,     // .app-footer background

    /*
    |--------------------------------------------------------------------------
    | Custom body / element classes
    |--------------------------------------------------------------------------
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => 'fw-light',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'bg-body-secondary shadow',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-expand bg-body',
    'classes_topnav_nav' => 'navbar',
    'classes_topnav_container' => 'container-fluid',

    /*
    |--------------------------------------------------------------------------
    | Color mode toggle
    |--------------------------------------------------------------------------
    |
    | Shows the Light/Dark/Auto dropdown in the topbar (AdminLTE 4 feature).
    |
    */

    'color_mode_toggle' => true,

    /*
    |--------------------------------------------------------------------------
    | Menu
    |--------------------------------------------------------------------------
    |
    | The sidebar (and optional top-nav) menu. Each item is an array. Supported
    | keys:
    |
    |   'header'      => 'SECTION LABEL'            // a section header
    |   'text'        => 'Dashboard'               // link label (required for links)
    |   'route'       => 'dashboard'               // named route  -> url
    |   'url'         => 'admin/users'             // raw url (relative or absolute)
    |   'icon'        => 'bi bi-speedometer'       // Bootstrap Icons class
    |   'icon_color'  => 'primary'                 // optional text-{color}
    |   'label'       => 5                         // badge value
    |   'label_color' => 'primary'                 // badge color
    |   'active'      => ['admin/users*']          // url patterns that mark active
    |   'target'      => '_blank'                  // anchor target
    |   'can'         => 'view-users'              // gate/permission to show item
    |   'submenu'     => [ ...child items... ]     // nested items (treeview)
    |
    */

    'menu' => [
        // ---- Sidebar: mirrors the AdminLTE 4 demo sidebar ----
        [
            'text' => 'Dashboard',
            // 'url' => 'demo/dashboard-v2',
            'route' => 'dashboard',
            'icon' => 'bi bi-speedometer2',
            'can' => 'view-dashboard',
            // 'submenu' => [
            //     //['text' => 'Dashboard v1', 'url' => '/', 'icon' => 'bi bi-circle'],
            //     ['text' => 'Dashboard v2', 'url' => 'demo/dashboard-v2', 'icon' => 'bi bi-circle'],
            //     ['text' => 'Dashboard v3', 'url' => 'demo/dashboard-v3', 'icon' => 'bi bi-circle'],
            // ],
        ],
        [
            'text' => 'Cadastros',
            'route' => 'teachers.index',
            'icon' => 'bi bi-person-workspace',
            'can' => 'view-cadastros',
            'submenu' => [
                [
                    'text' => 'Alunos',
                    'route' => 'students.index',
                    'icon' => 'bi bi-person-vcard',
                    'can' => 'view-students',
                ],
                [
                    'text' => 'Instrutores',
                    'route' => 'teachers.index',
                    'icon' => 'bi bi-person-workspace',
                    'can' => 'view-teachers',
                ],
                [
                    'text' => 'Funcionários',
                    'route' => 'employees.index',
                    'icon' => 'bi bi-person-badge',
                    'can' => 'view-employees',
                ],
                [
                    'text' => 'Unidades',
                    'route' => 'units.index',
                    'icon' => 'bi bi-building',
                    'can' => 'view-units',
                ],
            ],
        ],
        // [
        //     'text' => 'Alunos',
        //     'route' => 'students.index',
        //     'icon' => 'bi bi-person-vcard',
        //     'can' => 'view-students',
        // ],
        // [
        //     'text' => 'Instrutores',
        //     'route' => 'teachers.index',
        //     'icon' => 'bi bi-person-workspace',
        //     'can' => 'view-teachers',
        // ],
        // [
        //     'text' => 'Funcionários',
        //     'route' => 'employees.index',
        //     'icon' => 'bi bi-person-badge',
        //     'can' => 'view-employees',
        // ],
        // [
        //     'text' => 'Unidades',
        //     'route' => 'units.index',
        //     'icon' => 'bi bi-building',
        //     'can' => 'view-units',
        // ],
        // [
        //     'text' => 'Usuários',
        //     'route' => 'users.index',
        //     'icon' => 'bi bi-people-fill',
        //     'can' => 'manage-users',
        // ],
        [
            'text' => 'Planos',
            'route' => 'plans.index',
            'icon' => 'bi bi-card-checklist',
            'can' => 'view-plans',
        ],
        [
            'text' => 'Matrículas',
            'route' => 'enrollments.index',
            'icon' => 'bi bi-journal-check',
            'can' => 'view-enrollments',
        ],
        [
            'text' => 'Financeiro',
            'icon' => 'bi bi-cash-coin',
            'can' => 'view-financial',
            'submenu' => [
                [
                    'text' => 'Lançamentos',
                    'route' => 'financial.index',
                    'icon' => 'bi bi-list-ul',
                    'can' => 'view-financial',
                    'active' => ['financial', 'financial/create'],
                ],
                [
                    'text' => 'Fluxo de caixa',
                    'route' => 'financial.cash-flow',
                    'icon' => 'bi bi-graph-up-arrow',
                    'can' => 'view-financial',
                    'active' => ['financial/cash-flow'],
                ],
            ],
        ],
        [
            'text' => 'Meu financeiro',
            'route' => 'student-financial.index',
            'icon' => 'bi bi-wallet2',
            'can' => 'view-student-financial',
        ],
        [
            'text' => 'Minha matrícula',
            'route' => 'student-enrollment.history',
            'icon' => 'bi bi-journal-check',
            'can' => 'view-student-enrollment',
        ],
        [
            'text' => 'Meu treino',
            'route' => 'student-workout.history',
            'icon' => 'bi bi-clipboard2-pulse',
            'can' => 'view-student-workout',
        ],
        [
            'text' => 'Minha frequência',
            'route' => 'student-attendance.history',
            'icon' => 'bi bi-calendar-check',
            'can' => 'view-student-attendance',
        ],
        [
            'text' => 'Meus alunos',
            'route' => 'teachers.my-students',
            'icon' => 'bi bi-people',
            'can' => 'view-teacher-students',
        ],
        [
            'text' => 'Comunicação',
            'icon' => 'bi bi-chat-square-text-fill',
            'submenu' => [
                [
                    'text' => 'Comunicados',
                    'url' => 'announcements',
                    'icon' => 'bi bi-megaphone-fill',
                    'can' => 'view-announcements',
                ],
                [
                    'text' => 'Mensagens',
                    'route' => 'messages.index',
                    'icon' => 'bi bi-chat-dots-fill',
                    'can' => 'view-messages',
                ],
            ],
        ],

        [
            'text' => 'Relatórios',
            'route' => 'reports.index',
            'icon' => 'bi bi-bar-chart-line',
            'can' => 'view-reports',
        ],
        [
            'text' => 'Presença',
            'route' => 'attendances.index',
            'icon' => 'bi bi-calendar-check',
            'can' => 'view-attendances',
        ],
        [
            'text' => 'Exercícios',
            'route' => 'exercises.index',
            'icon' => 'bi bi-activity',
            'can' => 'view-exercises',
        ],
        [
            'text' => 'Fichas de treino',
            'route' => 'workout-plans.index',
            'icon' => 'bi bi-clipboard2-pulse',
            'can' => 'view-workout-plans',
        ],
        [
            'text' => 'Avaliações físicas',
            'route' => 'assessments.index',
            'icon' => 'bi bi-clipboard2-data',
            'can' => 'view-assessments',
        ],
        [
            'text' => 'Meus Dados',
            'route' => 'students.me',
            'icon' => 'bi bi-person-gear',
            'can' => 'students-show',
        ],
        [
            'text' => 'Perfil',
            'route' => 'profile.edit',
            'icon' => 'bi bi-person-circle',
        ],
        [
            'text' => 'Configurações',
            'route' => 'settings.index',
            'icon' => 'bi bi-gear-fill',
            'can' => 'manage-settings',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu filters
    |--------------------------------------------------------------------------
    |
    | Filters transform each menu item before rendering. Add your own classes
    | here (must implement ColorlibHQ\AdminLte\Menu\Filters\FilterInterface).
    | The defaults handle gates, active state, hrefs, and search items.
    |
    */

    'filters' => [
        GateFilter::class,
        HrefFilter::class,
        ActiveFilter::class,
        SearchFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins
    |--------------------------------------------------------------------------
    |
    | Optional JavaScript libraries integrated with AdminLTE 4. Disable plugins
    | you don't use to avoid loading unnecessary assets.
    |
    */

    'plugins' => [
        'flatpickr' => [
            'enabled' => false,
            'css' => 'vendor/flatpickr/flatpickr.min.css',
            'js' => 'vendor/flatpickr/flatpickr.min.js',
        ],
        'tom_select' => [
            'enabled' => false,
            'css' => 'vendor/tom-select/tom-select.bootstrap5.min.css',
            'js' => 'vendor/tom-select/tom-select.complete.min.js',
        ],
        'tabulator' => [
            'enabled' => false,
            'css' => 'vendor/tabulator-tables/tabulator.min.css',
            'js' => 'vendor/tabulator-tables/tabulator.min.js',
        ],
        'quill' => [
            'enabled' => false,
            'css' => 'vendor/quill/quill.snow.css',
            'js' => 'vendor/quill/quill.min.js',
        ],
        'apexcharts' => [
            'enabled' => false,
            'js' => 'vendor/apexcharts/apexcharts.min.js',
        ],
        'jsvectormap' => [
            'enabled' => false,
            'css' => 'vendor/jsvectormap/jsvectormap.min.css',
            // The library first, then the world map data (registers the 'world' map).
            'js' => [
                'vendor/jsvectormap/jsvectormap.min.js',
                'vendor/jsvectormap/maps/world.js',
            ],
        ],
        'fullcalendar' => [
            'enabled' => false,
            'css' => 'vendor/fullcalendar/index.global.min.css',
            'js' => 'vendor/fullcalendar/index.global.min.js',
        ],
        'sortablejs' => [
            'enabled' => false,
            'js' => 'vendor/sortablejs/sortablejs.min.js',
        ],
    ],

];
