# Laravel Inventory Stock Reservation

A lightweight Laravel service for managing inventory reservations safely.

It uses database transactions and pessimistic row-level locking to prevent multiple concurrent requests from reserving more stock than is available.

## Features

- Reserve available inventory.
- Prevent reservations when stock is insufficient.
- Confirm an existing reservation.
- Release reserved stock.
- Prevent releasing or confirming the same reservation more than once.
- Use database transactions for consistent stock updates.

## Requirements

- PHP 8.3 or later
- Laravel 13.x
- MySQL or PostgreSQL recommended for concurrent reservation workloads.

## Installation

Copy the files into their corresponding directories.

Run the migration:

```bash
php artisan migrate
```

## Usage

Create an inventory item:

```php
use Illuminate\Support\Facades\DB;

$itemId = DB::table('inventory_items')->insertGetId([
    'sku' => 'SHOE-001',
    'available_quantity' => 10,
    'created_at' => now(),
    'updated_at' => now(),
]);
```

### Reserve stock

```php
use App\Services\InventoryReservationService;

$reservationId = app(InventoryReservationService::class)
    ->reserve($itemId, 2);
```

The available quantity is reduced by two.

### Confirm a reservation

```php
app(InventoryReservationService::class)
    ->confirm($reservationId);
```

Confirmation keeps the stock deducted and changes the reservation status to `confirmed`.

### Release a reservation

```php
app(InventoryReservationService::class)
    ->release($reservationId);
```

Release returns the reserved quantity to available inventory and changes the reservation status to `released`.

## Error Handling

Insufficient stock throws:

```php
App\Exceptions\InsufficientStockException
```

Attempting to confirm or release a reservation that is no longer reserved throws:

```php
App\Exceptions\InvalidReservationStateException
```

Handle these exceptions in your controller or application layer.

## Running Tests

```bash
php artisan test --filter=InventoryReservationTest
```

## Important Notes

- The reservation service does not manage payment processing or order creation.
- Reservations do not expire automatically.
- A confirmed reservation keeps stock deducted. Any later return or restocking process should be handled separately.
- Row-level locking requires a database engine that supports the relevant locking behavior.
- SQLite tests can verify basic functionality, but they do not prove production concurrency behavior.
- Test concurrent reservation scenarios using the same database engine used in production.

## License

MIT
