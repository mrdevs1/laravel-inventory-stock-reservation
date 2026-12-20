
<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidReservationStateException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InventoryReservationService
{
    public function reserve(int $inventoryItemId, int $quantity): int
    {
        if ($quantity < 1) {
            throw new RuntimeException(
                'Reservation quantity must be greater than zero.'
            );
        }

        return DB::transaction(function () use ($inventoryItemId, $quantity) {
            $item = DB::table('inventory_items')
                ->where('id', $inventoryItemId)
                ->lockForUpdate()
                ->first();

            if (! $item) {
                throw new RuntimeException('Inventory item not found.');
            }

            if ($item->available_quantity < $quantity) {
                throw new InsufficientStockException();
            }

            DB::table('inventory_items')
                ->where('id', $inventoryItemId)
                ->decrement('available_quantity', $quantity);

            return DB::table('stock_reservations')->insertGetId([
                'inventory_item_id' => $inventoryItemId,
                'quantity' => $quantity,
                'status' => 'reserved',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, attempts: 3);
    }

    public function confirm(int $reservationId): void
    {
        DB::transaction(function () use ($reservationId) {
            $reservation = DB::table('stock_reservations')
                ->where('id', $reservationId)
                ->lockForUpdate()
                ->first();

            if (! $reservation) {
                throw new RuntimeException('Reservation not found.');
            }

            if ($reservation->status !== 'reserved') {
                throw new InvalidReservationStateException(
                    $reservation->status
                );
            }

            DB::table('stock_reservations')
                ->where('id', $reservationId)
                ->update([
                    'status' => 'confirmed',
                    'updated_at' => now(),
                ]);
        }, attempts: 3);
    }

    public function release(int $reservationId): void
    {
        DB::transaction(function () use ($reservationId) {
            $reservation = DB::table('stock_reservations')
                ->where('id', $reservationId)
                ->lockForUpdate()
                ->first();

            if (! $reservation) {
                throw new RuntimeException('Reservation not found.');
            }

            if ($reservation->status !== 'reserved') {
                throw new InvalidReservationStateException(
                    $reservation->status
                );
            }

            $item = DB::table('inventory_items')
                ->where('id', $reservation->inventory_item_id)
                ->lockForUpdate()
                ->first();

            if (! $item) {
                throw new RuntimeException('Inventory item not found.');
            }

            DB::table('inventory_items')
                ->where('id', $item->id)
                ->increment('available_quantity', $reservation->quantity);

            DB::table('stock_reservations')
                ->where('id', $reservationId)
                ->update([
                    'status' => 'released',
                    'updated_at' => now(),
                ]);
        }, attempts: 3);
    }
}
