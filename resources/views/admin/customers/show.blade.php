@extends('admin.layout')
@section('title', $c->name)
@php
    use App\Models\FormSubmission as L;
    use App\Services\Payments;
@endphp
@section('content')
<div class="pagehead">
  <div><h1>{{ $c->name }}</h1><p class="sub">Customer since {{ $c->created_at->format('d M Y') }} · last login {{ $c->last_login_at?->diffForHumans() ?: 'never' }}</p></div>
  <div class="row"><a class="btn g" href="/admin/customers">← All customers</a></div>
</div>

<div class="grid g2">
  <div>
    <div class="box">
      <h2>Orders <span class="muted" style="font-weight:500">· {{ $orders->count() }} · paid or completed: {{ Payments::money($spent) }}</span></h2>
      <div class="tscroll"><table>
        <tr><th>Date</th><th>Item</th><th>Amount</th><th>Progress</th><th></th></tr>
        @forelse($orders as $o)
          <tr><td style="white-space:nowrap">{{ $o->created_at->format('d M Y') }}</td><td>{{ $o->service }}<div class="muted">{{ L::KINDS[$o->order_kind] ?? '' }}</div></td>
          <td>{{ ($v = Payments::orderValue($o)) ? Payments::money($v) : '—' }}</td>
          <td><span class="pill {{ L::FULFIL[$o->fulfil_status]['color'] ?? '' }}">{{ L::FULFIL[$o->fulfil_status]['label'] ?? $o->fulfil_status }}</span></td>
          <td><a class="btn g s" href="/admin/leads/{{ $o->id }}">Open</a></td></tr>
        @empty
          <tr><td colspan="5" class="muted" style="padding:20px;text-align:center">No orders yet.</td></tr>
        @endforelse
      </table></div>
      @unless($c->email_verified_at)<p class="muted" style="margin-bottom:0">Orders made earlier with this email are added automatically once the email is confirmed.</p>@endunless
    </div>
  </div>
  <div>
    <div class="box">
      <h2>Details</h2>
      <p style="margin:0 0 4px"><b>Email</b><br>{{ $c->email }} <span class="pill {{ $c->email_verified_at ? 'ok' : 'warn' }}">{{ $c->email_verified_at ? 'confirmed' : 'not confirmed' }}</span></p>
      <p style="margin:10px 0 4px"><b>Phone</b><br>{{ $c->phone ?: '—' }}</p>
      <p style="margin:10px 0 4px"><b>WhatsApp</b><br>{{ $c->whatsapp ?: '—' }} @if($c->whatsapp)<span class="pill {{ $c->whatsapp_verified_at ? 'ok' : '' }}">{{ $c->whatsapp_verified_at ? 'confirmed' : 'not confirmed' }}</span>@endif
        @if($c->whatsapp)<a class="btn g s" style="margin-left:6px" target="_blank" href="https://wa.me/{{ \App\Services\LeadParser::waNumber($c->whatsapp) }}">WhatsApp</a>@endif</p>
      <p style="margin:10px 0 0"><b>Status</b><br><span class="pill {{ $c->is_active ? 'ok' : 'err' }}">{{ $c->is_active ? 'Active' : 'Switched off' }}</span></p>
    </div>
    <div class="box">
      <h2>Actions</h2>
      <div class="row" style="flex-direction:column;align-items:stretch">
        <form method="post" action="/admin/customers/{{ $c->id }}/verify">@csrf<input type="hidden" name="what" value="email"><button class="btn g" style="width:100%">{{ $c->email_verified_at ? 'Mark email as not confirmed' : 'Mark email as confirmed' }}</button></form>
        @unless($c->email_verified_at)<form method="post" action="/admin/customers/{{ $c->id }}/resend">@csrf<button class="btn g" style="width:100%">Send the confirmation email again</button></form>@endunless
        @if($c->whatsapp)<form method="post" action="/admin/customers/{{ $c->id }}/verify">@csrf<input type="hidden" name="what" value="whatsapp"><button class="btn g" style="width:100%">{{ $c->whatsapp_verified_at ? 'Mark WhatsApp as not confirmed' : 'Mark WhatsApp as confirmed' }}</button></form>@endif
        <form method="post" action="/admin/customers/{{ $c->id }}/toggle" onsubmit="return confirm('{{ $c->is_active ? 'Switch this account off? They will not be able to log in.' : 'Switch this account back on?' }}')">@csrf<button class="btn g" style="width:100%">{{ $c->is_active ? 'Switch account off' : 'Switch account on' }}</button></form>
        @if(auth()->user()->isSuper())<form method="post" action="/admin/customers/{{ $c->id }}" onsubmit="return confirm('Delete this customer? Their orders stay in your inbox.')">@csrf @method('DELETE')<button class="btn g" style="width:100%;color:var(--err)">Delete customer</button></form>@endif
      </div>
    </div>
  </div>
</div>
@endsection
