<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Courier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CourierControllerTest extends TestCase
{
    use RefreshDatabase;

    // Index

    public function test_couriers_are_paginated_by_default(): void
    {
        Courier::factory()->count(16)->create();

        $this->getJson('/api/couriers')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('current_page', 1)
            ->assertJsonPath('per_page', 15)
            ->assertJsonPath('total', 16)
            ->assertJsonPath('last_page', 2);

        $this->getJson('/api/couriers?page=2')
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonCount(1, 'data');
    }

    public function test_paginated_couriers_are_sorted_by_name_by_default(): void
    {
        $zaki = Courier::factory()->create(['name' => 'Zaki']);
        $ahmad = Courier::factory()->create(['name' => 'Ahmad']);
        $budi = Courier::factory()->create(['name' => 'Budi']);

        $this->getJson('/api/couriers')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $ahmad->id)
            ->assertJsonPath('data.1.id', $budi->id)
            ->assertJsonPath('data.2.id', $zaki->id);

        $this->getJson('/api/couriers?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('per_page', 2)
            ->assertJsonPath('current_page', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $zaki->id);
    }

    public function test_couriers_can_be_sorted_by_registration_date(): void
    {
        $oldest = Courier::factory()->create([
            'name' => 'Ahmad',
            'created_at' => '2025-01-01 08:00:00',
        ]);

        $newest = Courier::factory()->create([
            'name' => 'Budi',
            'created_at' => '2025-01-03 08:00:00',
        ]);

        $middle = Courier::factory()->create([
            'name' => 'Zaki',
            'created_at' => '2025-01-02 08:00:00',
        ]);

        $this->getJson('/api/couriers?sort=created_at&direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $oldest->id)
            ->assertJsonPath('data.1.id', $middle->id)
            ->assertJsonPath('data.2.id', $newest->id);

        $this->getJson('/api/couriers?sort=created_at&direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newest->id)
            ->assertJsonPath('data.1.id', $middle->id)
            ->assertJsonPath('data.2.id', $oldest->id);
    }

    public function test_search_matches_all_keywords_even_when_not_contiguous(): void
    {
        $match = Courier::factory()->create([
            'name' => 'Budiono Hadi Agung',
        ]);

        Courier::factory()->create(['name' => 'Budi Santoso']);
        Courier::factory()->create(['name' => 'Ahmad Agung']);
        Courier::factory()->create(['name' => 'Rizky Pratama']);

        $this->getJson('/api/couriers?search=budi+agung')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $match->id);
    }

    public function test_couriers_can_be_filtered_by_multiple_levels(): void
    {
        Courier::factory()->create([
            'name' => 'Andi',
            'level' => 1,
        ]);

        $levelTwo = Courier::factory()->create([
            'name' => 'Budi',
            'level' => 2,
        ]);

        $levelThree = Courier::factory()->create([
            'name' => 'Candra',
            'level' => 3,
        ]);

        Courier::factory()->create([
            'name' => 'Dedi',
            'level' => 4,
        ]);

        Courier::factory()->create([
            'name' => 'Eko',
            'level' => 5,
        ]);

        $this->getJson('/api/couriers?level=2,3')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.id', $levelTwo->id)
            ->assertJsonPath('data.1.id', $levelThree->id);
    }

    public function test_search_level_sort_and_pagination_can_be_combined(): void
    {
        $first = Courier::factory()->create([
            'name' => 'Budiono Hadi Agung',
            'level' => 2,
            'created_at' => '2025-01-01 08:00:00',
        ]);

        $second = Courier::factory()->create([
            'name' => 'Budi Setia Agung',
            'level' => 3,
            'created_at' => '2025-01-02 08:00:00',
        ]);

        Courier::factory()->create([
            'name' => 'Budi Agung',
            'level' => 1,
        ]);

        Courier::factory()->create([
            'name' => 'Budi Santoso',
            'level' => 2,
        ]);

        $url = '/api/couriers?search=budi+agung'
            . '&level=2,3'
            . '&sort=created_at'
            . '&direction=desc'
            . '&per_page=1';

        $response = $this->getJson($url)
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id);

        $nextPageUrl = $response->json('next_page_url');

        $this->assertIsString($nextPageUrl);

        $this->getJson($nextPageUrl)
            ->assertOk()
            ->assertJsonPath('current_page', 2)
            ->assertJsonPath('total', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first->id);
    }

    public function test_index_returns_an_empty_paginated_result_when_no_couriers_match(): void
    {
        Courier::factory()->create(['name' => 'Budi']);

        $this->getJson('/api/couriers?search=Zaki')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('total', 0);
    }

    public function test_index_rejects_invalid_query_parameters(): void
    {
        $url = '/api/couriers?sort=unknown'
            . '&direction=invalid'
            . '&level=2,6'
            . '&per_page=101'
            . '&page=0';

        $this->getJson($url)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'sort',
                'direction',
                'level.1',
                'per_page',
                'page',
            ]);
    }

    // Store

    public function test_a_courier_can_be_created_and_persisted(): void
    {
        $payload = $this->validPayload();

        $response = $this->postJson('/api/couriers', $payload)
            ->assertCreated()
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'phone',
                'address',
                'level',
                'created_at',
                'updated_at',
            ])
            ->assertJson($payload);

        $this->assertDatabaseHas('couriers', [
            'id' => $response->json('id'),
            ...$payload,
        ]);

        $this->assertDatabaseCount('couriers', 1);
    }

    public function test_a_courier_can_be_created_without_optional_fields(): void
    {
        $payload = [
            'name' => 'Budi',
            'phone' => '+6281234567890',
            'level' => 1,
        ];

        $response = $this->postJson('/api/couriers', $payload)
            ->assertCreated()
            ->assertJson($payload);

        $this->assertDatabaseHas('couriers', [
            'id' => $response->json('id'),
            ...$payload,
            'email' => null,
            'address' => null,
        ]);
    }

    public function test_required_fields_must_be_provided(): void
    {
        $this->postJson('/api/couriers', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'name',
                'phone',
                'level',
            ]);

        $this->assertDatabaseCount('couriers', 0);
    }

    #[DataProvider('invalidStoreFieldValues')]
    public function test_invalid_courier_data_is_not_persisted(
        string $field,
        mixed $value
    ): void {
        $payload = array_replace($this->validPayload(), [
            $field => $value,
        ]);

        $this->postJson('/api/couriers', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('couriers', 0);
    }

    public static function invalidStoreFieldValues(): array
    {
        return [
            'name must be a string' => [
                'name',
                ['Budi'],
            ],
            'name exceeds maximum length' => [
                'name',
                str_repeat('a', 256),
            ],
            'email has invalid format' => [
                'email',
                'not-an-email',
            ],
            'phone has invalid format' => [
                'phone',
                '123abc',
            ],
            'phone must be a string' => [
                'phone',
                81234567890,
            ],
            'address exceeds maximum length' => [
                'address',
                str_repeat('a', 1001),
            ],
            'level must be an integer' => [
                'level',
                2.5,
            ],
            'level below range' => [
                'level',
                0,
            ],
            'level above range' => [
                'level',
                6,
            ],
        ];
    }

    public function test_email_must_be_unique(): void
    {
        $existing = Courier::factory()->create([
            'email' => 'budi@example.com',
        ]);

        $payload = array_replace($this->validPayload(), [
            'email' => $existing->email,
        ]);

        $this->postJson('/api/couriers', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseCount('couriers', 1);
    }

    // Show

    public function test_a_courier_can_be_retrieved_with_all_attributes(): void
    {
        $courier = Courier::factory()->create();

        $this->getJson("/api/couriers/{$courier->id}")
            ->assertOk()
            ->assertJsonStructure([
                'id',
                'name',
                'email',
                'phone',
                'address',
                'level',
                'created_at',
                'updated_at',
            ])
            ->assertExactJson($courier->fresh()->toArray());
    }

    public function test_a_nonexistent_courier_returns_not_found(): void
    {
        $this->getJson('/api/couriers/999999')
            ->assertNotFound();
    }

    // Update

    public function test_a_courier_can_be_updated_and_changes_are_persisted(): void
    {
        $courier = Courier::factory()->create();

        $payload = [
            'name' => 'Budi Santoso',
            'email' => 'budi.updated@example.com',
            'phone' => '+6281234567891',
            'address' => 'Jl. Diponegoro, Yogyakarta',
            'level' => 4,
        ];

        $this->putJson("/api/couriers/{$courier->id}", $payload)
            ->assertOk()
            ->assertJsonPath('id', $courier->id)
            ->assertJson($payload);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            ...$payload,
        ]);

        $this->assertDatabaseCount('couriers', 1);
    }

    public function test_partial_updates_do_not_change_omitted_fields(): void
    {
        $courier = Courier::factory()->create([
            'level' => 1,
        ]);

        $this->patchJson("/api/couriers/{$courier->id}", [
            'level' => 5,
        ])
            ->assertOk()
            ->assertJsonPath('level', 5);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => $courier->name,
            'email' => $courier->email,
            'phone' => $courier->phone,
            'address' => $courier->address,
            'level' => 5,
        ]);
    }

    public function test_a_courier_can_keep_its_current_email(): void
    {
        $courier = Courier::factory()->create([
            'email' => 'budi@example.com',
        ]);

        $this->patchJson("/api/couriers/{$courier->id}", [
            'name' => 'Budi Updated',
            'email' => $courier->email,
        ])
            ->assertOk()
            ->assertJsonPath('email', $courier->email);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'name' => 'Budi Updated',
            'email' => $courier->email,
        ]);
    }

    public function test_a_courier_cannot_use_another_couriers_email(): void
    {
        $courier = Courier::factory()->create([
            'email' => 'budi@example.com',
        ]);

        $another = Courier::factory()->create([
            'email' => 'andi@example.com',
        ]);

        $this->patchJson("/api/couriers/{$courier->id}", [
            'email' => $another->email,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'email' => 'budi@example.com',
        ]);
    }

    public function test_optional_fields_can_be_cleared(): void
    {
        $courier = Courier::factory()->create();

        $this->patchJson("/api/couriers/{$courier->id}", [
            'email' => null,
            'address' => null,
        ])
            ->assertOk()
            ->assertJsonPath('email', null)
            ->assertJsonPath('address', null);

        $this->assertDatabaseHas('couriers', [
            'id' => $courier->id,
            'email' => null,
            'address' => null,
        ]);
    }

    #[DataProvider('invalidUpdateFieldValues')]
    public function test_invalid_updates_do_not_change_the_database(
        string $field,
        mixed $value
    ): void {
        $courier = Courier::factory()->create();

        $original = $courier->fresh()->getRawOriginal();

        $this->patchJson("/api/couriers/{$courier->id}", [
            $field => $value,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->assertSame(
            $original,
            $courier->fresh()->getRawOriginal()
        );
    }

    public static function invalidUpdateFieldValues(): array
    {
        return [
            'name cannot be null' => [
                'name',
                null,
            ],
            'name must be a string' => [
                'name',
                ['Budi'],
            ],
            'name exceeds maximum length' => [
                'name',
                str_repeat('a', 256),
            ],
            'email has invalid format' => [
                'email',
                'not-an-email',
            ],
            'phone cannot be null' => [
                'phone',
                null,
            ],
            'phone has invalid format' => [
                'phone',
                '123abc',
            ],
            'address exceeds maximum length' => [
                'address',
                str_repeat('a', 1001),
            ],
            'level cannot be null' => [
                'level',
                null,
            ],
            'level must be an integer' => [
                'level',
                2.5,
            ],
            'level below range' => [
                'level',
                0,
            ],
            'level above range' => [
                'level',
                6,
            ],
        ];
    }

    public function test_updating_a_nonexistent_courier_returns_not_found(): void
    {
        $this->patchJson('/api/couriers/999999', [
            'level' => 2,
        ])->assertNotFound();
    }

    // Destroy

    public function test_a_courier_can_be_deleted_from_the_database(): void
    {
        $courier = Courier::factory()->create();
        $another = Courier::factory()->create();

        $this->deleteJson("/api/couriers/{$courier->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('couriers', [
            'id' => $courier->id,
        ]);

        $this->assertDatabaseHas('couriers', [
            'id' => $another->id,
        ]);

        $this->assertDatabaseCount('couriers', 1);

        $this->getJson("/api/couriers/{$courier->id}")
            ->assertNotFound();
    }

    public function test_deleting_a_nonexistent_courier_returns_not_found(): void
    {
        $this->deleteJson('/api/couriers/999999')
            ->assertNotFound();
    }

    // Helpers

    private function validPayload(): array
    {
        return [
            'name' => 'Budiono Hadi Agung',
            'email' => 'budi@example.com',
            'phone' => '+6281234567890',
            'address' => 'Jl. Malioboro, Yogyakarta',
            'level' => 2,
        ];
    }
}
