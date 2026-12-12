<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\Supplier;
use App\StockTransactionType;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class StockMovementService
{
    /**
     * Atomically record an inbound stock movement and increase product stock.
     *
     * @param  array{
     *     product_id: int|string,
     *     supplier_id: int|string,
     *     quantity: int|string,
     *     reference_number?: ?string,
     *     transaction_date: string|\DateTimeInterface,
     *     notes?: ?string,
     *     corrected_transaction_id?: int|string|null,
     * }  $data
     */
    public function recordStockIn(array $data): StockTransaction
    {
        return $this->recordMovement(StockTransactionType::StockIn, $data);
    }

    /**
     * Atomically record an outbound stock movement and decrease product stock.
     *
     * @param  array{
     *     product_id: int|string,
     *     quantity: int|string,
     *     reference_number?: ?string,
     *     transaction_date: string|\DateTimeInterface,
     *     notes?: ?string,
     *     corrected_transaction_id?: int|string|null,
     * }  $data
     */
    public function recordStockOut(array $data): StockTransaction
    {
        return $this->recordMovement(StockTransactionType::StockOut, $data);
    }

    /**
     * Execute a stock movement inside an atomic database transaction with row-level locking.
     *
     * @param  array{
     *     product_id: int|string,
     *     supplier_id?: int|string|null,
     *     quantity: int|string,
     *     reference_number?: ?string,
     *     transaction_date: string|\DateTimeInterface,
     *     notes?: ?string,
     *     corrected_transaction_id?: int|string|null,
     * }  $data
     */
    private function recordMovement(StockTransactionType $type, array $data): StockTransaction
    {
        $quantity = (int) $data['quantity'];

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Movement quantity must be greater than zero.');
        }

        $productId = (int) $data['product_id'];
        $transactionDate = $data['transaction_date'] instanceof \DateTimeInterface
            ? CarbonImmutable::instance($data['transaction_date'])
            : CarbonImmutable::parse((string) $data['transaction_date']);

        return DB::transaction(function () use ($type, $data, $productId, $quantity, $transactionDate): StockTransaction {
            $product = Product::query()
                ->whereKey($productId)
                ->lockForUpdate()
                ->first();

            if (! $product instanceof Product) {
                throw ValidationException::withMessages([
                    'product_id' => 'The selected product could not be found or has been archived.',
                ]);
            }

            if ($type === StockTransactionType::StockIn && isset($data['supplier_id'])) {
                $supplierExists = Supplier::query()
                    ->whereKey((int) $data['supplier_id'])
                    ->exists();

                if (! $supplierExists) {
                    throw ValidationException::withMessages([
                        'supplier_id' => 'The selected supplier could not be found or has been archived.',
                    ]);
                }
            }

            $currentQuantity = (int) $product->quantity;

            if ($type === StockTransactionType::StockOut && $quantity > $currentQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Insufficient stock available for \"{$product->name}\". Requested {$quantity}, available {$currentQuantity}.",
                ]);
            }

            $newQuantity = $type === StockTransactionType::StockIn
                ? $currentQuantity + $quantity
                : $currentQuantity - $quantity;

            if ($newQuantity < 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stock operation rejected because it would result in negative inventory.',
                ]);
            }

            $product->forceFill(['quantity' => $newQuantity])->save();

            return StockTransaction::query()->create([
                'product_id' => $product->id,
                'supplier_id' => $type === StockTransactionType::StockIn && isset($data['supplier_id'])
                    ? (int) $data['supplier_id']
                    : null,
                'corrected_transaction_id' => isset($data['corrected_transaction_id']) && $data['corrected_transaction_id'] !== ''
                    ? (int) $data['corrected_transaction_id']
                    : null,
                'type' => $type,
                'quantity' => $quantity,
                'reference_number' => $data['reference_number'] ?? null,
                'transaction_date' => $transactionDate,
                'notes' => $data['notes'] ?? null,
            ]);
        });
    }
}
