<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wisata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonaAndDetailUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_navbar_shows_active_persona_details_and_quick_register_modal(): void
    {
        User::whereKey(1)->update(['pekerjaan' => 'Mahasiswa']);

        Http::fake([
            '*/recommend/item/1*' => Http::response([
                'status' => 'success',
                'total' => 1,
                'data' => [[
                    'wisata_id' => 2,
                    'nama_wisata' => Wisata::findOrFail(2)->nama_wisata,
                    'similarity_score' => 0.7,
                ]],
            ], 200),
            '*/recommend/cf-item-similar/1*' => Http::response([
                'status' => 'success',
                'method' => 'item_to_item_cf',
                'total' => 1,
                'data' => [[
                    'wisata_id' => 3,
                    'nama_wisata' => Wisata::findOrFail(3)->nama_wisata,
                    'similarity_score' => 0.8,
                    'alasan' => 'Pola rating pengunjung mirip (cosine=0.80)',
                ]],
            ], 200),
        ]);

        $response = $this->get('/wisata/1');

        $response->assertOk();
        $response->assertSee('Pengguna 001');
        $response->assertSee('21 th');
        $response->assertSee('Mahasiswa');
        $response->assertSee('Yogyakarta');
        $response->assertSee('Buat Persona Baru');
        $response->assertSee('id="quickRegisterModal"', false);
        $response->assertSee('action="'.route('persona.register').'"', false);
        $response->assertSee('name="nama_pengguna"', false);
        $response->assertSee('name="usia"', false);
        $response->assertSee('name="jenis_kelamin"', false);
        $response->assertSee('name="domisili"', false);
        $response->assertSee('name="pekerjaan"', false);
        $response->assertSee('name="minat_kategori"', false);
        $response->assertSee('name="preferensi_anggaran"', false);
        $response->assertSee('name="preferensi_kesulitan"', false);
    }

    public function test_quick_register_creates_persona_activates_it_and_reloads_engine(): void
    {
        Http::fake([
            '*/recommend/reload' => Http::response(['status' => 'success'], 200),
        ]);

        $response = $this->post('/persona/register', [
            'nama_pengguna' => 'Persona Tes',
            'usia' => 24,
            'jenis_kelamin' => 'Perempuan',
            'domisili' => 'Yogyakarta',
            'pekerjaan' => 'Mahasiswa',
            'minat_kategori' => 'Alam;Pantai',
            'preferensi_anggaran' => 'Menengah',
            'preferensi_kesulitan' => 'Mudah',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');
        $response->assertSessionHas('active_user_id', 16);

        $this->assertDatabaseHas('users', [
            'user_id' => 16,
            'nama_pengguna' => 'Persona Tes',
            'usia' => 24,
            'jenis_kelamin' => 'Perempuan',
            'domisili' => 'Yogyakarta',
            'pekerjaan' => 'Mahasiswa',
            'minat_kategori' => 'Alam;Pantai',
            'preferensi_anggaran' => 'Menengah',
            'preferensi_kesulitan' => 'Mudah',
        ]);

        Http::assertSent(function (Request $request): bool {
            return $request->method() === 'POST'
                && str_contains($request->url(), '/recommend/reload');
        });
    }

    public function test_quick_register_validates_fields_and_does_not_create_user(): void
    {
        $response = $this->post('/persona/register', []);

        $response->assertSessionHasErrors([
            'nama_pengguna',
            'usia',
            'jenis_kelamin',
            'domisili',
            'pekerjaan',
            'minat_kategori',
            'preferensi_anggaran',
            'preferensi_kesulitan',
        ]);
        $response->assertSessionMissing('active_user_id');
        $this->assertDatabaseCount('users', 15);
    }

    public function test_detail_page_shows_content_based_and_item_cf_similar_destinations(): void
    {
        $contentName = Wisata::findOrFail(2)->nama_wisata;
        $cfName = Wisata::findOrFail(3)->nama_wisata;

        Http::fake([
            '*/recommend/item/1*' => Http::response([
                'status' => 'success',
                'total' => 1,
                'data' => [[
                    'wisata_id' => 2,
                    'nama_wisata' => $contentName,
                    'similarity_score' => 0.8,
                ]],
            ], 200),
            '*/recommend/cf-item-similar/1*' => Http::response([
                'status' => 'success',
                'method' => 'item_to_item_cf',
                'total' => 1,
                'data' => [[
                    'wisata_id' => 3,
                    'nama_wisata' => $cfName,
                    'similarity_score' => 0.9,
                    'alasan' => 'Pola rating pengunjung mirip (cosine=0.90)',
                ]],
            ], 200),
        ]);

        $response = $this->get('/wisata/1');

        $response->assertOk();
        $response->assertSee('Wisata Serupa — Content-Based');
        $response->assertSee('Wisata Serupa — Item-Based CF');
        $response->assertSee($contentName);
        $response->assertSee($cfName);
        $response->assertSee('Skor 0.80');
        $response->assertSee('Skor 0.90');
        $response->assertSee('Mirip secara konten (TF-IDF=0.80)');
        $response->assertSee('Pola rating pengunjung mirip (cosine=0.90)');

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/recommend/item/1')
                && str_contains($request->url(), 'limit=4');
        });

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), '/recommend/cf-item-similar/1')
                && str_contains($request->url(), 'limit=4');
        });
    }

    public function test_detail_page_shows_cf_empty_state_when_api_is_unavailable(): void
    {
        Http::fake([
            '*/recommend/item/1*' => Http::response([
                'status' => 'success',
                'total' => 1,
                'data' => [[
                    'wisata_id' => 2,
                    'nama_wisata' => Wisata::findOrFail(2)->nama_wisata,
                    'similarity_score' => 0.7,
                ]],
            ], 200),
            '*/recommend/cf-item-similar/1*' => Http::response(['status' => 'error'], 500),
        ]);

        $response = $this->get('/wisata/1');

        $response->assertOk();
        $response->assertSee('Belum ada rekomendasi Item-Based CF');
    }
}
