{{-- Extra SEO tags, all controlled from Admin → Settings → SEO. Nothing here prints unless it is filled in. --}}
@php
    $tw = ltrim(trim((string) setting('twitter_handle', '')), '@');
    $domain = rtrim(url('/'), '/');
    $abs = fn ($u) => str_starts_with((string) $u, 'http') ? $u : url($u);
@endphp
@if($g = setting('google_verify'))<meta name="google-site-verification" content="{{ $g }}">@endif
@if($b = setting('bing_verify'))<meta name="msvalidate.01" content="{{ $b }}">@endif
@if($f = setting('facebook_verify'))<meta name="facebook-domain-verification" content="{{ $f }}">@endif
@if($p = setting('pinterest_verify'))<meta name="p:domain_verify" content="{{ $p }}">@endif
@if($c = setting('theme_color'))<meta name="theme-color" content="{{ $c }}">@endif
<meta property="og:locale" content="{{ $seoLocale ?? 'en_US' }}">
@if($tw)<meta name="twitter:site" content="{{ '@'.$tw }}"><meta name="twitter:creator" content="{{ '@'.$tw }}">@endif
<meta name="twitter:title" content="{{ $pageTitle ?? '' }}">
<meta name="twitter:description" content="{{ $pageDesc ?? '' }}">
@if(! empty($shareImg))<meta name="twitter:image" content="{{ $abs($shareImg) }}">@endif
@if(setting('schema_on'))
@php
    $ldType = in_array(setting('schema_type'), ['Person', 'Organization', 'LocalBusiness'], true) ? setting('schema_type') : 'Person';
    $name = setting('schema_name') ?: setting('site_name', 'Ariful Islam');
    $same = collect(\App\Http\Controllers\Admin\SettingsController::SOCIALS)->keys()->map(fn ($k) => setting($k))->filter()->values()->all();
    $entity = array_filter([
        '@type' => $ldType, '@id' => $domain.'/#entity', 'name' => $name, 'url' => $domain.'/',
        'image' => $abs(setting('schema_image') ?: '/images/ariful-islam.jpg'),
        'description' => setting('site_description'),
        'jobTitle' => $ldType === 'Person' ? setting('schema_job') : null,
        'slogan' => $ldType !== 'Person' ? setting('schema_job') : null,
        'telephone' => setting('schema_phone'), 'email' => setting('schema_email'),
        'address' => (setting('schema_city') || setting('schema_country')) ? array_filter([
            '@type' => 'PostalAddress', 'addressLocality' => setting('schema_city'), 'addressCountry' => setting('schema_country'),
        ]) : null,
        'sameAs' => $same ?: null,
        'knowsAbout' => array_values(array_filter(array_map('trim', explode(',', (string) setting('schema_knows', ''))))) ?: null,
    ]);
    $graph = [$entity, array_filter([
        '@type' => 'WebSite', '@id' => $domain.'/#website', 'url' => $domain.'/', 'name' => setting('site_name', $name),
        'inLanguage' => str_replace('_', '-', $seoLocale ?? 'en_US'), 'publisher' => ['@id' => $domain.'/#entity'],
    ])];

    // breadcrumbs: Home → section → this page
    $segs = array_values(array_filter(explode('/', trim(request()->path(), '/'))));
    if ($segs) {
        $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $domain.'/']];
        $acc = '';
        foreach ($segs as $i => $s) {
            $acc .= '/'.$s;
            $last = $i === count($segs) - 1;
            $label = ($last && ! empty($item)) ? ($item->title ?? $item->name ?? ucfirst(str_replace('-', ' ', $s))) : ucfirst(str_replace('-', ' ', $s));
            $crumbs[] = ['@type' => 'ListItem', 'position' => $i + 2, 'name' => $label, 'item' => url($acc)];
        }
        $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];
    }

    // posts → Article, courses → Course
    if (! empty($item) && isset($item->slug) && request()->is('blog/*')) {
        $graph[] = array_filter([
            '@type' => 'Article', 'headline' => $item->meta_title ?: $item->title, 'description' => $pageDesc ?? null,
            'image' => $item->image ? $abs($item->image) : $abs($shareImg ?? '/images/og-default.jpg'),
            'datePublished' => optional($item->publish_at ?: $item->created_at)->toAtomString(), 'dateModified' => optional($item->updated_at)->toAtomString(),
            'author' => ['@id' => $domain.'/#entity'], 'publisher' => ['@id' => $domain.'/#entity'],
            'mainEntityOfPage' => url()->current(),
        ]);
    } elseif (! empty($item) && isset($item->slug) && request()->is('courses/*')) {
        $graph[] = array_filter([
            '@type' => 'Course', 'name' => $item->title, 'description' => $pageDesc ?? null,
            'provider' => ['@type' => 'Organization', 'name' => $name, 'sameAs' => $domain.'/'],
            'image' => $item->image ? $abs($item->image) : null, 'url' => url()->current(),
        ]);
    }
@endphp
<script type="application/ld+json">{!! json_encode(['@'.'context' => 'https://schema.org', '@'.'graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
