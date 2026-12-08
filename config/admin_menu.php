<?php

// Admin sidebar. Each group: label, icon, items [label, href, icon, match (request()->is patterns)].
// Items a role may not open are hidden automatically (see App\Http\Middleware\AdminAccess).
return [
    ['label' => 'Inbox', 'icon' => 'inbox', 'items' => [
        ['Leads', '/admin/leads', 'mail', ['admin/leads*', 'admin/submissions*']],
        ['Service requests', '/admin/requests', 'check', ['admin/requests*']],
        ['Chat log', '/admin/chats', 'chat', ['admin/chats*']],
        ['Customers', '/admin/customers', 'users', ['admin/customers*']],
        ['Spam & alerts', '/admin/inbox-settings', 'shield', ['admin/inbox-settings*']],
    ]],
    ['label' => 'Pages', 'icon' => 'brush', 'items' => [
        ['Visual Editor', '/admin/editor', 'brush', ['admin/editor*']],
        ['Edited texts', '/admin/contents', 'file', ['admin/contents*']],
        ['Menu & pages', '/admin/menu', 'menu', ['admin/menu*']],
    ]],
    ['label' => 'Content', 'icon' => 'book', 'items' => [
        ['Services', '/admin/services', 'sliders', ['admin/services*']],
        ['Projects', '/admin/projects', 'layers', ['admin/projects*']],
        ['Case studies', '/admin/cases', 'chart', ['admin/cases*']],
        ['Reviews', '/admin/reviews', 'chat', ['admin/reviews*']],
        ['Products', '/admin/products', 'download', ['admin/products*']],
        ['Blog Posts', '/admin/posts', 'pen', ['admin/posts*']],
        ['Courses', '/admin/courses', 'book', ['admin/courses*']],
        ['YouTube Videos', '/admin/videos', 'video', ['admin/videos*']],
    ]],
    ['label' => 'Media', 'icon' => 'image', 'items' => [
        ['Library', '/admin/media', 'image', ['admin/media*']],
    ]],
    ['label' => 'Marketing', 'icon' => 'megaphone', 'items' => [
        ['Forms', '/admin/forms', 'form', ['admin/forms*']],
        ['Legal & cookies', '/admin/legal', 'shield', ['admin/legal*']],
        ['Redirects', '/admin/redirects', 'link', ['admin/redirects*']],
        ['Settings', '/admin/settings', 'sliders', ['admin/settings*']],
    ]],
    ['label' => 'Data', 'icon' => 'layers', 'items' => [
        ['Import', '/admin/import', 'upload', ['admin/import*']],
        ['Backup & restore', '/admin/backup', 'download', ['admin/backup*']],
    ]],
    ['label' => 'Team & security', 'icon' => 'users', 'items' => [
        ['Admins & roles', '/admin/admins', 'users', ['admin/admins*']],
        ['Activity log', '/admin/activity', 'activity', ['admin/activity*']],
    ]],
];
