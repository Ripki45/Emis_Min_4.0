<?php

namespace App\Http\Controllers\Pmb;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WilayahController extends Controller
{
    private const API_BASE = 'https://www.emsifa.com/api-wilayah-indonesia/api';

    public function show(string $endpoint): JsonResponse
    {
        if (! preg_match('/^(provinces|(regencies|districts|villages)\/\d+)\.json$/', $endpoint)) {
            abort(404);
        }

        $cacheKey = 'wilayah.'.str_replace(['/', '.'], '_', $endpoint);
        $cached = Cache::get($cacheKey);

        if (is_array($cached)) {
            return response()->json($cached);
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->get(self::API_BASE.'/'.$endpoint);

            if ($response->successful()) {
                $data = $response->json();
                if (is_array($data)) {
                    Cache::put($cacheKey, $data, now()->addDays(30));

                    return response()->json($data);
                }
            }
        } catch (\Throwable) {
            // Tangani kegagalan jaringan eksternal dengan status 502 agar frontend fallback bekerja.
        }

        return response()->json(['message' => 'Gagal mengambil data wilayah.'], 502);
    }
}
