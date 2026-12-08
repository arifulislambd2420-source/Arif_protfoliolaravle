@extends('layouts.site')
@section('title', 'Your order')
@section('content')
@php($paid = $lead->payment_status === 'paid')
<section class="wrap sec" style="max-width:720px;padding-bottom:80px">
  <span class="eyebrow">Order #{{ $lead->id }}</span>
  <h1 class="h2">{{ $paid ? 'Payment received. Thank you!' : 'Your order is received' }}</h1>
  @if(session('pay_err'))<div class="flash-ok" style="background:#fef2f2;color:#b91c1c;border-color:#fecaca">{{ session('pay_err') }}</div>@endif
  <div class="card" style="padding:26px;margin-top:20px;display:grid;gap:10px">
    <div><b>Service / package:</b> {{ $lead->service ?: ($lead->data['package'] ?? '—') }}</div>
    @if($amount)<div><b>Amount:</b> {{ \App\Services\Payments::money($amount) }}</div>@endif
    <div><b>Payment method:</b> {{ $method['label'] ?? ucfirst((string) $lead->payment_method) }}</div>
    <div><b>Payment status:</b>
      @if($paid)<span class="pill ok" style="background:#dcfce7;color:#15803d;padding:3px 10px;border-radius:99px">Paid</span>
      @elseif($lead->payment_status === 'failed' || $lead->payment_status === 'cancelled')<span style="background:#fee2e2;color:#b91c1c;padding:3px 10px;border-radius:99px">{{ ucfirst($lead->payment_status) }}</span>
      @else<span style="background:#fef3c7;color:#b45309;padding:3px 10px;border-radius:99px">Pending confirmation</span>@endif
    </div>
    @if(! $paid && in_array($lead->payment_method, ['bkash','nagad','rocket','bank'], true))
      <p style="margin:6px 0 0">{{ $method['hint'] ?? '' }}</p>
      <p class="muted" style="margin:0">We will confirm your payment (transaction ID: <b>{{ $lead->payment_ref ?: '—' }}</b>) and message you shortly. This page updates when it is confirmed.</p>
    @elseif(! $paid && in_array($lead->payment_method, ['sslcommerz','aamarpay'], true) && $lead->payment_status !== 'cancelled')
      <a class="btn btn-p" href="/pay/{{ $lead->pay_token }}" style="justify-self:start">Pay online now</a>
    @elseif(! $paid && $lead->payment_method === 'whatsapp')
      <p style="margin:6px 0 0">We will message you on WhatsApp to agree the details and send the payment instructions.</p>
    @endif
    <a class="btn btn-g" target="_blank" rel="noopener" href="https://wa.me/{{ \App\Services\LeadParser::waNumber(setting('whatsapp')) ?: '8801874783819' }}?text={{ rawurlencode('Hi, about my order #'.$lead->id) }}" style="justify-self:start">Message us on WhatsApp</a>
  </div>
  <p class="muted" style="margin-top:14px">Keep this page's link to check your order later.</p>
</section>
@if($paid && \App\Services\Payments::purchaseOnPaid() && \App\Services\EventMap::name('purchase') && ! session()->has('purchase_tracked_'.$lead->id))
@php(session(['purchase_tracked_'.$lead->id => 1]))
<script>window.addEventListener('load',function(){if(window.track)track(@json(\App\Services\EventMap::name('purchase') ?: 'Purchase'),{value:{{ (float) $lead->payment_amount }},currency:'BDT',content_name:@json((string) $lead->service)},@json(\App\Services\Payments::purchaseEventId($lead)));});</script>
@endif
@endsection