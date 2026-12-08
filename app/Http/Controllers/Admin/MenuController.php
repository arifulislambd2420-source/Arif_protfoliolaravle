<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Catalog;
use App\Services\Home;
use App\Services\Nav;
use App\Support\Cms;
use Illuminate\Http\Request;

/** Order, hide or switch off the website's pages in the top menu, and the social launcher. Admin > Menu & pages. */
class MenuController extends Controller
{
    public function show()
    {
        $counts = [];
        foreach (Catalog::TYPES as $t => $meta) {
            $counts[$t] = ['live' => $meta['model']::live()->count(), 'picked' => $meta['model']::live()->where('show_home', true)->count()];
        }

        return view('admin.menu', ['ids' => Nav::ids(), 'cfg' => Nav::config(), 'items' => Nav::ITEMS, 'homeIds' => Home::ids(), 'homeCfg' => Home::config(), 'homeCounts' => $counts]);
    }

    public function save(Request $r)
    {
        $order = array_values((array) $r->input('order', []));
        $show = array_values((array) $r->input('show', []));
        $off = array_values((array) $r->input('off', []));
        $hide = array_values(array_diff(array_keys(Nav::ITEMS), $show));
        Nav::save($order, $hide, $off);

        // home page blocks and the designed sample lists
        $homeOrder = array_values((array) $r->input('home_order', []));
        $homeShow = array_values((array) $r->input('home_show', []));
        Home::save($homeOrder, array_values(array_diff(array_keys(Home::STATIC), $homeShow)), $homeShow, (array) $r->input('home_blocks', []));
        $origOff = array_values(array_intersect((array) $r->input('orig_off', []), Catalog::PAGES));
        Cms::saveSettings(['orig_off' => json_encode($origOff),
            'cta_texts' => implode("\n", array_slice(array_filter(array_map(fn ($l) => mb_substr(trim(strip_tags($l)), 0, 120), preg_split('/\r\n|\r|\n/', (string) $r->input('cta_texts', ''))), fn ($l) => $l !== ''), 0, 9)),
            'cta_interval' => (string) max(3, min(30, (int) $r->input('cta_interval', 5)))]);

        Cms::saveSettings([
            'social_launcher' => $r->boolean('social_launcher') ? '1' : '0',
            'social_launcher_side' => $r->input('social_launcher_side') === 'right' ? 'right' : 'left',
        ]);
        ActivityLog::record('menu.save', 'Menu, pages and home page sections changed');

        return back()->with('ok', 'Saved. The menu on your website is updated.');
    }
}
