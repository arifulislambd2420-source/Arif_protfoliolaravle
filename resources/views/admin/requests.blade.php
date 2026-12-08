@extends('admin.layout')
@section('title', 'Service requests')
@php
    use App\Models\FormSubmission as L;
    $keep = request()->except('s', 'page');
    $tabUrl = fn ($s) => '/admin/requests?'.http_build_query(array_merge($keep, ['s' => $s]));
    $kindUrl = fn ($k) => '/admin/requests?'.http_build_query(array_filter(array_merge(request()->except('page', 'kind'), ['kind' => $k])));
    $all = collect($counts)->sum();
@endphp
@push('head')
<style>
.ltabs{display:flex;gap:4px;flex-wrap:wrap;margin-bottom:14px}
.ltabs a{padding:6px 12px;border-radius:99px;text-decoration:none;color:var(--muted);font-weight:600;font-size:13px;border:1px solid transparent}
.ltabs a:hover{background:var(--soft)}
.ltabs a.on{background:var(--p-soft);color:var(--p);border-color:color-mix(in srgb,var(--p) 25%,transparent)}
.ltabs a small{opacity:.75;margin-left:4px}
.rq select.in{padding:5px 8px;font-size:13px}
.rq .acts{display:flex;gap:6px;flex-wrap:wrap;align-items:center}
.kind{font-size:11px;font-weight:700;padding:2px 8px;border-radius:99px;background:var(--soft);color:var(--muted);white-space:nowrap}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div><h1>Service requests</h1><p class="sub">Orders for services, course enrollments and digital products. Mark a request <b>Completed</b> to send the Purchase event (once).</p></div>
  <div class="row"><a class="btn g" href="/admin/leads">{!! admin_icon('mail', 15) !!} All leads</a></div>
</div>

<div class="ltabs">
  <a href="{{ $tabUrl('open') }}" class="{{ $tab === 'open' ? 'on' : '' }}">Open<small>{{ $open }}</small></a>
  @foreach(L::FULFIL as $k => $m)<a href="{{ $tabUrl($k) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $m['label'] }}<small>{{ $counts[$k] ?? 0 }}</small></a>@endforeach
  <a href="{{ $tabUrl('all') }}" class="{{ $tab === 'all' ? 'on' : '' }}">All<small>{{ $all }}</small></a>
</div>

<form method="get" class="row" style="margin-bottom:14px">
  <input type="hidden" name="s" value="{{ $tab }}">
  <input class="in" name="q" value="{{ $q }}" placeholder="Search name, phone, package…" style="min-width:230px">
  <select name="kind" class="in" onchange="this.form.submit()"><option value="">All types</option>@foreach(L::KINDS as $k => $lab)<option value="{{ $k }}" @selected($kind === $k)>{{ $lab }}</option>@endforeach</select>
  <button class="btn">Filter</button>
  @if($q || $kind)<a class="btn g" href="/admin/requests?s={{ $tab }}">Clear</a>@endif
</form>

<div class="box rq"><div class="tscroll"><table>
  <tr><th>Customer</th><th>Request</th><th>Amount</th><th>Payment</th><th>Progress</th><th>Received</th><th></th></tr>
  @forelse($items as $l)
    @php($code = $l->order_kind === 'course' ? ($codes[$l->service] ?? null) : null)
    <tr>
      <td>
        <a class="lname" href="/admin/leads/{{ $l->id }}" style="font-weight:700;text-decoration:none;color:var(--ink)">{{ $l->displayName() }}</a>
        <div class="muted">{{ collect([$l->phone, $l->email])->filter()->implode(' · ') ?: '—' }}</div>
      </td>
      <td>{{ \Illuminate\Support\Str::limit((string) $l->service, 46) }}<div><span class="kind">{{ L::KINDS[$l->order_kind] ?? 'Service' }}</span></div></td>
      <td style="white-space:nowrap">{{ ($v = \App\Services\Payments::orderValue($l)) ? \App\Services\Payments::money($v) : '—' }}</td>
      <td>
        @if($l->payment_status)<span class="pill {{ $l->payment_status === 'paid' ? 'ok' : ($l->payment_status === 'pending' ? 'warn' : 'err') }}">{{ $l->payment_status === 'paid' ? 'Paid' : ucfirst($l->payment_status) }}</span>
        <div class="muted">{{ ucfirst((string) $l->payment_method) }}@if($l->payment_ref) · {{ $l->payment_ref }}@endif</div>@else <span class="muted">—</span>@endif
      </td>
      <td>
        <form method="post" action="/admin/requests/{{ $l->id }}/status" class="acts">@csrf
          <select name="to" class="in" onchange="if(this.value==='completed'&&!confirm('Mark as Completed? This sends the Purchase event (once).')){this.value='{{ $l->fulfil_status }}';return;}if(this.value==='cancelled'&&!confirm('Cancel this request?')){this.value='{{ $l->fulfil_status }}';return;}this.form.submit()">
            @foreach(L::FULFIL as $k => $m)<option value="{{ $k }}" @selected($l->fulfil_status === $k)>{{ $m['label'] }}</option>@endforeach
          </select>
          @if($l->purchase_sent_at)<span class="pill ok" title="Purchase event sent {{ $l->purchase_sent_at->format('d M, H:i') }}">Purchase sent</span>@endif
        </form>
      </td>
      <td class="muted" style="white-space:nowrap" title="{{ $l->created_at }}">{{ $l->created_at->diffForHumans() }}</td>
      <td style="white-space:nowrap">
        <div class="acts">
          @if($l->payment_status === 'pending')
            <form method="post" action="/admin/leads/{{ $l->id }}/payment">@csrf<button class="btn s" name="to" value="paid" onclick="return confirm('Confirm that you received this payment?')">Confirm payment</button></form>
          @endif
          @if($l->waUrl())<a class="btn g s" target="_blank" rel="noopener" href="{{ $l->waUrl() }}">WhatsApp</a>@endif
          @if($code && $l->waUrl())<a class="btn g s" target="_blank" rel="noopener" title="Opens WhatsApp with the course access code in the message" href="{{ $l->waUrl('Hi '.($l->name ?: '').'! Your enrollment in "'.$l->service.'" is confirmed. Your access code: '.$code.' — open the course page and type it in the Unlock box.') }}">Send access code</a>@endif
          <a class="btn g s" href="/admin/leads/{{ $l->id }}">Open</a>
        </div>
      </td>
    </tr>
  @empty
    <tr><td colspan="7" class="empty">No requests here yet. Orders from “Buy now”, “Enroll now” and product buttons arrive here.</td></tr>
  @endforelse
</table></div></div>
{{ $items->links() }}
@endsection
