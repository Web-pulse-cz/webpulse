<?php

/*
|--------------------------------------------------------------------------
| Module permissions (middleware `module:{slug}`)
|--------------------------------------------------------------------------
|
| Slug = název DB tabulky = slug v admin menu / user group permissions /
| sites.settings.enabled_modules.
|
| Pravidlo: modul musí být povolený na stránce (enabled_modules) A ve skupině
| (permissions[].permissions.view|edit|delete). GET → view, DELETE → delete,
| ostatní metody → edit. Superadmin (user_group_id 1) projde vždy.
|
*/

return [

    /*
    | Číselníky, které čtou formuláře napříč moduly — GET povolen každému
    | přihlášenému. Zápis dál vyžaduje oprávnění k modulu.
    */
    'shared_read' => [
        'languages',
        'countries',
        'currencies',
        'tax_rates',
        'changelogs',
    ],

    /*
    | Čtecí závislosti: GET na modul (klíč) je povolen i tomu, kdo smí číst
    | některý z uvedených modulů — např. faktura načítá klienty a projekty
    | do selectu. Zjištěno z volání API v admin/app (stav 2026-12-09).
    */
    'read_dependents' => [
        'clients' => ['invoices', 'price_offers', 'projects'],
        'projects' => ['invoices', 'price_offers', 'project_time_entries', 'project_tasks', 'employee_contracts'],
        'invoices' => ['clients'],
        'price_offers' => ['clients', 'projects'],
        'employee_contracts' => ['projects', 'employees'],
        'project_tasks' => ['projects', 'project_time_entries'],
        'project_time_entries' => ['project_tasks'],
        'users' => ['leagues', 'projects', 'project_time_entries', 'project_tasks', 'sites'],
        'sites' => ['employees'],
        'employees' => ['shifts', 'employee_contracts'],
        'activities' => ['users_has_activities', 'contacts'],

        'allergens' => ['meals', 'menus', 'foodstuffs', 'recipes'],
        'foodstuffs' => ['recipes', 'calorie_measurements'],
        'recipes' => ['meals'],
        'meals' => ['menus'],
        'restaurant_tables' => ['reservations'],

        'apartments' => ['apartment_reservations'],
        'apartment_types' => ['apartments'],
        'apartment_reservations' => ['apartments'],
        'buildings' => ['apartments'],
        'amenities' => ['apartments'],
        'seasons' => ['apartments'],

        'courses' => ['games'],
        'players' => ['games'],

        'customers' => ['vouchers'],
        'contacts' => ['contact_board_sections'],
    ],

];
