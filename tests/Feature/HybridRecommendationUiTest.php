<?php

namespace Tests\Feature;

use App\Models\Wisata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HybridRecommendationUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_index_renders_adaptive_hybrid_ui_with_all_comparison_methods(): void
    {
        $hybridName = Wisata::findOrFail(1)->nama_wisata;
        $contentName = Wisata::findOrFail(2)->nama_wisata;
        $demoName = Wisata::findOrFail(3)->nama_wisata;
        $itemCfName = Wisata::findOrFail(4)->nama_wisata;
        $userCfName = Wisata::findOrFail(5)->nama_wisata;
        $criteriaName = Wisata::findOrFail(6)->nama_wisata;

        Http::fake([
            '*/recommend/compare/1*' => Http::response([
                'status' => 'success',
                'user_id' => 1,
                'profile_mode' => 'active',
                'rating_count' => 8,
                'weights_used' => [
                    'cbf' => 0.25,
                    'demographic' => 0.15,
                    'item_cf' => 0.35,
                    'user_cf' => 0.25,
                ],
                'results' => [
                    'hybrid' => [[
                        'wisata_id' => 1,
                        'nama_wisata' => $hybridName,
                        'similarity_score' => 0.8765,
                        'active_methods' => ['cbf', 'item_cf'],
                        'dominant_method' => 'item_cf',
                        'score_breakdown' => [
                            'cbf' => 0.8,
                            'demographic' => 0.5,
                            'item_cf' => 0.9,
                            'user_cf' => null,
                        ],
                        'alasan' => '[Item-Based CF] Mirip dengan wisata favoritmu.',
                    ]],
                    'content_based' => [[
                        'wisata_id' => 2,
                        'nama_wisata' => $contentName,
                        'similarity_score' => 0.7,
                        'alasan' => 'Mirip dengan wisata yang kamu sukai (TF-IDF=0.70)',
                    ]],
                    'demographic' => [[
                        'wisata_id' => 3,
                        'nama_wisata' => $demoName,
                        'similarity_score' => 0.6,
                        'peer_sim_score' => 0.8,
                        'peer_rating' => 4.0,
                        'average_rating' => 4.2,
                        'source_user_id' => 2,
                        'alasan' => 'Mirip dengan User #2 (domisili, anggaran, sim=0.80) • Rating 4.0',
                    ]],
                    'item_based_cf' => [[
                        'wisata_id' => 4,
                        'nama_wisata' => $itemCfName,
                        'similarity_score' => 0.9,
                        'predicted_rating' => 4.5,
                        'supporting_items' => 3,
                        'alasan' => 'Prediksi rating 4.50/5.0 dari pola rating 3 wisata.',
                    ]],
                    'user_based_cf' => [[
                        'wisata_id' => 5,
                        'nama_wisata' => $userCfName,
                        'similarity_score' => 0.85,
                        'predicted_rating' => 4.25,
                        'neighbors_used' => 2,
                        'neighbor_ids' => [2, 3],
                        'alasan' => 'Prediksi rating 4.25/5.0 dari 2 neighbor (User #2, User #3)',
                    ]],
                ],
            ], 200),
            '*/recommend/demographic/1*' => Http::response([
                'status' => 'success',
                'method' => 'demographic_criteria:preferensi_anggaran',
                'total' => 1,
                'data' => [[
                    'wisata_id' => 6,
                    'nama_wisata' => $criteriaName,
                    'similarity_score' => 0.8,
                    'peer_rating' => 4.0,
                    'average_rating' => 4.3,
                    'source_user_id' => 3,
                    'alasan' => 'Sama preferensi anggaran (Menengah) • Rating 4.0',
                ]],
            ], 200),
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Adaptive Hybrid Engine');
        $response->assertSee('Rekomendasi Persona Anda');
        $response->assertSee('Active');
        $response->assertSee('8');
        $response->assertSee('25%');
        $response->assertSee('Rincian Skor Hybrid');
        $response->assertSee('Dominan: Item-Based CF');
        $response->assertSee('Prediksi 4.50/5');
        $response->assertSee($hybridName);
        $response->assertSee($contentName);
        $response->assertSee($demoName);
        $response->assertSee($itemCfName);
        $response->assertSee($userCfName);
        $response->assertSee('Filter Kriteria Tunggal');
        $response->assertSee($criteriaName);
        $response->assertSee('Sama preferensi anggaran (Menengah) • Rating 4.0');

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/recommend/compare/1')
                && str_contains($request->url(), 'limit=6')
                && str_contains($request->url(), 'k=3');
        });

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/recommend/demographic/1')
                && str_contains($request->url(), 'mode=criteria')
                && str_contains($request->url(), 'criteria=preferensi_anggaran');
        });
    }

    public function test_cold_start_shows_empty_state_messages_and_selected_criteria(): void
    {
        Http::fake([
            '*/recommend/compare/1*' => Http::response([
                'status' => 'success',
                'user_id' => 1,
                'profile_mode' => 'cold_start',
                'rating_count' => 0,
                'weights_used' => [
                    'cbf' => 0.0,
                    'demographic' => 1.0,
                    'item_cf' => 0.0,
                    'user_cf' => 0.0,
                ],
                'results' => [
                    'hybrid' => [],
                    'content_based' => [],
                    'demographic' => [],
                    'item_based_cf' => [],
                    'user_based_cf' => [],
                ],
            ], 200),
            '*/recommend/demographic/1*' => Http::response([
                'status' => 'success',
                'method' => 'demographic_criteria:domisili',
                'total' => 0,
                'data' => [],
            ], 200),
        ]);

        $response = $this->get('/?demo_criteria=domisili');

        $response->assertOk();
        $response->assertSee('Cold Start');
        $response->assertSee('value="domisili" selected', false);
        $response->assertSee('Belum ada rating — beri minimal 1 rating untuk mengaktifkan metode ini (skor ≥ 3 bintang agar Content-Based aktif).');
        $response->assertSee('Belum ada rating — beri minimal 1 rating untuk mengaktifkan metode Item-Based CF.');
        $response->assertSee('Tidak Ada Hasil untuk Kriteria Ini');

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/recommend/demographic/1')
                && str_contains($request->url(), 'criteria=domisili');
        });
    }

    public function test_index_shows_fallback_banner_when_recommender_api_is_unavailable(): void
    {
        Http::fake([
            '*' => Http::response(['status' => 'error'], 500),
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Mode Fallback Aktif');
        $response->assertSee('Rekomendasi Persona Anda');
        $response->assertSee('Tidak Ada Hasil untuk Kriteria Ini');
    }
}
