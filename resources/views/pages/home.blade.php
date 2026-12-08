@extends('layouts.site')
@section('content')
<main>
@foreach(\App\Services\Home::sections() as $s)
@if($s['type'])
@include('partials.home-block', ['type' => $s['type']])
@else
@include('pages.home.'.$s['id'])
@endif
@endforeach
@include('pages.home.float')
</main>
@endsection