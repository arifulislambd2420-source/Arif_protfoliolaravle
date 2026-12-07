<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Form;
use App\Models\Post;
use App\Models\Video;

class PageController extends Controller
{
    public function page(string $page)
    {
        $posts = $page === 'blog' ? Post::published()->get() : collect();

        return view('pages.'.$page, compact('page', 'posts'));
    }

    public function courses()
    {
        return view('site.list', ['type' => 'courses', 'items' => Course::published()->get()]);
    }

    public function course(Course $course)
    {
        abort_unless($course->isLive() || auth()->check(), 404);

        return view('site.show', ['type' => 'courses', 'item' => $course]);
    }

    public function videos()
    {
        $items = Video::published()->get();

        return view('site.list', ['type' => 'videos', 'items' => $items, 'cats' => $items->pluck('category')->filter()->unique()]);
    }

    public function post(Post $post)
    {
        abort_unless($post->isLive() || auth()->check(), 404);

        return view('site.show', ['type' => 'posts', 'item' => $post]);
    }

    public function form(Form $form)
    {
        abort_unless($form->is_published, 404);

        return view('site.form', compact('form'));
    }
}
