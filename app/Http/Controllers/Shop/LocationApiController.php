<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class LocationApiController extends Controller
{
    /**
     * API Hành chính Việt Nam v2 (mô hình 2 cấp mới nhất: 34 Tỉnh/TP -> Phường/Xã/Đặc khu).
     */
    private const BASE_URL = 'https://provinces.open-api.vn/api/v2';

    public function provinces(): JsonResponse
    {
        $cacheKey = 'vn_locations_v2_provinces';

        if (Cache::has($cacheKey)) {
            return response()->json(Cache::get($cacheKey));
        }

        $data = $this->fetchAndNormalize(self::BASE_URL . '/p/');

        if ($data !== []) {
            Cache::put($cacheKey, $data, now()->addDays(7));

            return response()->json($data);
        }

        return response()->json($this->loadFallbackProvinces());
    }

    public function wards(int $code): JsonResponse
    {
        $cacheKey = "vn_locations_v2_wards_{$code}";

        if (Cache::has($cacheKey)) {
            return response()->json(Cache::get($cacheKey));
        }

        $data = $this->fetchAndNormalize(self::BASE_URL . "/p/{$code}", ['depth' => 2], 'wards');

        if ($data !== []) {
            Cache::put($cacheKey, $data, now()->addDays(7));

            return response()->json($data);
        }

        return response()->json($this->loadFallbackWards($code));
    }

    /**
     * Gọi API Hành chính VN v2 có timeout, retry và trả mảng rỗng khi mất kết nối để dùng snapshot cục bộ.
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

    /**
     * @return list<array{code: int, name: string}>
     */
    private function loadFallbackProvinces(): array
    {
        $snapshot = $this->readSnapshot();
        $result = [];

        foreach ($snapshot as $row) {
            if (isset($row['code'], $row['name'])) {
                $result[] = [
                    'code' => (int) $row['code'],
                    'name' => (string) $row['name'],
                ];
            }
        }

        return $result;
    }

    /**
     * @return list<array{code: int, name: string}>
     */
    private function loadFallbackWards(int $provinceCode): array
    {
        $snapshot = $this->readSnapshot();

        foreach ($snapshot as $row) {
            if ((int) ($row['code'] ?? 0) === $provinceCode) {
                $wards = [];
                foreach ($row['wards'] ?? [] as $w) {
                    if (isset($w['code'], $w['name'])) {
                        $wards[] = [
                            'code' => (int) $w['code'],
                            'name' => (string) $w['name'],
                        ];
                    }
                }

                return $wards;
            }
        }

        return [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function readSnapshot(): array
    {
        $path = database_path('data/vn-locations-v2.json');
        if (! is_file($path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : [];
    }
}
