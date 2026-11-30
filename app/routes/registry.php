<?php
// app/routes.php
// Route registry — the single source of truth for every URL in the app.
//
// name => [methods, pattern, handler, auth]
//   methods : 'GET', 'POST', or pipe-separated 'GET|POST'
//   pattern : '{id}' = numeric capture, '{slug:[a-z-]+}' = custom capture
//   handler : file relative to project root, required on match; handlers exit/return themselves
//   auth    : 'user' = requireAuth(), 'guest' = requireGuest(), null = public

return [
    'dashboard'      => ['GET',      '/',                           'app/dashboard_route.php',     'user'],
    'saved-items'    => ['GET',      '/wishlist',                   'app/saved_items_route.php',   'user'],
    'wishlet.view'   => ['GET',      '/wishlist/{id}',              'app/wishlet_view_route.php',  'user'],
    'wishlet.store'  => ['POST',     '/wishlets',                   'app/wishlet_store_route.php', 'user'],
    'items.partial'  => ['GET',      '/wishlist-items-partial',     'app/items_partial_route.php', 'user'],
    'item.delete'    => ['POST',     '/wishlist-items/{id}',        'app/item_delete_route.php',   'user'],
    'item.update'    => ['POST',     '/wishlist-items/{id}/update', 'app/item_update_route.php',   'user'],
    'item.assign'    => ['POST',     '/wishlist-items/{id}/assign', 'app/item_assign_route.php',   'user'],
    'item.add'       => ['POST',     '/add-item',                   'app/add-item.php',            'user'],
    'quick-save'     => ['GET',      '/quick-save',                 'app/quick_save.php',          'user'],
    'unassigned'     => ['GET',      '/unassigned',                 'app/unassigned_route.php',    'user'],
    'login'          => ['GET|POST', '/login',                      'app/login_route.php',         'guest'],
    'register'       => ['GET|POST', '/register',                   'app/register_route.php',      'guest'],
    'logout'         => ['GET|POST', '/logout',                     'app/logout_route.php',        'user'],
    'test-nav'       => ['GET',      '/test-nav',                   'app/test_nav_route.php',      'user'],
];