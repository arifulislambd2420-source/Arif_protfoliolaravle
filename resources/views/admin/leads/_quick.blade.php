{{-- One-click contact buttons for a lead. Expects $l --}}
<span class="quick">
  @if($wa = $l->waUrl('Hi '.($l->name ?: '').', thanks for contacting '.setting('site_name', 'us').'.'))<a class="qb wa" href="{{ $wa }}" target="_blank" rel="noopener" title="WhatsApp {{ $l->phone }}">{!! admin_icon('chat', 15) !!}</a>@endif
  @if($l->phone)<a class="qb" href="tel:{{ preg_replace('/[^\d+]/', '', $l->phone) }}" title="Call {{ $l->phone }}">{!! admin_icon('phone', 15) !!}</a>@endif
  @if($l->email)<a class="qb" href="mailto:{{ $l->email }}" title="Email {{ $l->email }}">{!! admin_icon('mail', 15) !!}</a>@endif
</span>
