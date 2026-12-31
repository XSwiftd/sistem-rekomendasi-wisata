<?php

namespace App\Http\Controllers;

use App\Models\Bookmark;
use App\Models\Interaksi;
use App\Models\Wisata;
use App\Services\RecommenderService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class WisataController extends Controller
{
    protected RecommenderService $recommenderService;

    public function __construct(RecommenderService $recommenderService)
    {
        $this->recommenderService = $recommenderService;
    }

    public function index(Request $request)
    {
        $activeUserId = session('active_user_id', 1);

        // Ambil Katalog Utama dengan Filter
        $query = Wisata::withAvgRating();

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('provinsi')) {
            $query->where('provinsi', $request->provinsi);
        }

        $wisatas = $query->paginate(9)->withQueryString();

        // Data pendukung UI Filter
        $kategoris = Wisata::select('kategori')->distinct()->pluck('kategori');
        $provinsis = Wisata::select('provinsi')->distinct()->pluck('provinsi');

        // Safe Fallback jika tabel bookmarks belum di-migrate
        $bookmarkedIds = class_exists(Bookmark::class) && \Schema::hasTable('bookmarks')
            ? Bookmark::where('user_id', $activeUserId)->pluck('wisata_id')->toArray()
            : [];

        // Kriteria Demographic Mode 1
        $demoCriteria = [
            'preferensi_anggaran' => 'Preferensi Anggaran',
            'domisili' => 'Domisili',
            'pekerjaan' => 'Pekerjaan',
            'jenis_kelamin' => 'Jenis Kelamin',
            'minat_kategori' => 'Minat Kategori',
            'preferensi_kesulitan' => 'Preferensi Kesulitan',
        ];

        $selectedCriteria = (string) $request->query('demo_criteria', 'preferensi_anggaran');

        if (! array_key_exists($selectedCriteria, $demoCriteria)) {
            $selectedCriteria = 'preferensi_anggaran';
        }

        // Panggil perbandingan kelima metode dari Python API Engine
        $comparePayload = $this->recommenderService->getCompareRecommendations($activeUserId, 6, 3);

        $compareData = [
            'is_fallback' => $comparePayload['is_fallback'],
            'profile_mode' => $comparePayload['profile_mode'],
            'rating_count' => $comparePayload['rating_count'],
            'weights_used' => $comparePayload['weights_used'],
            'results' => [],
        ];

        foreach (['hybrid', 'content_based', 'demographic', 'item_based_cf', 'user_based_cf'] as $method) {
            $compareData['results'][$method] = $this->hydrateRecommendationItems(
                $comparePayload['results'][$method] ?? []
            );
        }

        $demoCriteriaWisatas = $this->hydrateRecommendationItems(
            $this->recommenderService->getDemographicCriteriaRecommendations(
                $activeUserId,
                $selectedCriteria,
                6
            )
        );

        return view('wisata.index', compact(
            'wisatas',
            'kategoris',
            'provinsis',
            'bookmarkedIds',
            'compareData',
            'demoCriteria',
            'selectedCriteria',
            'demoCriteriaWisatas'
        ));
    }

    /**
     * Ubah metadata rekomendasi dari Python API menjadi model Wisata lengkap
     * dengan metadata tambahan pada atribut dinamis `rec_meta`.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, Wisata>
     */
    private function hydrateRecommendationItems(array $items): Collection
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
                $meta['similarity_score'] = (float) ($meta['similarity_score'] ?? 0.0);
                $wisata->setAttribute('rec_meta', $meta);

                return $wisata;
            })
            ->filter()
            ->values();
    }

    public function show($id)
    {
        $activeUserId = session('active_user_id', 1);

        $wisata = Wisata::withAvgRating()->findOrFail($id);

        $ulasans = Interaksi::with('user')
            ->where('wisata_id', $id)
            ->latest('tanggal_interaksi')
            ->get();

        $userRating = Interaksi::where('user_id', $activeUserId)
            ->where('wisata_id', $id)
            ->first();

        // Safe Fallback jika tabel bookmarks belum di-migrate
        $isBookmarked = class_exists(Bookmark::class) && \Schema::hasTable('bookmarks')
            ? Bookmark::where('user_id', $activeUserId)->where('wisata_id', $id)->exists()
            : false;

        // Panggil Wisata Serupa dari Python API Engine (Content-Based & Item-Based CF)
        $wisataSerupa = $this->recommenderService->getItemRecommendations($id, 4);
        $wisataSerupaCf = $this->recommenderService->getSimilarItemsCf($id, 4);

        return view('wisata.show', compact(
            'wisata',
            'ulasans',
            'userRating',
            'isBookmarked',
            'wisataSerupa',
            'wisataSerupaCf'
        ));
    }

    public function storeRating(Request $request, $id)
    {
        $request->validate([
            'rating' => 'required|numeric|min:1|max:5',
            'ulasan' => 'nullable|string|max:1000',
        ]);

        $activeUserId = session('active_user_id', 1);

        // Cek apakah user sudah pernah beri rating untuk wisata ini
        $interaksi = Interaksi::where('user_id', $activeUserId)
            ->where('wisata_id', $id)
            ->first();

        if ($interaksi) {
            // Jika sudah ada, update rating & ulasan yang lama
            $interaksi->update([
                'rating' => $request->rating,
                'ulasan' => $request->ulasan,
                'tanggal_interaksi' => now(),
            ]);
        } else {
            // Jika belum ada, buat interaksi_id baru (Max ID + 1)
            $maxId = Interaksi::max('interaksi_id') ?? 0;

            Interaksi::create([
                'interaksi_id' => $maxId + 1,
                'user_id' => $activeUserId,
                'wisata_id' => $id,
                'rating' => $request->rating,
                'ulasan' => $request->ulasan,
                'tanggal_interaksi' => now(),
            ]);
        }

        // Hapus Cache User Aktif
        Cache::forget("recommendations_user_ids_{$activeUserId}_limit_6");

        // Trigger Retrain Model Python FastAPI
        $this->recommenderService->triggerReloadModel();

        return redirect()->back()->with('success', 'Penilaian Anda berhasil disimpan & mesin rekomendasi telah diperbarui!');
    }

    public function userRatings()
    {
        $activeUserId = session('active_user_id', 1);

        // Ambil semua ulasan & rating yang pernah diberikan oleh user aktif
        $myRatings = Interaksi::with('wisata')
            ->where('user_id', $activeUserId)
            ->latest('tanggal_interaksi')
            ->paginate(10);

        return view('wisata.user_ratings', compact('myRatings'));
    }
}
