<?php

namespace App\Services;

use App\Models\Interaksi;
use App\Models\Wisata;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RecommenderService
{
    /**
     * Profil bobot adaptif Hybrid (selaras dengan recommender-service/app/hybrid.py).
     *
     * @var array<string, array<string, float>>
     */
    public const HYBRID_WEIGHT_PROFILES = [
        'cold_start' => [
            'cbf' => 0.0,
            'demographic' => 1.0,
            'item_cf' => 0.0,
            'user_cf' => 0.0,
        ],
        'warming_up' => [
            'cbf' => 0.3,
            'demographic' => 0.3,
            'item_cf' => 0.25,
            'user_cf' => 0.15,
        ],
        'active' => [
            'cbf' => 0.25,
            'demographic' => 0.15,
            'item_cf' => 0.35,
            'user_cf' => 0.25,
        ],
    ];

    /**
     * Kriteria yang didukung Demographic Mode 1.
     *
     * @var list<string>
     */
    public const DEMOGRAPHIC_CRITERIA = [
        'preferensi_anggaran',
        'domisili',
        'pekerjaan',
        'jenis_kelamin',
        'minat_kategori',
        'preferensi_kesulitan',
    ];

    protected string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('services.recommender.url', env('RECOMMENDER_API_URL', 'http://127.0.0.1:8001'));
    }

    /**
     * Mengambil rekomendasi personal untuk User ID tertentu.
     */
    public function getUserRecommendations(int $userId, int $limit = 6)
    {
        $cacheKey = "recommendations_user_ids_{$userId}_limit_{$limit}";

        // Simpan HANYA array wisata_id di Cache (aman dari issue unserialize)
        $wisataIds = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($userId, $limit) {
            try {
                $response = Http::timeout(3)->get("{$this->baseUrl}/recommend/user/{$userId}", [
                    'limit' => $limit,
                ]);

                if ($response->successful()) {
                    $data = $response->json('data', []);
                    if (! empty($data)) {
                        return collect($data)->pluck('wisata_id')->toArray();
                    }
                }
            } catch (\Exception $e) {
                Log::warning('Recommender Python API Error (getUserRecommendations): '.$e->getMessage());
            }

            return [];
        });

        // Jika dapat ID dari Python API, ambil data dari Database MySQL
        if (! empty($wisataIds)) {
            $wisatas = Wisata::withAvgRating()
                ->whereIn('wisata_id', $wisataIds)
                ->get()
                ->sortBy(fn ($item) => array_search($item->wisata_id, $wisataIds))
                ->values();

            if ($wisatas->isNotEmpty()) {
                return $wisatas;
            }
        }

        // FALLBACK STRATEGY (Cold-Start / API Timeout)
        return $this->getPopularWisataFallback($limit);
    }

    /**
     * Mengambil rekomendasi Wisata Serupa (Content-Based / Item-to-Item TF-IDF).
     */
    public function getItemRecommendations(int $wisataId, int $limit = 4)
    {
        $cacheKey = "recommendations_item_items_{$wisataId}_limit_{$limit}";

        $items = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($wisataId, $limit) {
            try {
                $response = Http::timeout(3)->get("{$this->baseUrl}/recommend/item/{$wisataId}", [
                    'limit' => $limit,
                ]);

                if ($response->successful()) {
                    $data = $response->json('data', []);
                    if (is_array($data) && ! empty($data)) {
                        return $this->normalizeItemMetadata($data, true);
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('Recommender Python API Error (getItemRecommendations): '.$e->getMessage());
            }

            return [];
        });

        if (! empty($items)) {
            return $this->hydrateRecommendationItems($items);
        }

        // FALLBACK: Ambil destinasi lain dalam kategori yang sama
        $current = Wisata::find($wisataId);
        if ($current) {
            return Wisata::withAvgRating()
                ->where('kategori', $current->kategori)
                ->where('wisata_id', '!=', $wisataId)
                ->inRandomOrder()
                ->limit($limit)
                ->get()
                ->map(function (Wisata $wisata) {
                    $wisata->setAttribute('rec_meta', [
                        'wisata_id' => (int) $wisata->wisata_id,
                        'similarity_score' => null,
                        'alasan' => 'Fallback kategori — mesin Content-Based tidak dapat dihubungi.',
                    ]);

                    return $wisata;
                })
                ->values();
        }

        return collect();
    }

    /**
     * Mengambil Wisata Serupa berbasis Item-Based Collaborative Filtering.
     */
    public function getSimilarItemsCf(int $wisataId, int $limit = 4)
    {
        $cacheKey = "recommendations_cf_item_similar_{$wisataId}_limit_{$limit}";

        $items = Cache::remember($cacheKey, now()->addMinutes(15), function () use ($wisataId, $limit) {
            try {
                $response = Http::timeout(3)->get("{$this->baseUrl}/recommend/cf-item-similar/{$wisataId}", [
                    'limit' => $limit,
                ]);

                if ($response->successful()) {
                    $payload = $response->json();

                    if (is_array($payload)
                        && ($payload['status'] ?? null) === 'success'
                        && is_array($payload['data'] ?? null)) {
                        return $this->normalizeItemMetadata($payload['data'], false);
                    }
                }

                Log::warning('Recommender Python API Error (getSimilarItemsCf): respons tidak valid.');
            } catch (\Throwable $e) {
                Log::warning('Recommender Python API Error (getSimilarItemsCf): '.$e->getMessage());
            }

            return [];
        });

        if (empty($items)) {
            return collect();
        }

        return $this->hydrateRecommendationItems($items);
    }

    /**
     * Normalisasi metadata item rekomendasi dari Python API.
     *
     * @param  array<int, mixed>  $items
     * @return list<array{wisata_id: int, similarity_score: float, alasan: string}>
     */
    private function normalizeItemMetadata(array $items, bool $synthesizeReason): array
    {
        $normalized = [];

        foreach ($items as $item) {
            if (! is_array($item) || ! isset($item['wisata_id'])) {
                continue;
            }

            $score = (float) ($item['similarity_score'] ?? 0.0);
            $alasan = trim((string) ($item['alasan'] ?? ''));

            if ($alasan === '' && $synthesizeReason) {
                $alasan = sprintf('Mirip secara konten (TF-IDF=%.2f)', $score);
            }

            $normalized[] = array_merge($item, [
                'wisata_id' => (int) $item['wisata_id'],
                'similarity_score' => $score,
                'alasan' => $alasan,
            ]);
        }

        return $normalized;
    }

    /**
     * Ubah metadata item rekomendasi menjadi model Wisata lengkap dengan `rec_meta`.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    private function hydrateRecommendationItems(array $items)
    {
        $normalized = collect($items)
            ->filter(fn ($item): bool => is_array($item) && isset($item['wisata_id']))
            ->values();

        if ($normalized->isEmpty()) {
            return collect();
        }

        $wisataIds = $normalized
            ->pluck('wisata_id')
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $wisataMap = Wisata::withAvgRating()
            ->whereIn('wisata_id', $wisataIds)
            ->get()
            ->keyBy(fn (Wisata $wisata): int => (int) $wisata->wisata_id);

        return $normalized
            ->map(function (array $item) use ($wisataMap): ?Wisata {
                $wisata = $wisataMap->get((int) $item['wisata_id']);

                if (! $wisata) {
                    return null;
                }

                $meta = $item;
                $meta['similarity_score'] = $item['similarity_score'] ?? null;
                $wisata->setAttribute('rec_meta', $meta);

                return $wisata;
            })
            ->filter()
            ->values();
    }

    /**
     * Mengambil hasil kelima metode rekomendasi sekaligus untuk UI perbandingan.
     *
     * @return array{
     *     is_fallback: bool,
     *     profile_mode: string,
     *     rating_count: int,
     *     weights_used: array<string, float>,
     *     results: array<string, list<array<string, mixed>>>
     * }
     */
    public function getCompareRecommendations(int $userId, int $limit = 6, int $k = 3): array
    {
        $emptyResults = $this->emptyCompareResults();

        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/recommend/compare/{$userId}", [
                'limit' => $limit,
                'k' => $k,
            ]);

            if ($response->successful()) {
                $payload = $response->json();

                if (is_array($payload) && ($payload['status'] ?? null) === 'success') {
                    $rawResults = is_array($payload['results'] ?? null) ? $payload['results'] : [];
                    $results = [];

                    foreach (array_keys($emptyResults) as $method) {
                        $results[$method] = is_array($rawResults[$method] ?? null)
                            ? array_values($rawResults[$method])
                            : [];
                    }

                    $profileMode = (string) ($payload['profile_mode'] ?? 'cold_start');
                    $ratingCount = (int) ($payload['rating_count'] ?? 0);
                    $weights = is_array($payload['weights_used'] ?? null)
                        ? $payload['weights_used']
                        : $this->defaultWeightsFor($profileMode);

                    return [
                        'is_fallback' => false,
                        'profile_mode' => $profileMode,
                        'rating_count' => $ratingCount,
                        'weights_used' => $this->normalizeWeights($weights),
                        'results' => $results,
                    ];
                }

                Log::warning('Recommender Python API Error (getCompareRecommendations): respons tidak valid.');
            } else {
                Log::warning("Recommender Python API Error (getCompareRecommendations): HTTP {$response->status()}.");
            }
        } catch (\Throwable $e) {
            Log::warning('Recommender Python API Error (getCompareRecommendations): '.$e->getMessage());
        }

        return $this->buildFallbackCompare($userId, $limit);
    }

    /**
     * Mengambil rekomendasi Demographic Mode 1 untuk satu kriteria tunggal.
     *
     * @return list<array<string, mixed>>
     */
    public function getDemographicCriteriaRecommendations(int $userId, string $criteria, int $limit = 6): array
    {
        if (! in_array($criteria, self::DEMOGRAPHIC_CRITERIA, true)) {
            return [];
        }

        try {
            $response = Http::timeout(3)->get("{$this->baseUrl}/recommend/demographic/{$userId}", [
                'mode' => 'criteria',
                'criteria' => $criteria,
                'limit' => $limit,
            ]);

            if ($response->successful()) {
                $payload = $response->json();

                if (is_array($payload) && ($payload['status'] ?? null) === 'success' && is_array($payload['data'] ?? null)) {
                    return array_values($payload['data']);
                }

                Log::warning('Recommender Python API Error (getDemographicCriteriaRecommendations): respons tidak valid.');
            } else {
                Log::warning("Recommender Python API Error (getDemographicCriteriaRecommendations): HTTP {$response->status()}.");
            }
        } catch (\Throwable $e) {
            Log::warning('Recommender Python API Error (getDemographicCriteriaRecommendations): '.$e->getMessage());
        }

        return [];
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function emptyCompareResults(): array
    {
        return [
            'hybrid' => [],
            'content_based' => [],
            'demographic' => [],
            'item_based_cf' => [],
            'user_based_cf' => [],
        ];
    }

    /**
     * @return array<string, float>
     */
    private function defaultWeightsFor(string $profileMode): array
    {
        $baseMode = str_replace('_custom', '', $profileMode);

        return self::HYBRID_WEIGHT_PROFILES[$baseMode] ?? self::HYBRID_WEIGHT_PROFILES['cold_start'];
    }

    /**
     * @param  array<string, mixed>  $weights
     * @return array<string, float>
     */
    private function normalizeWeights(array $weights): array
    {
        $normalized = [];

        foreach (['cbf', 'demographic', 'item_cf', 'user_cf'] as $key) {
            $normalized[$key] = (float) ($weights[$key] ?? 0.0);
        }

        return $normalized;
    }

    /**
     * @return array{
     *     is_fallback: bool,
     *     profile_mode: string,
     *     rating_count: int,
     *     weights_used: array<string, float>,
     *     results: array<string, list<array<string, mixed>>>
     * }
     */
    private function buildFallbackCompare(int $userId, int $limit): array
    {
        $ratingCount = Interaksi::query()
            ->where('user_id', $userId)
            ->whereNotNull('rating')
            ->where('rating', '>', 0)
            ->distinct()
            ->count('wisata_id');

        $profileMode = match (true) {
            $ratingCount === 0 => 'cold_start',
            $ratingCount <= 2 => 'warming_up',
            default => 'active',
        };

        $popular = $this->getPopularWisataFallback($limit);

        $popularHybrid = $popular->map(fn (Wisata $wisata): array => [
            'wisata_id' => (int) $wisata->wisata_id,
            'nama_wisata' => (string) $wisata->nama_wisata,
            'similarity_score' => 0.0,
            'active_methods' => ['fallback'],
            'dominant_method' => 'fallback',
            'score_breakdown' => [
                'cbf' => null,
                'demographic' => null,
                'item_cf' => null,
                'user_cf' => null,
            ],
            'alasan' => 'Mode fallback aktif — mesin rekomendasi Python tidak dapat dihubungi, menampilkan destinasi populer.',
        ])->all();

        $popularContentBased = $popular->map(fn (Wisata $wisata): array => [
            'wisata_id' => (int) $wisata->wisata_id,
            'nama_wisata' => (string) $wisata->nama_wisata,
            'similarity_score' => 0.0,
            'alasan' => 'Mode fallback aktif — menampilkan destinasi populer.',
        ])->all();

        return [
            'is_fallback' => true,
            'profile_mode' => $profileMode,
            'rating_count' => $ratingCount,
            'weights_used' => self::HYBRID_WEIGHT_PROFILES[$profileMode],
            'results' => [
                'hybrid' => $popularHybrid,
                'content_based' => $popularContentBased,
                'demographic' => [],
                'item_based_cf' => [],
                'user_based_cf' => [],
            ],
        ];
    }

    /**
     * Trigger reload/retrain matriks TF-IDF di Python API saat ulasan baru dibuat.
     */
    public function triggerReloadModel(): void
    {
        try {
            Http::timeout(3)->post("{$this->baseUrl}/recommend/reload");
            Cache::flush();
        } catch (\Exception $e) {
            Log::warning('Recommender Python API Reload Error: '.$e->getMessage());
        }
    }

    /**
     * Fallback Cold-Start: Wisata populer berdasar rating & ulasan terbanyak.
     */
    protected function getPopularWisataFallback(int $limit = 6)
    {
        return Wisata::withAvgRating()
            ->orderByDesc('avg_rating')
            ->orderByDesc('total_ulasan')
            ->limit($limit)
            ->get();
    }
}
