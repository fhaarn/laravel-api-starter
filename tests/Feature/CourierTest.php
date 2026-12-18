<?php

namespace Tests\Feature;

use App\Models\Courier;
use Database\Seeders\CourierSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CourierTest extends TestCase
{
    use RefreshDatabase;

    // Creates a courier with unique defaults; pass only what the test cares about.
    private function makeCourier(array $attrs = []): Courier
    {
        static $n = 0;
        $n++;

        return Courier::forceCreate(array_merge([
            'name'  => "Courier $n",
            'email' => "courier{$n}@example.com",
            'phone' => '0812000' . str_pad($n, 4, '0', STR_PAD_LEFT),
            'level' => 1,
        ], $attrs));
    }

    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name'  => 'Budi Agung',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'level' => 2,
        ], $overrides);
    }

    // ---------- seeder ----------

    public function test_seeder_creates_10_couriers(): void
    {
        $this->seed(CourierSeeder::class);
        $this->assertDatabaseCount('couriers', 10);
    }

    // ---------- index ----------

    public function test_index_sorts_by_name_by_default(): void
    {
        $this->makeCourier(['name' => 'Charlie']);
        $this->makeCourier(['name' => 'Alice']);
        $this->makeCourier(['name' => 'Bob']);

        $response = $this->getJson('/api/couriers');

        $response->assertOk();
        $this->assertSame(['Alice', 'Bob', 'Charlie'], $response->json('data.*.name'));
    }

    public function test_index_can_sort_by_created_at_ascending(): void
    {
        $this->makeCourier(['name' => 'Newest', 'created_at' => now()->subDay()]);
        $this->makeCourier(['name' => 'Oldest', 'created_at' => now()->subDays(5)]);
        $this->makeCourier(['name' => 'Middle', 'created_at' => now()->subDays(3)]);

        $response = $this->getJson('/api/couriers?sort=created_at');

        $this->assertSame(['Oldest', 'Middle', 'Newest'], $response->json('data.*.name'));
    }

    public function test_index_can_sort_by_created_at_descending(): void
    {
        $this->makeCourier(['name' => 'Newest', 'created_at' => now()->subDay()]);
        $this->makeCourier(['name' => 'Oldest', 'created_at' => now()->subDays(5)]);

        $response = $this->getJson('/api/couriers?sort=-created_at');

        $this->assertSame(['Newest', 'Oldest'], $response->json('data.*.name'));
    }

    public function test_index_can_sort_by_name_descending(): void
    {
        $this->makeCourier(['name' => 'Alice']);
        $this->makeCourier(['name' => 'Bob']);

        $response = $this->getJson('/api/couriers?sort=-name');

        $this->assertSame(['Bob', 'Alice'], $response->json('data.*.name'));
    }

    public function test_index_falls_back_to_name_for_an_invalid_sort(): void
    {
        $this->makeCourier(['name' => 'Bob']);
        $this->makeCourier(['name' => 'Alice']);

        foreach (['banana', '-banana'] as $sort) {
            $response = $this->getJson("/api/couriers?sort={$sort}");

            $response->assertOk();
            $this->assertSame(['Alice', 'Bob'], $response->json('data.*.name'));
        }
    }

    public function test_index_is_paginated(): void
    {
        foreach (range(1, 4) as $i) {
            $this->makeCourier(['name' => "Courier {$i}"]);
        }

        $page1 = $this->getJson('/api/couriers?per_page=3');
        $page1->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 4)
            ->assertJsonPath('meta.per_page', 3)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.current_page', 1);

        $page2 = $this->getJson('/api/couriers?per_page=3&page=2');
        $page2->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_index_caps_per_page_at_100(): void
    {
        $this->makeCourier();

        $this->getJson('/api/couriers?per_page=1000')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 100);
    }

    public function test_index_filters_by_level(): void
    {
        $this->makeCourier(['name' => 'L1', 'level' => 1]);
        $this->makeCourier(['name' => 'L2', 'level' => 2]);
        $this->makeCourier(['name' => 'L3', 'level' => 3]);
        $this->makeCourier(['name' => 'L5', 'level' => 5]);

        $response = $this->getJson('/api/couriers?level=2,3');

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(['L2', 'L3'], $response->json('data.*.name'));
    }

    public function test_index_filters_by_a_single_level(): void
    {
        $this->makeCourier(['level' => 1]);
        $this->makeCourier(['level' => 4]);

        $this->getJson('/api/couriers?level=4')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_index_search_matches_every_word_in_the_name(): void
    {
        $this->makeCourier(['name' => 'Budi Agung']);
        $this->makeCourier(['name' => 'Budiono Hadi Agung']);
        $this->makeCourier(['name' => 'Budi Santoso']);
        $this->makeCourier(['name' => 'Agung Wijaya']);

        $response = $this->getJson('/api/couriers?search=budi+agung');

        $response->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(['Budi Agung', 'Budiono Hadi Agung'], $response->json('data.*.name'));
    }

    public function test_index_search_with_no_match_returns_empty_data(): void
    {
        $this->makeCourier(['name' => 'Budi Agung']);

        $this->getJson('/api/couriers?search=zzz')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.total', 0);
    }

    public function test_index_search_and_level_can_be_combined(): void
    {
        $this->makeCourier(['name' => 'Budi Agung', 'level' => 2]);
        $this->makeCourier(['name' => 'Budiono Hadi Agung', 'level' => 3]);

        $response = $this->getJson('/api/couriers?search=budi+agung&level=3');

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame(['Budiono Hadi Agung'], $response->json('data.*.name'));
    }

    // ---------- show ----------

    public function test_show_returns_all_courier_data(): void
    {
        $courier = $this->makeCourier(['name' => 'Budi', 'level' => 3]);

        $this->getJson("/api/couriers/{$courier->id}")
            ->assertOk()
            ->assertJsonPath('id', $courier->id)
            ->assertJsonPath('name', 'Budi')
            ->assertJsonPath('level', 3)
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'phone',
                'level',
                'created_at',
                'updated_at',
            ]);
    }

    public function test_show_returns_404_for_a_missing_courier(): void
    {
        $this->getJson('/api/couriers/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found']);
    }

    // ---------- store ----------

    public function test_store_saves_a_courier(): void
    {
        $payload = $this->validPayload();

        $this->postJson('/api/couriers', $payload)
            ->assertCreated()
            ->assertJsonPath('name', 'Budi Agung')
            ->assertJsonPath('email', 'budi@example.com');

        $this->assertDatabaseHas('couriers', $payload);
        $this->assertDatabaseCount('couriers', 1);
    }

    public function test_store_requires_all_fields(): void
    {
        $this->postJson('/api/couriers', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'email', 'phone', 'level']);

        $this->assertDatabaseCount('couriers', 0);
    }

    public function test_store_rejects_an_invalid_email(): void
    {
        $this->postJson('/api/couriers', $this->validPayload(['email' => 'not-an-email']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('couriers', 0);
    }

    public function test_store_rejects_a_level_outside_1_to_5(): void
    {
        foreach ([0, 6] as $level) {
            $this->postJson('/api/couriers', $this->validPayload(['level' => $level]))
                ->assertStatus(422)
                ->assertJsonValidationErrors(['level']);
        }

        $this->assertDatabaseCount('couriers', 0);
    }

    public function test_store_rejects_a_duplicate_email(): void
    {
        $this->makeCourier(['email' => 'budi@example.com']);

        $this->postJson('/api/couriers', $this->validPayload(['phone' => '08999999999']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);

        $this->assertDatabaseCount('couriers', 1);
    }

    public function test_store_rejects_a_duplicate_phone(): void
    {
        $this->makeCourier(['phone' => '08123456789']);

        $this->postJson('/api/couriers', $this->validPayload(['email' => 'other@example.com']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);

        $this->assertDatabaseCount('couriers', 1);
    }

    // ---------- update ----------

    public function test_update_saves_the_new_values(): void
    {
        $courier = $this->makeCourier(['name' => 'Old Name', 'level' => 1]);

        $payload = $this->validPayload(['name' => 'New Name', 'level' => 4]);

        $this->patchJson("/api/couriers/{$courier->id}", $payload)
            ->assertOk()
            ->assertJsonPath('name', 'New Name')
            ->assertJsonPath('level', 4);

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'name' => 'New Name', 'level' => 4]);
        $this->assertDatabaseMissing('couriers', ['id' => $courier->id, 'name' => 'Old Name']);
    }

    public function test_update_allows_keeping_its_own_email_and_phone(): void
    {
        $courier = $this->makeCourier([
            'email' => 'budi@example.com',
            'phone' => '08123456789',
        ]);

        // same email + phone, only the name changes
        $this->patchJson("/api/couriers/{$courier->id}", $this->validPayload(['name' => 'Changed']))
            ->assertOk();

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'name' => 'Changed']);
    }

    public function test_update_rejects_another_couriers_email_and_phone(): void
    {
        $this->makeCourier(['email' => 'taken@example.com', 'phone' => '08111111111']);
        $courier = $this->makeCourier();

        $this->patchJson("/api/couriers/{$courier->id}", $this->validPayload([
            'email' => 'taken@example.com',
            'phone' => '08111111111',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_update_validates_the_input(): void
    {
        $courier = $this->makeCourier(['name' => 'Original']);

        $this->patchJson("/api/couriers/{$courier->id}", $this->validPayload(['level' => 9]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['level']);

        $this->assertDatabaseHas('couriers', ['id' => $courier->id, 'name' => 'Original']);
    }

    public function test_update_returns_404_for_a_missing_courier(): void
    {
        $this->patchJson('/api/couriers/999', $this->validPayload())
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found']);
    }

    public function test_deletes_a_courier(): void
    {
        $courier = $this->makeCourier();

        $this->deleteJson("/api/couriers/{$courier->id}")->assertOk();

        $this->assertDatabaseMissing('couriers', ['id' => $courier->id]);
    }

    public function test_deleting_a_missing_courier(): void
    {
        $courier = $this->makeCourier();

        $this->deleteJson('/api/couriers/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Resource not found']);

        $this->assertDatabaseHas('couriers', ['id' => $courier->id]);
    }
}
