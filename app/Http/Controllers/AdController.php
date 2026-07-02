<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ad;
use Carbon\Carbon;

class AdController extends Controller
{
    /**
     * Public: list active banner ads for homepage carousel
     */
    public function banners()
{
    $now = Carbon::now()->toDateTimeString();

        $banners = Ad::where('type', 'banner')
        ->where('is_active', true)
        ->where(function ($q) use ($now) {
            $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
        })
        ->where(function ($q) use ($now) {
            $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
        })
        ->orderByDesc('priority')
        ->orderByDesc('bid')
        ->take(10) // <— only fetch 10
        ->get();

        // Fallback: if there is no currently live banner, show upcoming active banners
        // so the home page does not look broken/empty.
        if ($banners->isEmpty()) {
            $banners = Ad::where('type', 'banner')
                ->where('is_active', true)
                ->where(function ($q) use ($now) {
                    $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
                })
                ->orderByRaw('CASE WHEN starts_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('starts_at')
                ->orderByDesc('priority')
                ->orderByDesc('bid')
                ->take(10)
                ->get();
        }

    return response()->json($banners);
}


    /**
     * Public: promoted results for search/home
     * Optional ?search param
     */
    public function promoted(Request $request)
    {
        $search = $request->query('search');
        $now = Carbon::now()->toDateTimeString();

        $query = Ad::with('product')
            ->where('type', 'product')
            ->where('is_active', true)
            ->where(function ($q) use ($now) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', $now);
            })
            ->where(function ($q) use ($now) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $now);
            });

        if ($search) {
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            });
        }

        $ads = $query->orderByDesc('priority')->orderByDesc('bid')->get();

        return response()->json($ads);
    }

    /**
     * Public: track a click for ad $id.
     * Lightweight: increment click counter in meta JSON.
     */
    public function click($id, Request $request)
    {
        $ad = Ad::find($id);
        if (! $ad) {
            return response()->json(['message' => 'Not found'], 404);
        }

        $meta = $ad->meta ?? [];
        $meta['clicks'] = ($meta['clicks'] ?? 0) + 1;
        $meta['last_click_at'] = Carbon::now()->toDateTimeString();

        // optional: store user agent/referrer (careful about storing PII)
        $meta['last_click_user_agent'] = substr($request->header('User-Agent') ?? '', 0, 255);
        $meta['last_click_referer'] = substr($request->header('Referer') ?? '', 0, 1024);

        $ad->meta = $meta;
        $ad->save();

        // Return 204 for a tracking endpoint or small JSON
        return response()->json(['ok' => true], 200);
    }
}
