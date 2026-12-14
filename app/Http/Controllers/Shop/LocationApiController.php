<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class LocationApiController extends Controller
{
    private const BASE_URL = 'https://provinces.open-api.vn/api';

    public function provinces(): JsonResponse
    {
        $cacheKey = 'vn_locations_provinces_v1';

        if (Cache::has($cacheKey)) {
            return response()->json(Cache::get($cacheKey));
        }

        $data = $this->fetchAndNormalize(self::BASE_URL . '/p/');

        if ($data !== []) {
            Cache::put($cacheKey, $data, now()->addDays(7));
        }

        return response()->json($data);
    }

    public function districts(int $code): JsonResponse
    {
        $cacheKey = "vn_locations_districts_{$code}_v1";

        if (Cache::has($cacheKey)) {
            return response()->json(Cache::get($cacheKey));
        }

        $data = $this->fetchAndNormalize(self::BASE_URL . "/p/{$code}", ['depth' => 2], 'districts');

        if ($data !== []) {
            Cache::put($cacheKey, $data, now()->addDays(7));
        }

        return response()->json($data);
    }

    public function wards(int $code): JsonResponse
    {
        $cacheKey = "vn_locations_wards_{$code}_v1";

        if (Cache::has($cacheKey)) {
            return response()->json(Cache::get($cacheKey));
        }

        $data = $this->fetchAndNormalize(self::BASE_URL . "/d/{$code}", ['depth' => 2], 'wards');

        if ($data !== []) {
            Cache::put($cacheKey, $data, now()->addDays(7));
        }

        return response()->json($data);
    }

    /**
     * Gọi API Hành chính VN có timeout, retry và fallback mảng rỗng khi mất mạng.
     *
     * @param  array<string, mixed>  $query
     * @return list<array{code: int, name: string}>
     */
    private function fetchAndNormalize(string $url, array $query = [], ?string $nestedKey = null): array
    {
        try {
            $response = Http::timeout(5)
                ->retry(2, 200, throw: false)
                ->acceptJson()
                ->get($url, $query);

            if (! $response->successful()) {
                return [];
            }

            $raw = $nestedKey ? $response->json($nestedKey, []) : $response->json();
            if (! is_array($raw)) {
                return [];
            }

            $normalized = [];
            foreach ($raw as $row) {
                if (is_array($row) && isset($row['code'], $row['name'])) {
                    $normalized[] = [
                        'code' => (int) $row['code'],
                        'name' => (string) $row['name'],
                    ];
                }
            }

            return $normalized;
        } catch (Throwable) {
            return [];
        }
    }
}
