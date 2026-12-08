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

    /** One service / project / case study / product (added in Admin > Content). */
    public function catalog(string $slug, string $type)
    {
        abort_unless(isset(\App\Services\Catalog::TYPES[$type]), 404);
        $m = \App\Services\Catalog::TYPES[$type]['model'];
        $item = $m::where('slug', $slug)->firstOrFail();
        abort_unless($item->isLive() || auth()->check(), 404);
        $related = $m::published()->where('id', '!=', $item->id)->when($item->category, fn ($q) => $q->where('category', $item->category))->limit(3)->get();

        return view('site.catalog', compact('type', 'item', 'related'));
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

    /** A student types the course access code → this browser may open every lesson. */
    public function unlock(\Illuminate\Http\Request $request, Course $course)
    {
        abort_unless($course->isLive() || auth()->check(), 404);
        $code = trim((string) $request->input('code'));
        if ($course->access_code && $code !== '' && hash_equals(mb_strtolower(trim($course->access_code)), mb_strtolower($code))) {
            $request->session()->put('course_unlocked.'.$course->id, true);

            return redirect('/courses/'.$course->slug.'#content')->with('form_ok', 'Unlocked — enjoy the course!');
        }

        return redirect('/courses/'.$course->slug.'#content')->with('unlock_err', 'That code is not right. Please check it and try again.');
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

    /** Privacy / Terms / Cookie pages: starter text, editable from the visual editor. */
    public function legal(string $doc)
    {
        abort_unless(in_array($doc, ['privacy', 'terms', 'cookies'], true), 404);

        return view('site.legal', ['doc' => $doc]);
    }

    public function form(Form $form)
    {
        abort_unless($form->is_published, 404);

        return view('site.form', compact('form'));
    }
}
