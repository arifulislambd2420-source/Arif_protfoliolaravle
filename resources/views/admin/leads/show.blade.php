@extends('admin.layout')
@section('title', $lead->displayName())
@php use App\Models\FormSubmission as L; @endphp
@push('head')
<style>
.quick{display:inline-flex;gap:6px}
.qb{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border-radius:10px;border:1px solid var(--line);background:var(--card);color:var(--ink);text-decoration:none;font-weight:600;font-size:13px}
.qb:hover{background:var(--soft)}.qb.wa{color:#16a34a;border-color:color-mix(in srgb,#16a34a 35%,var(--line))}
.kv{display:grid;grid-template-columns:130px 1fr;gap:6px 14px;margin:0}
.kv dt{color:var(--muted);font-size:13px}.kv dd{margin:0;word-break:break-word}
.tl{border-left:2px solid var(--line);margin-left:6px;padding-left:16px}
.tl .it{position:relative;padding:0 0 14px}
.tl .it:before{content:"";position:absolute;left:-23px;top:5px;width:10px;height:10px;border-radius:50%;background:var(--line);border:2px solid var(--card)}
.tl .it.note:before{background:var(--p)}.tl .it.status:before{background:var(--warn)}
.stagebar{display:flex;gap:6px;flex-wrap:wrap}
.stagebar button{border:1px solid var(--line);background:var(--card);padding:6px 12px;border-radius:99px;font-weight:600;font-size:13px;cursor:pointer;color:var(--muted)}
.stagebar button.on{background:var(--p);color:#fff;border-color:var(--p)}
</style>
@endpush
@section('content')
<div class="pagehead">
  <div>
    <a class="muted" href="/admin/leads">← All leads</a>
    <h1 style="margin-top:4px">{{ $lead->displayName() }} <span class="pill {{ $lead->statusColor() }}" style="vertical-align:middle">{{ $lead->statusLabel() }}</span></h1>
    <p class="sub">{{ $lead->form?->name }} · received {{ $lead->created_at->format('d M Y, H:i') }} ({{ $lead->created_at->diffForHumans() }})@if($lead->duplicates) · sent again {{ $lead->duplicates }}×@endif</p>
  </div>
  @include('admin.leads._quick', ['l' => $lead])
</div>

@if($lead->status === 'spam')
  <div class="box" style="background:var(--err-soft);border-color:transparent">
    <b>This is in the spam folder.</b> <span class="muted">{{ $lead->spam_reason }}</span>
    <form method="post" action="/admin/leads/{{ $lead->id }}" style="display:inline;margin-left:10px">@csrf @method('PUT')<input type="hidden" name="status" value="new"><button class="btn s">Not spam — restore</button></form>
  </div>
@endif

<div class="grid g2" style="align-items:start">
  <div>
    <div class="box">
      <h2>Pipeline</h2>
      <form method="post" action="/admin/leads/{{ $lead->id }}" class="stagebar">@csrf @method('PUT')
        @foreach(L::STAGES as $k => $m)<button name="status" value="{{ $k }}" class="{{ $lead->status === $k ? 'on' : '' }}">{{ $m['label'] }}</button>@endforeach
      </form>
    </div>

    <div class="box">
      @if($lead->payment_status)
      <h2>Payment</h2>
      <dl class="kv">
        <dt>Status</dt><dd><span class="pill {{ $lead->payment_status === 'paid' ? 'ok' : ($lead->payment_status === 'pending' ? 'warn' : 'err') }}">{{ ucfirst($lead->payment_status) }}</span>@if($lead->paid_at) <span class="muted">{{ $lead->paid_at->format('d M Y, H:i') }}</span>@endif</dd>
        <dt>Method</dt><dd>{{ ucfirst((string) $lead->payment_method) }}</dd>
        @if($lead->payment_amount)<dt>Amount</dt><dd>{{ \App\Services\Payments::money($lead->payment_amount) }}</dd>@endif
        @if($lead->payment_sender)<dt>Paid from</dt><dd>{{ $lead->payment_sender }}</dd>@endif
        @if($lead->payment_ref)<dt>Transaction ID</dt><dd>{{ $lead->payment_ref }}</dd>@endif
        @if($lead->pay_token)<dt>Customer page</dt><dd><a href="/pay/{{ $lead->pay_token }}/status" target="_blank">Open order page</a></dd>@endif
      </dl>
      <form method="post" action="/admin/leads/{{ $lead->id }}/payment" class="row" style="gap:8px;margin:8px 0 18px">@csrf
        @if($lead->payment_status !== 'paid')<button class="btn s" name="to" value="paid" onclick="return confirm('Confirm that you received this payment?')">✓ Confirm payment received</button>@endif
        @if($lead->payment_status === 'paid')<button class="btn g s" name="to" value="pending" onclick="return confirm('Mark this order as not paid again?')">Mark as unpaid</button>@endif
        @if($lead->payment_status === 'pending')<button class="btn g s" name="to" value="failed">Payment not received</button>@endif
      </form>
      @endif
      @if($lead->fulfil_status)
      <h2>Request progress <span class="muted" style="font-weight:400">&middot; {{ L::KINDS[$lead->order_kind] ?? 'Service' }}</span></h2>
      <form method="post" action="/admin/requests/{{ $lead->id }}/status" class="stagebar" style="margin:6px 0 4px">@csrf
        @foreach(L::FULFIL as $k => $m)<button name="to" value="{{ $k }}" class="{{ $lead->fulfil_status === $k ? 'on' : '' }}" @if($k === 'completed' && $lead->fulfil_status !== 'completed') onclick="return confirm('Mark as Completed? This sends the Purchase event (once).')" @endif>{{ $m['label'] }}</button>@endforeach
      </form>
      <p class="muted" style="margin:0 0 18px">@if($lead->purchase_sent_at)Purchase event sent {{ $lead->purchase_sent_at->format('d M Y, H:i') }}.@else The Purchase event is sent when you mark this Completed.@endif <a href="/admin/requests">All requests &rarr;</a></p>
      @endif
      <h2>What they sent</h2>
      <dl class="kv">
        @foreach($lead->data as $k => $v)
          <dt>{{ ucfirst(str_replace('_', ' ', $k)) }}</dt><dd>{!! nl2br(e(is_array($v) ? implode(', ', $v) : $v)) !!}</dd>
        @endforeach
      </dl>
    </div>

    <div class="box">
      <h2>Notes & history</h2>
      <form method="post" action="/admin/leads/{{ $lead->id }}/note" style="margin-bottom:18px">@csrf
        <textarea class="in" name="body" rows="3" placeholder="Write a note — what was said, what to do next…" required style="width:100%;box-sizing:border-box"></textarea>
        <button class="btn s" style="margin-top:8px">Add note</button>
      </form>
      <div class="tl">
        @forelse($lead->notes as $n)
          <div class="it {{ $n->type }}">
            <div style="{{ $n->type === 'note' ? '' : 'color:var(--muted)' }}">{!! nl2br(e($n->body)) !!}</div>
            <div class="muted">{{ $n->user?->name ?? ($n->type === 'system' && ! $n->user_id ? 'System' : '—') }} · {{ $n->created_at->diffForHumans() }}</div>
          </div>
        @empty
          <div class="muted">No notes yet.</div>
        @endforelse
        <div class="it"><div class="muted">Lead received · {{ $lead->created_at->format('d M Y, H:i') }}</div></div>
      </div>
    </div>
  </div>

  <div>
    <div class="box">
      <h2>Contact</h2>
      <dl class="kv">
        <dt>Name</dt><dd>{{ $lead->name ?: '—' }}</dd>
        <dt>Email</dt><dd>@if($lead->email)<a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>@else — @endif</dd>
        <dt>Phone</dt><dd>@if($lead->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $lead->phone) }}">{{ $lead->phone }}</a>@else — @endif</dd>
        @if($lead->service)<dt>Interested in</dt><dd>{{ $lead->service }}</dd>@endif
      </dl>
    </div>

    <div class="box">
      <h2>Follow up</h2>
      <form method="post" action="/admin/leads/{{ $lead->id }}">@csrf @method('PUT')
        <label class="f">Assigned to
          <select name="assigned_to"><option value="">Nobody</option>@foreach($admins as $a)<option value="{{ $a->id }}" @selected($lead->assigned_to == $a->id)>{{ $a->name }}</option>@endforeach</select>
        </label>
        <label class="f">Remind me on
          <input type="datetime-local" name="follow_up_at" value="{{ $lead->follow_up_at?->format('Y-m-d\TH:i') }}">
        </label>
        <div class="row"><button class="btn s">Save</button>@if($lead->follow_up_at)<button class="btn g s" name="clear_follow_up" value="1">Clear reminder</button>@endif</div>
      </form>
    </div>

    <div class="box">
      <h2>Where from</h2>
      <dl class="kv">
        <dt>Source</dt><dd>{{ $lead->source ?: 'unknown' }}@if($lead->medium) <span class="muted">/ {{ $lead->medium }}</span>@endif</dd>
        @if($lead->campaign)<dt>Campaign</dt><dd>{{ $lead->campaign }}</dd>@endif
        @if($lead->referrer)<dt>Came from</dt><dd style="font-size:13px">{{ \Illuminate\Support\Str::limit($lead->referrer, 70) }}</dd>@endif
        <dt>Form page</dt><dd style="font-size:13px">{{ $lead->page_url ? (parse_url($lead->page_url, PHP_URL_PATH) ?: '/') : '—' }}</dd>
        <dt>IP address</dt><dd>{{ $lead->ip ?: '—' }}</dd>
      </dl>
    </div>

    @if($related->isNotEmpty())
    <div class="box">
      <h2>Same person, other messages</h2>
      @foreach($related as $r)<div style="padding:5px 0"><a href="/admin/leads/{{ $r->id }}">{{ $r->form?->name }}</a> <span class="muted">· {{ $r->created_at->diffForHumans() }} · {{ $r->statusLabel() }}</span></div>@endforeach
    </div>
    @endif

    <div class="box">
      <h2>Danger zone</h2>
      <div class="row">
        @if($lead->status !== 'spam')
          <form method="post" action="/admin/leads/{{ $lead->id }}">@csrf @method('PUT')<input type="hidden" name="status" value="spam"><button class="btn g s">Mark as spam</button></form>
        @endif
        @if($lead->email && ! $blocked['email'])<form method="post" action="/admin/leads/{{ $lead->id }}/block" data-confirm="Block {{ $lead->email }} and move this to spam?">@csrf<input type="hidden" name="type" value="email"><button class="btn g s">Block email</button></form>@endif
        @if($lead->ip && ! $blocked['ip'])<form method="post" action="/admin/leads/{{ $lead->id }}/block" data-confirm="Block IP {{ $lead->ip }} and move this to spam?">@csrf<input type="hidden" name="type" value="ip"><button class="btn g s">Block IP</button></form>@endif
        @if(auth()->user()->isSuper())<form method="post" action="/admin/leads/{{ $lead->id }}" data-confirm="Delete this lead permanently?">@csrf @method('DELETE')<button class="btn r s">Delete</button></form>@endif
      </div>
    </div>
  </div>
</div>
@endsection
