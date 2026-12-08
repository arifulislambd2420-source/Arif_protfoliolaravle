<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\FormSubmission as Lead;
use App\Services\Payments;
use Illuminate\Http\Request;

/** Service requests, course enrollments and digital-product orders, with Pending / In progress / Completed / Cancelled. */
class RequestsController extends Controller
{
    public function index(Request $request)
    {
        $base = Lead::query()->whereNotNull('fulfil_status')->where('status', '!=', 'spam');
        if ($k = $request->query('kind')) {
            $base->where('order_kind', $k);
        }
        if ($term = trim((string) $request->query('q', ''))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
            $base->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('service', 'like', $like)->orWhere('data', 'like', $like));
        }
        $counts = (clone $base)->selectRaw('fulfil_status s, count(*) c')->groupBy('fulfil_status')->pluck('c', 's');
        $tab = $request->query('s', 'open');
        $q = clone $base;
        if ($tab === 'open') {
            $q->whereIn('fulfil_status', ['pending', 'in_progress']);
        } elseif ($tab !== 'all' && isset(Lead::FULFIL[$tab])) {
            $q->where('fulfil_status', $tab);
        }
        $items = $q->with('form:id,name')->latest('id')->paginate(30)->withQueryString();

        // course access codes, so you can send one right after confirming an enrollment
        $codes = Course::whereNotNull('access_code')->where('access_code', '!=', '')->pluck('access_code', 'title');

        return view('admin.requests', ['items' => $items, 'counts' => $counts, 'tab' => $tab, 'kind' => $k, 'q' => $term, 'codes' => $codes,
            'open' => ($counts['pending'] ?? 0) + ($counts['in_progress'] ?? 0)]);
    }

    public function status(Request $request, Lead $lead)
    {
        abort_unless($lead->fulfil_status, 404);
        $to = (string) $request->validate(['to' => 'required|in:pending,in_progress,completed,cancelled'])['to'];
        Payments::setFulfil($lead, $to, $request->user()->id);
        $msg = 'Request marked '.strtolower(Lead::FULFIL[$to]['label']).'.'.($to === 'completed' && $lead->fresh()->purchase_sent_at ? ' Purchase event sent.' : '');

        return $request->expectsJson() ? response()->json(['ok' => true, 'status' => $to]) : back()->with('ok', $msg);
    }
}
