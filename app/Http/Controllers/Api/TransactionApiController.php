<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionApiController extends Controller
{
    private const PAYMENT_STATUSES = ['paid', 'unpaid', 'partial'];

    public function index(): JsonResponse
    {
        try {
            $transactions = Sale::with(['customer', 'items.product'])->latest()->paginate(15);
            
            return response()->json([
                'success' => true,
                'message' => 'Transactions retrieved successfully',
                'data' => $transactions,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving transactions: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $this->validateTransactionPayload($request);

            DB::beginTransaction();

            try {
                $requestedByProduct = collect($validated['items'])
                    ->groupBy('product_id')
                    ->map(fn ($items) => (int) collect($items)->sum('quantity'));

                $products = Product::whereIn('id', $requestedByProduct->keys())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($requestedByProduct as $productId => $requestedQty) {
                    $product = $products->get($productId);

                    if (! $product || $product->stock < $requestedQty) {
                        $productName = $product?->name ?? 'Produk';
                        $remaining = $product?->stock ?? 0;

                        throw ValidationException::withMessages([
                            'items' => ["Stok {$productName} tidak mencukupi. Tersedia: {$remaining}."]
                        ]);
                    }
                }

                foreach ($requestedByProduct as $productId => $requestedQty) {
                    $product = $products->get($productId);
                    $product->decrement('stock', $requestedQty);
                }

                $totalAmount = collect($validated['items'])->sum(function ($item) {
                    $price = (float) optional($products->get($item['product_id']))->price;

                    return $item['quantity'] * $price;
                });

                $sale = Sale::create([
                    'invoice_number' => 'INV-' . now()->format('YmdHis'),
                    'customer_id' => $validated['customer_id'],
                    'sale_date' => $validated['sale_date'],
                    'total_amount' => $totalAmount,
                    'payment_status' => $validated['payment_status'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                foreach ($validated['items'] as $item) {
                    $product = $products->get($item['product_id']);

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $product->price,
                        'subtotal' => $item['quantity'] * $product->price,
                    ]);
                }

                DB::commit();

                $sale = $sale->load(['customer', 'items.product']);

                return response()->json([
                    'success' => true,
                    'message' => 'Transaction created successfully',
                    'data' => $sale,
                ], 201);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating transaction: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function update(Request $request, Sale $transaction): JsonResponse
    {
        try {
            $validated = $this->validateTransactionPayload($request);

            DB::beginTransaction();

            try {
                $transaction->load('items');

                $existingByProduct = $transaction->items
                    ->groupBy('product_id')
                    ->map(fn ($items) => (int) $items->sum('quantity'));

                $requestedByProduct = collect($validated['items'])
                    ->groupBy('product_id')
                    ->map(fn ($items) => (int) collect($items)->sum('quantity'));

                $affectedProductIds = $existingByProduct->keys()
                    ->merge($requestedByProduct->keys())
                    ->unique()
                    ->values();

                $products = Product::whereIn('id', $affectedProductIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($affectedProductIds as $productId) {
                    $product = $products->get($productId);

                    if (! $product) {
                        throw ValidationException::withMessages([
                            'items' => ['Produk tidak ditemukan.'],
                        ]);
                    }

                    $existingQty = (int) ($existingByProduct->get($productId) ?? 0);
                    $requestedQty = (int) ($requestedByProduct->get($productId) ?? 0);
                    $availableQty = (int) $product->stock + $existingQty;

                    if ($requestedQty > $availableQty) {
                        throw ValidationException::withMessages([
                            'items' => ["Stok {$product->name} tidak mencukupi. Tersedia: {$availableQty}."],
                        ]);
                    }
                }

                foreach ($affectedProductIds as $productId) {
                    $product = $products->get($productId);
                    $existingQty = (int) ($existingByProduct->get($productId) ?? 0);
                    $requestedQty = (int) ($requestedByProduct->get($productId) ?? 0);

                    $product->stock = (int) $product->stock + $existingQty - $requestedQty;
                    $product->save();
                }

                $totalAmount = collect($validated['items'])->sum(function ($item) {
                    $price = (float) optional($products->get($item['product_id']))->price;

                    return $item['quantity'] * $price;
                });

                $transaction->update([
                    'customer_id' => $validated['customer_id'],
                    'sale_date' => $validated['sale_date'],
                    'total_amount' => $totalAmount,
                    'payment_status' => $validated['payment_status'],
                    'notes' => $validated['notes'] ?? null,
                ]);

                $transaction->items()->delete();

                foreach ($validated['items'] as $item) {
                    $product = $products->get($item['product_id']);

                    SaleItem::create([
                        'sale_id' => $transaction->id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'price' => $product->price,
                        'subtotal' => $item['quantity'] * $product->price,
                    ]);
                }

                DB::commit();

                $transaction = $transaction->load(['customer', 'items.product']);

                return response()->json([
                    'success' => true,
                    'message' => 'Transaction updated successfully',
                    'data' => $transaction,
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating transaction: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function show(Sale $transaction): JsonResponse
    {
        try {
            $transaction = $transaction->load(['customer', 'items.product']);

            return response()->json([
                'success' => true,
                'message' => 'Transaction retrieved successfully',
                'data' => $transaction,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving transaction: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(Sale $transaction): JsonResponse
    {
        try {
            DB::beginTransaction();

            try {
                $transaction->load('items');

                $returnedByProduct = $transaction->items
                    ->groupBy('product_id')
                    ->map(fn ($items) => (int) $items->sum('quantity'));

                $products = Product::whereIn('id', $returnedByProduct->keys())
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($returnedByProduct as $productId => $returnedQty) {
                    $product = $products->get($productId);
                    if ($product) {
                        $product->increment('stock', $returnedQty);
                    }
                }

                $transaction->delete();

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Transaction deleted successfully',
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting transaction: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function validateTransactionPayload(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'sale_date' => ['required', 'date'],
            'payment_status' => ['required', 'in:' . implode(',', self::PAYMENT_STATUSES)],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
    }
}
