<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | Here you can change the default title of your admin panel.
    |
    | For detailed instructions you can look the title section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'title' => 'STech',
    'title_prefix' => 'STech | ',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    |
    | Here you can activate the favicon.
    |
    | For detailed instructions you can look the favicon section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_ico_only' => false,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | Here you can allow or not the use of external google fonts. Disabling the
    | google fonts may be useful if your admin panel internet access is
    | restricted somehow.
    |
    | For detailed instructions you can look the google fonts section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'google_fonts' => [
        'allowed' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Logo
    |--------------------------------------------------------------------------
    |
    | Here you can change the logo of your admin panel.
    |
    | For detailed instructions you can look the logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'logo' => '<b>S</b>Tech',
    'logo_img' => 'vendor/adminlte/dist/img/AdminLTELogo.png',
    'logo_img_class' => 'brand-image img-circle elevation-3',
    'logo_img_xl' => null,
    'logo_img_xl_class' => 'brand-image-xs',
    'logo_img_alt' => 'Stech Logo',

    /*
    |--------------------------------------------------------------------------
    | Authentication Logo
    |--------------------------------------------------------------------------
    |
    | Here you can setup an alternative logo to use on your login and register
    | screens. When disabled, the admin panel logo will be used instead.
    |
    | For detailed instructions you can look the auth logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'auth_logo' => [
        'enabled' => false,
        'img' => [
            'path' => 'vendor/adminlte/dist/img/AdminLTELogo.png',
            'alt' => 'Auth Logo',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloader Animation
    |--------------------------------------------------------------------------
    |
    | Here you can change the preloader animation configuration.
    |
    | For detailed instructions you can look the preloader section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'preloader' => [
        'enabled' => true,
        'img' => [
            'path' => 'vendor/adminlte/dist/img/AdminLTELogo.png',
            'alt' => 'AdminLTE Preloader Image',
            'effect' => 'animation__shake',
            'width' => 60,
            'height' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Menu
    |--------------------------------------------------------------------------
    |
    | Here you can activate and change the user menu.
    |
    | For detailed instructions you can look the user menu section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => true,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => true,
    'usermenu_desc' => true,
    'usermenu_profile_url' => true,

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Here we change the layout of your admin panel.
    |
    | For detailed instructions you can look the layout section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => null,
    'layout_fixed_navbar' => null,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the authentication views.
    |
    | For detailed instructions you can look the auth classes section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the admin panel.
    |
    | For detailed instructions you can look the admin panel classes here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_body' => 'text-sm',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-dark-primary elevation-4',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar of the admin panel.
    |
    | For detailed instructions you can look the sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    |
    | Here we can modify the right sidebar aka control sidebar of the admin panel.
    |
    | For detailed instructions you can look the right sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    |
    | Here we can modify the url settings of the admin panel.
    |
    | For detailed instructions you can look the urls section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_route_url' => false,
    'dashboard_url' => 'home',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => 'register',
    'password_reset_url' => 'password/reset',
    'password_email_url' => 'password/email',
    'profile_url' => false,

    /*
    |--------------------------------------------------------------------------
    | Laravel Mix
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Laravel Mix option for the admin panel.
    |
    | For detailed instructions you can look the laravel mix section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'enabled_laravel_mix' => false,
    'laravel_mix_css_path' => 'css/app.css',
    'laravel_mix_js_path' => 'js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar/top navigation of the admin panel.
    |
    | For detailed instructions you can look here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'menu' => [
        // Navbar items
        [
            'type' => 'navbar-search',
            'text' => 'search',
            'topnav_right' => true,
        ],
        [
            'type' => 'fullscreen-widget',
            'topnav_right' => true,
        ],

        // Sidebar items
        [
            'header' => 'Operaciones',
        ],
        [
            'text' => 'Vender',
            'url' => 'admin/vender',
            'icon' => 'far fa-fw fa fa-shopping-bag',
            'label' => '$',
            'label_color' => 'success',
            'icon_color' => 'success',
        ],
        [
            'text' => 'Comprobantes',
            'url' => 'admin/comprobantes',
            'icon' => 'far fa-fw fa-file',
        ],
        [
            'text' => 'Clientes y Proveedores',
            'url' => 'admin/entidades',
            'icon' => 'far fa-fw fa-user',
        ],

        [
            'text' => 'Compras',
            'icon' => 'far fa-fw fa fa-cart-arrow-down text-primary',
            'can' => 'gestionar-compras',
            'submenu' => [
                ['text' => 'Movimientos', 'url' => 'admin/movimientos', 'icon' => 'fas fa-fw fa-solid fa-list text-primary'],
                ['text' => 'Crear Ingreso desde Sunat', 'url' => 'admin/importar', 'icon' => 'fas fa-fw fa fa-cart-arrow-down text-primary'],
                ['text' => 'Crear Ingreso o Salida', 'url' => 'admin/movimientos/nuevo', 'icon' => 'fas fa-fw fa-caret-right text-primary'],
            ],
        ],

        [
            'text' => 'Productos',
            'url' => 'admin/productos',
            'icon' => 'far fa-fw fa fa-store',
            'can' => 'gestionar-productos',
        ],
        [
            'text' => 'Hospitalidad',
            'url' => 'admin/hospitality',
            'icon' => 'fas fa-fw fa-bed',
            'label' => 'Nuevo',
            'label_color' => 'info',
            'can' => 'gestionar-hospitality',
        ],
        [
            'text' => 'Reportes',
            'icon' => 'fas fa-fw fa-chart-bar',
            'submenu' => [
                ['text' => 'Reporte de Ventas', 'url' => 'admin/reportes/ventas', 'icon' => 'fas fa-fw fa-chart-line text-success'],
                ['text' => 'Lista de Precios', 'url' => 'admin/productos/listaPreciosPdf', 'icon' => 'fas fa-fw fa-file-pdf text-danger'],
            ],
        ],

        [
            'header' => 'Caja',
            'can' => 'gestionar-cajas',
        ],
        [
            'text' => 'Caja',
            'icon' => 'fa fa-fw fa-inbox',
            'can' => 'gestionar-cajas',
            'submenu' => [
                ['text' => 'Ingreso Caja', 'url' => 'admin/caja/ingreso', 'icon' => 'fas fa-fw fa-caret-right'],
                ['text' => 'Listado Cajas', 'url' => 'admin/caja/listado', 'icon' => 'fas fa-fw fa-caret-right'],
            ],
        ],

        [
            'header' => 'Configuración',
            'can' => 'gestionar-configuracion',
        ],
        [
            'text' => 'Facturación',
            'icon' => 'fa fa-fw fa-book',
            'can' => 'gestionar-facturacion',
            'submenu' => [
                ['text' => 'Empresa', 'url' => 'admin/empresa', 'icon' => 'fas fa-fw fa-caret-right'],
                ['text' => 'Series', 'url' => 'admin/series', 'icon' => 'fas fa-fw fa-caret-right'],
                ['text' => 'Tipo Cambio', 'url' => 'admin/tipocambio', 'icon' => 'fas fa-fw fa-caret-right'],
                ['text' => 'Monitor', 'url' => 'admin/comprobantes/monitor', 'icon' => 'fas fa-fw fa-exclamation-circle text-danger'],
                ['text' => 'Resumen De Boletas', 'url' => 'admin/resumen', 'icon' => 'fas fa-fw fa-file-archive text-purple'],

            ],
        ],
        [
            'text' => 'Seguridad',
            'icon' => 'fas fa-fw fa-shield-alt',
            'can' => 'gestionar-seguridad',
            'submenu' => [
                ['text' => 'Dashboard', 'url' => 'admin/seguridad', 'icon' => 'fas fa-fw fa-tachometer-alt text-primary'],
                ['text' => 'Usuarios', 'url' => 'admin/seguridad/usuarios', 'icon' => 'fas fa-fw fa-users text-info'],
                ['text' => 'Roles', 'url' => 'admin/seguridad/roles', 'icon' => 'fas fa-fw fa-user-tag text-warning'],
                ['text' => 'Permisos', 'url' => 'admin/seguridad/permisos', 'icon' => 'fas fa-fw fa-key text-danger'],
                ['text' => 'Almacén Empleado', 'url' => 'admin/user/almacen', 'icon' => 'fas fa-fw fa-warehouse text-secondary'],
            ],
        ],

        [
            'text' => 'Almacén',
            'icon' => 'fas fa-fw fa fa-building',
            'can' => 'gestionar-almacen',
            'submenu' => [
                ['text' => 'Proveedores', 'url' => 'admin/proveedores', 'icon' => 'fas fa-fw fa-caret-right'],

                ['text' => 'Almacenes', 'url' => 'admin/almacenes', 'icon' => 'fas fa-fw fa-caret-right'],
                ['text' => 'Categoría', 'url' => 'admin/categoria', 'icon' => 'fas fa-fw fa-caret-right'],
                ['text' => 'Unidad/Medida', 'url' => 'admin/medida', 'icon' => 'fas fa-fw fa-caret-right'],
            ],
        ],
        [
            'text' => 'Inventarios',
            'url' => 'admin/inventario',
            'icon' => 'fas fa-fw fa-clipboard-list text-info',
            'can' => 'gestionar-inventario',
        ],
        [
            'text' => 'Finanzas',
            'icon' => 'fas fa-fw fa-chart-line',
            'can' => 'gestionar-finanzas',
            'submenu' => [
                ['text' => 'Dashboard', 'url' => 'admin/finanzas', 'icon' => 'fas fa-fw fa-tachometer-alt text-primary'],
                ['text' => 'Movimientos', 'url' => 'admin/finanzas/movimientos', 'icon' => 'fas fa-fw fa-exchange-alt text-success'],
                ['text' => 'Cuentas por Pagar', 'url' => 'admin/finanzas/cuentas-por-pagar', 'icon' => 'fas fa-fw fa-file-invoice-dollar text-warning'],
                ['text' => 'Cuentas por Cobrar', 'url' => 'admin/finanzas/cuentas-por-cobrar', 'icon' => 'fas fa-fw fa-hand-holding-usd text-info'],
                ['text' => 'Reportes', 'url' => 'admin/finanzas/reportes', 'icon' => 'fas fa-fw fa-chart-bar text-secondary'],
                ['text' => 'Importar Comprobantes', 'url' => 'admin/finanzas/importar', 'icon' => 'fas fa-fw fa-download text-primary'],
            ],
        ],

        [
            'header' => 'E-COMMERCE',
            'can' => 'gestionar-ecommerce',
        ],
        [
            'text' => 'Tienda Online',
            'icon' => 'fas fa-fw fa-shopping-cart text-success',
            'can' => 'gestionar-ecommerce',
            'submenu' => [
                ['text' => 'Dashboard', 'url' => 'admin/ecommerce/dashboard', 'icon' => 'fas fa-fw fa-tachometer-alt text-primary'],
                ['text' => 'Productos', 'url' => 'admin/ecommerce/productos', 'icon' => 'fas fa-fw fa-box text-primary'],
                ['text' => 'Categorías', 'url' => 'admin/ecommerce/categorias', 'icon' => 'fas fa-fw fa-tags text-info'],
                ['text' => 'Pedidos', 'url' => 'admin/ecommerce/pedidos', 'icon' => 'fas fa-fw fa-clipboard-list text-warning'],
                ['text' => 'Ver Tienda', 'url' => 'tienda', 'icon' => 'fas fa-fw fa-external-link-alt text-success', 'target' => '_blank'],
            ],
        ],

        // Additional options
        ['header' => 'account_settings', 'can' => 'Administrador Configuracion'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    |
    | Here we can modify the menu filters of the admin panel.
    |
    | For detailed instructions you can look the menu filters section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    |
    | Here we can modify the plugins used inside the admin panel.
    |
    | For detailed instructions you can look the plugins section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Plugins-Configuration
    |
    */

    'plugins' => [
        'Datatables' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.13.7/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.13.7/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'DatatablesPlugins' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap4.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap4.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/keytable/2.12.1/js/dataTables.keyTable.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/keytable/2.12.1/js/keyTable.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/keytable/2.12.1/css/keyTable.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.full.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/sweetalert2@11',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/@sweetalert2/theme-bootstrap-4/bootstrap-4.min.css',
                ],
            ],
        ],
        'Pace' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
        'Inputmask' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/jquery.inputmask/5.0.9/jquery.inputmask.min.js',
                ],
            ],
        ],
        'Toastr' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js',
                ],
            ],
        ],
        'Dropzone' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//unpkg.com/dropzone@5/dist/min/dropzone.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//unpkg.com/dropzone@5/dist/min/dropzone.min.js',
                ],
            ],
        ],
        'Filterizr' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/filterizr/2.2.4/jquery.filterizr.min.js',
                ],
            ],
        ],
        'Popper' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js',
                ],
            ],
        ],
        'Daterangepicker' => [
            'active' => true, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.4/moment-with-locales.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css',
                ],
            ],
        ],
        'Bootstrapdatepicker' => [
            'active' => true, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/css/bootstrap-datepicker.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/js/bootstrap-datepicker.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/bootstrap-datepicker/1.10.0/locales/bootstrap-datepicker.es.min.js',
                ],
            ],
        ],
        'Stepper' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/bs-stepper/dist/css/bs-stepper.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/bs-stepper/dist/js/bs-stepper.min.js',
                ],
            ],
        ],
        'Fontawesome' => [
            'active' => false, // Cambiado a false según tu configuración
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    |
    | Here we change the IFrame mode configuration. Note these changes will
    | only apply to the view that extends and enable the IFrame mode.
    |
    | For detailed instructions you can look the iframe mode section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/IFrame-Mode-Configuration
    |
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 1000,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Livewire support.
    |
    | For detailed instructions you can look the livewire here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'livewire' => false,
];
