@extends('layouts.site')
@section('title', $form->name)
@section('content')
<section class="wrap sec" style="max-width:720px;padding-bottom:80px">
  <span class="eyebrow">Form</span>
  <h1 class="h2">{{ $form->name }}</h1>
  <div class="card" style="padding:28px;margin-top:24px">@include('forms.render')</div>
</section>
@endsection
