@extends('layouts.site')
@section('title', 'My Account')
@section('head')
<meta name="robots" content="noindex, nofollow">
<link rel="stylesheet" href="/css/account.css?v={{ filemtime(public_path('css/account.css')) }}">
@endsection
@php
    use App\Models\FormSubmission as L;
    use App\Services\Payments;
    $wa = \App\Services\LeadParser::waNumber(setting('whatsapp')) ?: '8801874783819';
    $icon = ['course' => '🎓', 'product' => '📦', 'service' => '🛠️'];
    $kindName = ['course' => 'Course', 'product' => 'Digital product', 'service' => 'Service'];
    $fcolor = ['pending' => 'warn', 'in_progress' => 'info', 'completed' => 'ok', 'cancelled' => 'err'];
    $steps = ['pending' => 1, 'in_progress' => 2, 'completed' => 3, 'cancelled' => 0];
    $coursesBought = $orders->where('order_kind', 'course');
    $productsBought = $orders->where('order_kind', 'product');
    $servicesBought = $orders->where('order_kind', 'service');
    $money = fn ($n) => $n > 0 ? Payments::money($n) : '—';
@endphp
@section('content')
<div class="my"><div class="wrap">
  @include('account.partials.flash')

  <div class="my-hero">
    <div class="my-av">{{ $c->initials() }}</div>
    <div>
      <h1>Hello, {{ $c->firstName() }} 👋</h1>
      <p>Welcome to your account. Everything you get from {{ setting('site_name', 'us') }} is here.</p>
      <div class="my-badges">
        <span class="my-badge">✉️ {{ $c->email }} @if($c->email_verified_at)✓@endif</span>
        @if($c->whatsapp)<span class="my-badge">💬 {{ $c->whatsapp }} @if($c->whatsapp_verified_at)✓@endif</span>@endif
        <span class="my-badge">Member since {{ $c->created_at->format('M Y') }}</span>
      </div>
    </div>
    <div class="go"><a href="/courses">Browse courses</a><a class="ln" href="/account/profile">Profile</a></div>
  </div>

  <div class="my-stats">
    <div class="my-stat"><i>🎓</i><b>{{ $owned->count() }}</b><span>Courses you own</span></div>
    <div class="my-stat"><i>📦</i><b>{{ $productsBought->count() }}</b><span>Digital products</span></div>
    <div class="my-stat"><i>🛠️</i><b>{{ $servicesBought->count() }}</b><span>Service requests</span></div>
    <div class="my-stat"><i>💳</i><b>{{ $money($spent) }}</b><span>Total paid</span></div>
  </div>

  {{-- ---------- courses ---------- --}}
  <div class="my-h"><div><h2>🎓 My courses</h2><p>Open a course and keep learning.</p></div><a href="/courses">All courses →</a></div>
  @if($coursesBought->isEmpty())
    <div class="my-empty"><b>You have not joined a course yet</b>Learn Meta Ads, tracking and automation step by step. Your courses will appear right here.<br><a class="my-cta" href="/courses">See the courses</a></div>
  @else
    <div class="my-grid">
      @foreach($coursesBought as $o)
        @php($co = $courses[$o->service] ?? null)
        @php($ok = $owned->contains($o->service))
        <div class="my-card">
          <div class="im">@if($co && $co->image)<img src="{{ $co->image }}" alt="" loading="lazy">@else 🎓 @endif</div>
          <div class="bd">
            <span class="pillx {{ $ok ? 'ok' : ($fcolor[$o->fulfil_status] ?? 'gray') }}" style="align-self:flex-start">{{ $ok ? 'Ready to watch' : L::FULFIL[$o->fulfil_status]['label'] }}</span>
            <h3>{{ $o->service }}</h3>
            <p>Enrolled {{ $o->created_at->format('d M Y') }}@if($o->payment_status === 'pending' && ! $ok) · waiting for payment confirmation @endif</p>
            <div class="ft">
              <span class="my-pr">{{ $money(Payments::orderValue($o)) }}</span>
              @if($co && $ok)<a class="my-cta" href="/courses/{{ $co->slug }}#content">Open course →</a>@elseif($co)<a class="my-cta soft" href="/courses/{{ $co->slug }}">View course</a>@endif
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @endif

  {{-- ---------- products ---------- --}}
  <div class="my-h"><div><h2>📦 My digital products</h2><p>Templates, guides and files you bought.</p></div><a href="/products">All products →</a></div>
  @if($productsBought->isEmpty())
    <div class="my-empty"><b>No digital products yet</b>Ready-made templates and guides you can use today.<br><a class="my-cta" href="/products">See the products</a></div>
  @else
    <div class="my-grid">
      @foreach($productsBought as $o)
        <div class="my-card"><div class="bd">
          <span class="pillx {{ $fcolor[$o->fulfil_status] ?? 'gray' }}" style="align-self:flex-start">{{ $o->fulfil_status === 'completed' ? 'Delivered' : L::FULFIL[$o->fulfil_status]['label'] }}</span>
          <h3>📦 {{ $o->service }}</h3>
          <p>@if($o->fulfil_status === 'completed')Your files were sent to you. If you cannot find them, message us on WhatsApp.@elseif($o->fulfil_status === 'cancelled')This order was cancelled.@else We are confirming your payment. Your download link will be sent to you soon.@endif</p>
          <div class="ft"><span class="my-pr">{{ $money(Payments::orderValue($o)) }}</span><a class="my-cta soft" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hi, about my order: '.$o->service) }}" target="_blank" rel="noopener">Ask on WhatsApp</a></div>
        </div></div>
      @endforeach
    </div>
  @endif

  {{-- ---------- services ---------- --}}
  <div class="my-h"><div><h2>🛠️ My service requests</h2><p>Follow the progress of the work you ordered.</p></div><a href="/services">All services →</a></div>
  @if($servicesBought->isEmpty())
    <div class="my-empty"><b>No service requests yet</b>Ads, tracking, websites and automation, done for you.<br><a class="my-cta" href="/services">See the services</a></div>
  @else
    <div class="my-grid">
      @foreach($servicesBought as $o)
        <div class="my-card"><div class="bd">
          <span class="pillx {{ $fcolor[$o->fulfil_status] ?? 'gray' }}" style="align-self:flex-start">{{ L::FULFIL[$o->fulfil_status]['label'] }}</span>
          <h3>{{ $o->service }}</h3>
          <div class="my-steps" title="Pending → In progress → Completed">@for($i = 1; $i <= 3; $i++)<i class="{{ $i <= ($steps[$o->fulfil_status] ?? 0) ? 'on' : '' }}"></i>@endfor</div>
          <p>Requested {{ $o->created_at->format('d M Y') }}@if($o->fulfil_status === 'cancelled') · cancelled @elseif($o->fulfil_status === 'completed') · finished @endif</p>
          <div class="ft"><span class="my-pr">{{ $money(Payments::orderValue($o)) }}</span><a class="my-cta soft" href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hi, about my request: '.$o->service) }}" target="_blank" rel="noopener">Message me</a></div>
        </div></div>
      @endforeach
    </div>
  @endif

  {{-- ---------- order history ---------- --}}
  <div class="my-h" id="orders"><div><h2>🧾 Order history</h2><p>Every order you placed, with the date and status.</p></div></div>
  @if($orders->isEmpty())
    <div class="my-empty"><b>No orders yet</b>When you buy a course, a product or a service, it shows up here.</div>
  @else
    <div class="my-tbl"><table>
      <tr><th>Date</th><th>Item</th><th class="hide-s">Type</th><th>Amount</th><th>Status</th></tr>
      @foreach($orders as $o)
        <tr>
          <td style="white-space:nowrap">{{ $o->created_at->format('d M Y') }}<small>{{ $o->created_at->format('h:i A') }}</small></td>
          <td class="t">{{ $o->service }}<small>#{{ $o->id }} · {{ ucfirst((string) $o->payment_method) ?: '—' }}</small></td>
          <td class="hide-s">{{ ($icon[$o->order_kind] ?? '🛠️').' '.($kindName[$o->order_kind] ?? 'Service') }}</td>
          <td style="white-space:nowrap">{{ $money(Payments::orderValue($o)) }}</td>
          <td><span class="pillx {{ $fcolor[$o->fulfil_status] ?? 'gray' }}">{{ L::FULFIL[$o->fulfil_status]['label'] }}</span>@if($o->payment_status === 'paid')<small>Paid</small>@endif</td>
        </tr>
      @endforeach
    </table></div>
  @endif

  {{-- ---------- what you can get ---------- --}}
  <div class="my-h"><div><h2>✨ What you can get from {{ explode(' ', setting('site_name', 'us'))[0] }}</h2><p>Everything I offer. Pick what you need next.</p></div></div>
  <div class="my-grid">
    @foreach($offers as $i => $of)
      <a class="my-offer" href="{{ $of['url'] }}"><span class="ic">{{ ['🎓', '📦', '🚀', '▶️', '⭐', '💡', '🛠️', '📈'][$i % 8] }}</span><h3>{{ $of['title'] }}</h3><p>{{ $of['text'] }}</p><span class="more">Explore →</span></a>
    @endforeach
  </div>

  @if($latest->isNotEmpty())
  <div class="my-h"><div><h2>🔥 New courses for you</h2><p>Fresh from the academy.</p></div><a href="/courses">See all →</a></div>
  <div class="my-grid">
    @foreach($latest as $co)
      <div class="my-card">
        <div class="im">@if($co->image)<img src="{{ $co->image }}" alt="" loading="lazy">@else 🎓 @endif</div>
        <div class="bd"><h3>{{ $co->title }}</h3>@if($co->excerpt)<p>{{ \Illuminate\Support\Str::limit(strip_tags($co->excerpt), 90) }}</p>@endif
          <div class="ft"><span class="my-pr">@if($co->sale_price && $co->price)<s>{{ $co->price }}</s>{{ $co->sale_price }}@else{{ $co->sale_price ?: $co->price ?: 'Free' }}@endif</span>
          <a class="my-cta" href="/courses/{{ $co->slug }}">{{ $owned->contains($co->title) ? 'Open' : 'View' }} →</a></div></div>
      </div>
    @endforeach
  </div>
  @endif

  <div class="my-promo">
    <div><h3>Need something made just for you?</h3><p>Tell me about your business. I will reply on WhatsApp the same day.</p></div>
    <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener">Chat on WhatsApp</a>
  </div>
</div></div>
@endsection
