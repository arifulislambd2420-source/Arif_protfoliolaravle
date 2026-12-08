@php
  $pm = \App\Services\Payments::methods();
  $prices = collect(preg_split('/\r\n|\r|\n/', (string) (setting('pay_prices') ?: \App\Services\Payments::DEFAULT_PRICES)))
      ->mapWithKeys(function ($l) { [$n, $a] = array_pad(array_map('trim', explode('|', $l, 2)), 2, ''); return $n !== '' ? [mb_strtolower($n) => (float) str_replace(',', '', $a)] : []; })->all();
  $chosen = old('payment_method', array_key_first($pm));
@endphp
<div class="cms-field paybox">
  <span>How would you like to pay? *</span>
  <div class="payamt" id="payamt" hidden></div>
  <div class="paym">
    @forelse($pm as $k => $m)
      <label class="payopt"><input type="radio" name="payment_method" value="{{ $k }}" data-kind="{{ $m['kind'] }}" data-hint="{{ $m['hint'] }}" @checked($chosen === $k) required> <b>{{ $m['label'] }}</b></label>
    @empty
      <p class="muted">Payment options are not set up yet. Please message on WhatsApp.</p>
    @endforelse
  </div>
  <p class="payhint" id="payhint"></p>
  <div id="paymob" hidden>
    <label class="cms-field"><span>Number you paid from *</span><input type="tel" name="sender_number" value="{{ old('sender_number') }}" placeholder="01XXXXXXXXX" maxlength="20"></label>
    <label class="cms-field"><span>Transaction ID *</span><input type="text" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="e.g. 9A7B6C5D4E" maxlength="60"></label>
  </div>
  @error('payment_method')<small class="cms-err">{{ $message }}</small>@enderror
  @error('sender_number')<small class="cms-err">{{ $message }}</small>@enderror
  @error('transaction_id')<small class="cms-err">{{ $message }}</small>@enderror
</div>
<script>
(function(){var f=document.currentScript.closest('form');if(!f)return;var P=@json($prices);
 var hint=f.querySelector('#payhint'),mob=f.querySelector('#paymob'),amt=f.querySelector('#payamt'),pk=f.querySelector('[name=package]'),pr=f.querySelector('[name=price]');
 function money(n){return '৳'+Math.round(n).toLocaleString('en-US');}
 function upd(){var r=f.querySelector('[name=payment_method]:checked');if(r){hint.textContent=r.dataset.hint||'';var m=r.dataset.kind==='mobile'||r.dataset.kind==='bank';mob.hidden=!m;
   mob.querySelectorAll('input').forEach(function(i){i.required=m&&(i.name==='transaction_id'||r.dataset.kind==='mobile');});}
  var a=pk?P[(pk.value||'').trim().toLowerCase()]:null;if(a){amt.hidden=false;amt.textContent='Amount to pay: '+money(a);if(pr)pr.value=money(a);}else{amt.hidden=true;}}
 f.addEventListener('change',upd);if(pk)pk.addEventListener('input',upd);upd();})();
</script>
<style>.paym{display:grid;gap:8px;margin:8px 0}.payopt{display:flex;gap:8px;align-items:center;padding:12px 14px;border:1px solid #e2e8f0;border-radius:12px;cursor:pointer;background:#fff}.payopt:has(input:checked){border-color:var(--p,#2563eb);background:#eff6ff}.payhint{font-size:14px;color:#475569;margin:0 0 8px}.payamt{background:#ecfdf5;color:#047857;border-radius:10px;padding:10px 14px;font-weight:700}</style>