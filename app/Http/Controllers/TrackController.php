<?php

namespace App\Http\Controllers;

use App\Services\Tracking;
use Illuminate\Http\Request;

// Browser helper window.track() posts here so every custom event also goes server-side.
class TrackController extends Controller
{
    public function store(Request $request)
    {
        $d = $request->validate([
            'event' => 'required|string|max:60', 'id' => 'required|string|max:64', 'url' => 'nullable|url|max:2000', 'params' => 'nullable|array',
        ]);
        if ($d['event'] !== 'PageView') {
            Tracking::send($d['event'], $d['id'], $request, [], $d['params'] ?? [], $d['url'] ?? null);
        }

        return response()->noContent();
    }
}
