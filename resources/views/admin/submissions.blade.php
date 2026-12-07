@extends('admin.layout')
@section('title','Submissions')
@section('content')
<div class="row" style="justify-content:space-between"><h1>{{ $form->name }} — submissions</h1><a class="btn" href="/admin/forms/{{ $form->id }}/export">⬇ CSV</a></div>
<table><tr>@foreach($form->fields ?? [] as $f)<th>{{ $f['label'] }}</th>@endforeach<th>Date</th></tr>
@forelse($items as $s)<tr>@foreach($form->fields ?? [] as $f)@php($v = $s->data[$f['name']] ?? '')<td>{{ is_array($v) ? implode(', ', $v) : $v }}</td>@endforeach<td class="muted">{{ $s->created_at }}</td></tr>
@empty<tr><td class="muted">No submissions yet.</td></tr>@endforelse</table>
{{ $items->links() }}
@endsection
