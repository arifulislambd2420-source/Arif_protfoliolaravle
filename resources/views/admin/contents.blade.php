@extends('admin.layout')
@section('title','Edited texts')
@section('content')
<h1>Edited texts</h1>
<p class="muted">Everything you changed with inline edit. Reset = go back to the original design text.</p>
<table><tr><th>Key</th><th>Value</th><th></th></tr>
@forelse($items as $c)<tr><td class="muted">{{ $c->key }}</td><td>{{ \Illuminate\Support\Str::limit(strip_tags($c->value), 140) }}</td>
<td><form method="post" action="/admin/contents/{{ $c->id }}">@csrf @method('DELETE')<button class="btn g s">Reset</button></form></td></tr>
@empty<tr><td colspan="3" class="muted">Nothing edited yet.</td></tr>@endforelse</table>
{{ $items->links() }}
@endsection
