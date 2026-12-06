<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DestinationGeocodingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_destination_location_is_found_automatically(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '-7.80325', 'lon' => '110.34425'],
            ]),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.wisata.store'), [
                'nama' => 'Taman Contoh',
                'kota' => 'Yogyakarta',
                'kategori' => 'Taman Hiburan',
                'harga' => 10000,
                'rating' => 4.5,
            ])
            ->assertRedirect(route('admin.wisata.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('destinations', [
            'nama' => 'Taman Contoh',
            'kota' => 'Yogyakarta',
            'lat' => -7.80325,
            'lon' => 110.34425,
        ]);

        Http::assertSent(fn ($request) => $request->hasHeader('User-Agent')
            && $request['q'] === 'Taman Contoh, Yogyakarta, Indonesia'
            && $request['countrycodes'] === 'id');
    }

    public function test_destination_is_saved_with_warning_when_location_cannot_be_found(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([]),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.wisata.store'), [
                'nama' => 'Nama Tempat Tidak Dikenal',
                'kota' => 'Kota Contoh',
                'kategori' => 'Wisata',
                'harga' => 0,
                'rating' => 4.0,
            ])
            ->assertRedirect(route('admin.wisata.index'))
            ->assertSessionHas('peringatan');

        $this->assertDatabaseHas('destinations', [
            'nama' => 'Nama Tempat Tidak Dikenal',
            'lat' => null,
            'lon' => null,
        ]);
    }

    public function test_editing_destination_without_coordinates_finds_its_location(): void
    {
        $destination = Destination::create([
            'place_id' => 999001,
            'nama' => 'Taman Contoh',
            'kota' => 'Yogyakarta',
            'kategori' => 'Taman Hiburan',
            'harga' => 10000,
            'range_budget' => 'Murah',
            'rating' => 4.5,
            'cluster' => 0,
            'cluster_label' => 'Contoh',
            'pca_x' => 0,
            'pca_y' => 0,
        ]);

        Http::fake([
            'nominatim.openstreetmap.org/search*' => Http::response([
                ['lat' => '-7.80325', 'lon' => '110.34425'],
            ]),
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.wisata.update', $destination), [
                'nama' => $destination->nama,
                'kota' => $destination->kota,
                'kategori' => $destination->kategori,
                'harga' => $destination->harga,
                'rating' => $destination->rating,
            ])
            ->assertRedirect(route('admin.wisata.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('destinations', [
            'id' => $destination->id,
            'lat' => -7.80325,
            'lon' => 110.34425,
        ]);
    }

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin',
            'username' => 'admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
    }
}
