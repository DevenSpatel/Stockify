<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\StockMovementService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

abstract class StockMovementController extends Controller
{
    public function __construct(
        protected readonly StockMovementService $stockMovementService,
    ) {}

    /**
     * Build shared product selection and compensating-movement metadata for movement forms.
     *
     * @return array{
     *     products: Collection<int, Product>,
     *     selectedProductId: ?int,
     *     correctingTransaction: ?StockTransaction,
     *     submissionToken: string,
     *     defaultTransactionDate: string,
     *     defaultReferenceNumber: ?string,
     *     defaultNotes: ?string,
     * }
     */
    protected function buildMovementFormData(Request $request): array
    {
        $products = Product::query()
            ->with('supplier:id,name,deleted_at')
            ->orderBy('name')
            ->get(['id', 'supplier_id', 'name', 'sku', 'quantity']);

        $rawProductId = $request->query('product_id');
        $selectedProductId = is_numeric($rawProductId) && (int) $rawProductId > 0
            ? (int) $rawProductId
            : null;

        $correctingTransaction = null;
        $rawCorrectingId = $request->query('correcting');

        if (is_numeric($rawCorrectingId) && (int) $rawCorrectingId > 0) {
            $correctingTransaction = StockTransaction::query()
                ->with('product:id,name,sku,deleted_at')
                ->find((int) $rawCorrectingId);

            if ($correctingTransaction instanceof StockTransaction && $selectedProductId === null) {
                $selectedProductId = $correctingTransaction->product_id;
            }
        }

        $defaultReferenceNumber = $correctingTransaction instanceof StockTransaction
            ? 'CORR-TXN-'.$correctingTransaction->id
            : null;

        $defaultNotes = $correctingTransaction instanceof StockTransaction
            ? sprintf(
                'Compensating movement for transaction #%d (%s of %d): ',
                $correctingTransaction->id,
                $correctingTransaction->type->label(),
                $correctingTransaction->quantity
            )
            : null;

        return [
            'products' => $products,
            'selectedProductId' => $selectedProductId,
            'correctingTransaction' => $correctingTransaction,
            'submissionToken' => (string) Str::uuid(),
            'defaultTransactionDate' => now()->format('Y-m-d\TH:i'),
            'defaultReferenceNumber' => $defaultReferenceNumber,
            'defaultNotes' => $defaultNotes,
        ];
    }

    /**
     * Execute a stock movement safely with duplicate-submission protection and safe error handling.
     *
     * @param  callable(): StockTransaction  $operation
     */
    protected function executeMovementSubmission(
        Request $request,
        callable $operation,
        string $verb,
    ): RedirectResponse {
        $cacheKey = $this->resolveSubmissionCacheKey($request);

        if ($cacheKey !== null && ! Cache::add($cacheKey, true, 300)) {
            return redirect()
                ->back()
                ->with('error', 'This stock movement submission was already processed. Please review the transaction history before submitting again.');
        }

        try {
            $transaction = $operation();
            $transaction->load('product:id,name,sku,quantity');
        } catch (ValidationException $exception) {
            if ($cacheKey !== null) {
                Cache::forget($cacheKey);
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($cacheKey !== null) {
                Cache::forget($cacheKey);
            }

            report($exception);

            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Unable to record the stock movement. No inventory changes were saved.');
        }

        $product = $transaction->product;
        $directionPrefix = $transaction->type->value === 'stock_in' ? '+' : '-';

        return redirect()
            ->route('stock-transactions.index')
            ->with(
                'status',
                sprintf(
                    '%s recorded (#%d): %s%d units for "%s" (%s). Current available stock: %d.',
                    $verb,
                    $transaction->id,
                    $directionPrefix,
                    $transaction->quantity,
                    $product->name,
                    $product->sku,
                    $product->quantity
                )
            );
    }

    /**
     * Resolve an idempotency cache key when a form submission token is supplied.
     */
    private function resolveSubmissionCacheKey(Request $request): ?string
    {
        $token = $request->input('_submission_token');

        if (! is_string($token) || trim($token) === '') {
            return null;
        }

        $userId = (int) ($request->user()?->id ?? 0);

        return 'stock_submission:'.$userId.':'.sha1(trim($token));
    }
}
