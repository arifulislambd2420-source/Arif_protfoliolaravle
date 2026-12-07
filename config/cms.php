<?php

// Admin content resources (blog posts, courses, videos, forms).
// Add a field here + a DB column and it appears in the editor automatically.
// Field types: text, textarea, html, image, bool, number, url, datetime, fields (form builder)
//   title  : the column used as the item's name        url    : public address ({slug} is replaced)
//   side   : fields shown in the right column         schedule/seo : show those boxes in the editor
return [
    'posts' => ['model' => App\Models\Post::class, 'label' => 'Blog Posts', 'title' => 'title', 'url' => '/blog/{slug}', 'schedule' => true, 'seo' => true,
        'side' => ['image'],
        'fields' => ['title' => 'text', 'slug' => 'text', 'excerpt' => 'textarea', 'body' => 'html', 'image' => 'image',
            'meta_title' => 'text', 'meta_description' => 'textarea', 'sort' => 'number'],
    ],
    'courses' => ['model' => App\Models\Course::class, 'label' => 'Courses', 'title' => 'title', 'url' => '/courses/{slug}', 'schedule' => true, 'seo' => true,
        'side' => ['image', 'price', 'sale_price'],
        'fields' => ['title' => 'text', 'slug' => 'text', 'excerpt' => 'textarea', 'body' => 'html', 'image' => 'image',
            'price' => 'text', 'sale_price' => 'text', 'buy_url' => 'url', 'youtube_url' => 'url',
            'meta_title' => 'text', 'meta_description' => 'textarea', 'sort' => 'number'],
    ],
    'videos' => ['model' => App\Models\Video::class, 'label' => 'YouTube Videos', 'title' => 'title', 'url' => '/videos', 'schedule' => true, 'seo' => false,
        'side' => ['category'],
        'fields' => ['title' => 'text', 'youtube_url' => 'url', 'category' => 'text', 'description' => 'textarea', 'sort' => 'number'],
    ],
    'forms' => ['model' => App\Models\Form::class, 'label' => 'Forms', 'title' => 'name', 'url' => '/f/{slug}', 'schedule' => false, 'seo' => false,
        'side' => [],
        'fields' => ['name' => 'text', 'slug' => 'text', 'fields' => 'fields', 'button_text' => 'text', 'success_message' => 'textarea',
            'redirect_url' => 'url', 'track_event' => 'text', 'notify_email' => 'text', 'sort' => 'number'],
    ],
];
