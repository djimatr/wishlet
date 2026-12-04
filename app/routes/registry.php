<?php
// app/routes/registry.php
// Route registry — the single source of truth for every URL in the app.
//
// name => [methods, pattern, handler, auth]
//   methods : 'GET', 'POST', or pipe-separated 'GET|POST'
//   pattern : '{id}' = numeric capture, '{slug:[a-z-]+}' = custom capture
//   handler : file relative to project root, required on match
//   auth    : 'user' = requireAuth(), 'guest' = requireGuest(), null = public

return [
    'dashboard'      => ['GET',      '/',                               'app/routes/dashboard.php',         'user'],
    'saved-items'    => ['GET',      '/wishlist',                       'app/routes/saved_items.php',       'user'],
    'wishlet.view'   => ['GET',      '/wishlist/{id}',                  'app/routes/wishlet_view.php',      'user'],
    'wishlet.store'  => ['POST',     '/wishlets',                       'app/routes/wishlet_store.php',     'user'],
    'wishlet.delete' => ['POST',     '/wishlets/{id}',                  'app/routes/wishlet_delete.php',    'user'],
    'items.partial'  => ['GET',      '/wishlist-items-partial',         'app/routes/items_partial.php',     'user'],
    'item.delete'    => ['POST',     '/wishlist-items/{id}',            'app/routes/item_delete.php',       'user'],
    'item.update'    => ['POST',     '/wishlist-items/{id}/update',     'app/routes/item_update.php',       'user'],
    'item.assign'    => ['POST',     '/wishlist-items/{id}/assign',     'app/routes/item_assign.php',       'user'],
    'item.add'       => ['POST',     '/add-item',                       'app/routes/add-item.php',          'user'],
    'quick-save'     => ['GET',      '/quick-save',                     'app/routes/quick_save.php',        'user'],
    'unassigned'     => ['GET',      '/unassigned',                     'app/routes/unassigned.php',        'user'],
    'santa.view'     => ['GET',      '/wishlist/{id}/santa',            'app/routes/santa_view.php',        'user'],
    'santa.exclusions'=> ['POST',    '/wishlist/{id}/santa/exclusions', 'app/routes/santa_exclusions.php',  'user'],
    'santa.draw'     => ['POST',     '/wishlist/{id}/santa/draw',       'app/routes/santa_draw.php',        'user'],
    'santa.players'  => ['POST',     '/wishlist/{id}/santa/players',    'app/routes/santa_players.php',     'user'],
    'santa.preset'   => ['POST',     '/wishlist/{id}/santa/presets',    'app/routes/santa_preset.php',      'user'],
    'santa.mine'     => ['GET',      '/santa',                          'app/routes/santa_mine.php',        'user'],
    'santa.resend'   => ['POST',     '/santa/{id}/resend',              'app/routes/santa_resend.php',      'user'],
    'trash'          => ['GET',      '/trash',                          'app/routes/trash.php',             'user'],
    'family'         => ['GET',      '/family',                         'app/routes/family.php',            'user'],
    'family.create'  => ['POST',     '/family',                         'app/routes/family_create.php',     'user'],
    'family.child.add'  => ['POST',  '/family/child',                   'app/routes/family_child_add.php',  'user'],
    'family.child.edit' => ['POST',  '/family/child/{id}',              'app/routes/family_child_edit.php', 'user'],
    'family.signin'  => ['GET|POST', '/family/signin',                  'app/routes/family_signin.php',     'guest'],
    'item.restore'   => ['POST',     '/wishlist-items/{id}/restore',    'app/routes/item_restore.php',      'user'],
    'wishlet.restore'=> ['POST',     '/wishlets/{id}/restore',          'app/routes/wishlet_restore.php',   'user'],
    'login'          => ['GET|POST', '/login',                          'app/routes/login.php',             'guest'],
    'register'       => ['GET|POST', '/register',                       'app/routes/register.php',          'guest'],
    'logout'         => ['GET|POST', '/logout',                         'app/routes/logout.php',            'user'],
    'test-nav'       => ['GET',      '/test-nav',                       'app/routes/test_nav.php',          'user'],
    'shared.view'    => ['GET',      '/w/{token:[a-f0-9]+}',            'app/routes/shared_view.php',       null],
    'shared.claim'   => ['POST',     '/w/{token:[a-f0-9]+}/claim/{id}', 'app/routes/shared_claim.php',      null],
    'wishlet.share'  => ['POST',     '/wishlets/{id}/share',            'app/routes/wishlet_share.php',     'user'],
    'wishlet.invite' => ['POST',     '/wishlets/{id}/invite',           'app/routes/wishlet_invite.php',    'user'],
    'verify'         => ['GET',      '/verify',                         'app/routes/verify.php',        null],
    'healthz'        => ['GET',      '/healthz',                        'app/routes/healthz.php',       null],
];