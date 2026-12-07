# arifulislambd.com — Laravel portfolio + CMS

## চালু করা (লোকাল)
```bash
composer install
cp .env.example .env        # ADMIN_EMAIL / ADMIN_PASSWORD বদলে নিন
php artisan key:generate
touch database/database.sqlite   # (MySQL চাইলে .env-এ DB_ সেট করুন)
php artisan migrate --seed
php artisan storage:link
php artisan serve           # http://localhost:8000  ·  admin: /admin
```
প্রোডাকশনে: `APP_ENV=production`, `APP_DEBUG=false`, তারপর `php artisan optimize`.

## কী কী আছে
- **পেজ**: Home, About, Services, Projects, Case Studies, Reviews, Products, Blog (Claude Design থেকে) + Courses, Videos, Blog post, Form পেজ।
- **ইনলাইন এডিট**: লগইন করে যেকোনো পেজে নিচের বারে **✎ Edit page** → টেক্সটে ক্লিক করে লিখুন (অটো সেভ)। ছবিতে ক্লিক = ছবি বদল/আপলোড। Alt/Ctrl+ক্লিক লিংকে = URL বদল। Admin → Edited texts থেকে আগের ডিজাইনে রিসেট।
- **কোর্স / ইউটিউব ভিডিও / ব্লগ**: Admin থেকে যোগ-এডিট। ভিডিও ক্লিক করলে তবেই YouTube লোড হয় (পেজ দ্রুত)।
- **ফর্ম বিল্ডার**: Admin → Forms। যেকোনো টেক্সটে `[form contact]` লিখলে ফর্ম বসে যায়, বা `/f/contact`। সাবমিশন দেখা + CSV, ইমেইল নোটিফিকেশন।
- **কালার টেমপ্লেট**: Admin → Theme & Tracking — ৬টা টেমপ্লেট + যেকোনো রং আলাদা বদল + Custom CSS। নতুন টেমপ্লেট: `config/themes.php`।
- **ট্র্যাকিং**: Meta Pixel + **Conversions API** (একই event_id → ডুপ্লিকেট হয় না), GA4 + Measurement Protocol, GTM, TikTok Pixel, কাস্টম head/body কোড। ফর্ম সাবমিট = Lead (ব্রাউজার + সার্ভার)। WhatsApp/ফোন/ইমেইল ক্লিক = Contact। যেকোনো বাটনে `data-track="EventName"`। সার্ভার কল রেসপন্স পাঠানোর পরে হয়, তাই সাইট স্লো হয় না।
- **নতুন কন্টেন্ট টাইপ**: `config/cms.php`-এ একটা এন্ট্রি + মাইগ্রেশন — অ্যাডমিন অটো তৈরি হবে।

## ফাইল ম্যাপ
- ডিজাইন পেজ: `resources/views/pages/*` · হেডার/ফুটার: `resources/views/partials/`
- ডিজাইনের আসল টেক্সট: `resources/content/defaults.json` (এডিট করা লেখা DB-এর `contents` টেবিলে)
- ট্র্যাকিং: `app/Services/Tracking.php` · CMS: `app/Support/Cms.php` · অ্যাডমিন: `app/Http/Controllers/Admin/AdminController.php`
