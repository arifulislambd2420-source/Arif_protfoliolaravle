<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Form;
use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // the first admin is the Super Admin; an admin that already exists is never touched (its password and role stay as they are)
        User::firstOrCreate(['email' => env('ADMIN_EMAIL', 'admin@arifulislambd.com')], [
            'name' => 'Ariful Islam', 'password' => bcrypt(env('ADMIN_PASSWORD', 'change-me-now')), 'role' => 'super_admin', 'is_active' => true,
        ]);
        Form::firstOrCreate(['slug' => 'contact'], [
            'name' => 'Contact', 'button_text' => 'Send message', 'track_event' => 'Lead',
            'success_message' => 'Thanks! I will reply within 24 hours.',
            'fields' => [
                ['label' => 'Name', 'name' => 'name', 'type' => 'text', 'required' => true],
                ['label' => 'Phone / WhatsApp', 'name' => 'phone', 'type' => 'tel', 'required' => true],
                ['label' => 'Email', 'name' => 'email', 'type' => 'email', 'required' => false],
                ['label' => 'Service', 'name' => 'service', 'type' => 'select', 'options' => 'Facebook Ads, Google Ads, Tracking setup, Website, Automation'],
                ['label' => 'Message', 'name' => 'message', 'type' => 'textarea'],
            ],
        ]);
        Course::firstOrCreate(['slug' => 'facebook-ads-a-to-z'], [
            'title' => 'Facebook Ads A to Z', 'excerpt' => 'From campaign setup to Pixel + CAPI tracking.', 'price' => '৳2,000', 'sale_price' => '৳999',
            'body' => '<p>Demo course — edit it in Admin → Courses.</p>',
        ]);
        Video::firstOrCreate(['youtube_url' => 'https://youtu.be/3qPpBN9uPtM'], ['title' => 'Free tutorial', 'category' => 'Facebook Ads']);
        Post::firstOrCreate(['slug' => 'welcome'], ['title' => 'Welcome to my blog', 'excerpt' => 'Demo post — edit it in Admin → Blog Posts.', 'body' => '<p>Hello!</p>[form contact]']);

        // blog posts written for the site (each one is only created if its slug is new)
        $this->call(WebsiteLaunchChecklistPostSeeder::class);
    }
}
