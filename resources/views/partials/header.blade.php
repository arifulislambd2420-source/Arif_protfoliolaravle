<header class="glass-blue" data-dc-tpl="6" style="position: sticky; top: 0px; z-index: 50; border-bottom: 1px solid rgba(147, 180, 248, 0.45); box-shadow: rgba(37, 99, 235, 0.5) 0px 8px 24px -18px;"><div class="wrap" style="padding-top: 12px; padding-bottom: 12px; display: flex; align-items: center; justify-content: space-between; gap: 14px;"><a data-edit-link="layout.header.l1" href="{{ cms_link('layout.header.l1') }}" style="display: flex; align-items: center; gap: 10px;"><span data-edit="layout.header.t1" style="width: 40px; height: 40px; border-radius: 12px; background: linear-gradient(135deg, rgb(37, 99, 235), rgb(30, 58, 138)); color: rgb(255, 255, 255); display: grid; place-items: center; font-weight: 800; font-size: 19px;">{!! cms('layout.header.t1') !!}</span><span style="display: flex; flex-direction: column; line-height: 1.1;"><span data-edit="layout.header.t2" style="font-weight: 800; font-size: 17px;">{!! cms('layout.header.t2') !!}</span><span data-edit="layout.header.t3" style="font-size: 12px; font-weight: 600; color: var(--muted);">{!! cms('layout.header.t3') !!}</span></span></a>@php
    $__cust = auth('customer')->user();
    $__acct = \App\Services\Accounts::on();
    $__lk = 'padding: 9px 12px; border-radius: 10px; color: rgb(51, 65, 85); transition: background 0.2s, color 0.2s;';
@endphp
<nav id="navlinks" style="font-weight: 600; font-size: 15px;">@foreach(\App\Services\Nav::visible() as $__n)@if($__n['text'])<a class="home-scp0" data-edit="{{ $__n['text'] }}" data-edit-link="{{ $__n['link'] }}" href="{{ cms_link($__n['link']) }}" style="{{ $__lk }}">{!! cms($__n['text']) !!}</a>@else<a class="home-scp0" href="{{ $__n['link'] }}" style="{{ $__lk }}">{!! cms('layout.nav.'.$__n['id'], $__n['label']) !!}</a>@endif @endforeach
@if($__acct)
@if($__cust)<a class="nav-m" href="/account" style="{{ $__lk }}">My Account</a><form class="nav-m" method="post" action="/account/logout">@csrf<button type="submit" style="{{ $__lk }}background:none;border:0;font:inherit;font-weight:600;cursor:pointer;padding:9px 12px;color:rgb(190,18,60)">Log out</button></form>
@else<a class="nav-m" href="/account/login" style="{{ $__lk }}">Login</a><a class="nav-m" href="/account/register" style="{{ $__lk }}">Create account</a>@endif
@endif
</nav><div style="display: flex; align-items: center; gap: 10px;">
@if($__acct)
@if($__cust)
<div class="acct-wrap"><button type="button" class="acct-btn me" id="acctBtn" aria-haspopup="true" aria-expanded="false" aria-label="My account"><span class="av">{{ $__cust->initials() }}</span><span class="nm">{{ $__cust->firstName() }}</span></button>
<div class="acct-menu" id="acctMenu" role="menu"><div class="who"><b>{{ $__cust->name }}</b><small>{{ $__cust->email }}</small></div><a href="/account" role="menuitem">My Account</a><a href="/account#orders" role="menuitem">My orders</a><a href="/account/profile" role="menuitem">Profile &amp; password</a><form method="post" action="/account/logout">@csrf<button type="submit" role="menuitem">Log out</button></form></div></div>
@else
<a class="acct-btn" href="/account/login" aria-label="Login or register"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.2 3.6-7 8-7s8 2.8 8 7"/></svg><span class="nm">Login</span></a>
@endif
@endif
<a class="btn btn-p" data-edit="layout.header.t12" data-edit-link="layout.header.l10" href="{{ cms_link('layout.header.l10') }}" id="navcta" style="padding: 11px 20px; font-size: 14px;">{!! cms('layout.header.t12') !!}</a><button aria-label="Menu" data-edit="layout.header.t13" id="burger" style="width: 44px; height: 44px; border-radius: 12px; border: 1px solid var(--line); background: rgb(255, 255, 255); align-items: center; justify-content: center; cursor: pointer; font-size: 19px; color: var(--ink);">{!! cms('layout.header.t13') !!}</button></div></div></header>
