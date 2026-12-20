
<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidReservationStateException;
use App\Services\InventoryReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InventoryReservationTest extends TestCase
{
    use RefreshDatabase;

    private InventoryReservationService $service;

    private int $itemId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(InventoryReservationService::class);

        $this->itemId = DB::table('inventory_items')->insertGetId([
            'sku' => 'TEST-SHOE-001',
            'available_quantity' => 10,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_it_reserves_available_stock(): void
    {
        $reservationId = $this->service->reserve($this->itemId, 3);

        $this->assertDatabaseHas('inventory_items', [
            'id' => $this->itemId,
            'available_quantity' => 7,
        ]);

        $this->assertDatabaseHas('stock_reservations', [
            'id' => $reservationId,
            'inventory_item_id' => $this->itemId,
            'quantity' => 3,
            'status' => 'reserved',
        ]);
    }

    public function test_it_rejects_a_reservation_when_stock_is_insufficient(): void
    {
        $this->expectException(InsufficientStockException::class);

        try {
            $this->service->reserve($this->itemId, 11);
        } finally {
            $this->assertDatabaseHas('inventory_items', [
                'id' => $this->itemId,
                'available_quantity' => 10,
            ]);
        }
    }

    public function test_it_releases_reserved_stock(): void
    {
        $reservationId = $this->service->reserve($this->itemId, 4);

        $this->service->release($reservationId);

        $this->assertDatabaseHas('inventory_items', [
            'id' => $this->itemId,
            'available_quantity' => 10,
        ]);

        $this->assertDatabaseHas('stock_reservations', [
            'id' => $reservationId,
            'status' => 'released',
        ]);
    }

    public function test_it_does_not_release_the_same_reservation_twice(): void
    {
        $reservationId = $this->service->reserve($this->itemId, 4);

        $this->service->release($reservationId);

        try {
            $this->service->release($reservationId);

            $this->fail('Expected an invalid reservation state exception.');
        } catch (InvalidReservationStateException) {
            $this->assertDatabaseHas('inventory_items', [
                'id' => $this->itemId,
                'available_quantity' => 10,
            ]);
        }
    }

    public function test_it_confirms_a_reservation_without_restoring_stock(): void
    {
        $reservationId = $this->service->reserve($this->itemId, 2);

        $this->service->confirm($reservationId);

        $this->assertDatabaseHas('inventory_items', [
            'id' => $this->itemId,
            'available_quantity' => 8,
        ]);

        $this->assertDatabaseHas('stock_reservations', [
            'id' => $reservationId,
            'status' => 'confirmed',
        ]);
    }

    public function test_it_cannot_release_a_confirmed_reservation(): void
    {
        $reservationId = $this->service->reserve($this->itemId, 2);

        $this->service->confirm($reservationId);

        $this->expectException(InvalidReservationStateException::class);

        $this->service->release($reservationId);
    }
}
