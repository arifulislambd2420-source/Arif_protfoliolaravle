<?php

// Roles and what they can do. '*' = everything.
return [
    'abilities' => [
        'dashboard' => 'See the dashboard',
        'leads' => 'Work with leads (inbox)',
        'inbox_settings' => 'Spam filter, blocklist & notifications',
        'content' => 'Posts, courses and videos',
        'media' => 'Media library',
        'editor' => 'Visual editor and page texts',
        'marketing' => 'Forms, settings, SEO, redirects and tracking',
        'users' => 'Admins & roles',
        'activity' => 'Activity log',
    ],

    'roles' => [
        'super_admin' => ['label' => 'Super Admin', 'desc' => 'Full access, including admins and settings.', 'abilities' => ['*']],
        'editor' => ['label' => 'Editor', 'desc' => 'Edits pages, content and media. No leads, settings or admins.', 'abilities' => ['dashboard', 'content', 'media', 'editor']],
        'support' => ['label' => 'Support', 'desc' => 'Handles leads only.', 'abilities' => ['dashboard', 'leads']],
    ],
];
