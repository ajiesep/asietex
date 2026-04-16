<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransactionController extends Controller
{
    private const PAYMENT_STATUSES = ['paid', 'unpaid', 'partial'];

    public function index(): View
    {
        $sales = Sale::with('customer')->latest()->paginate(10);

        return view('transactions.index', compact('sales'));
    }

    public function create(): View
    {
        return view('transactions.create', [
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateTransactionRequest($request);

        $sale = DB::transaction(function () use ($data) {
            $requestedByProduct = collect($data['items'])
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

            $totalAmount = collect($data['items'])->sum(function ($item) {
                $price = (float) optional($products->get($item['product_id']))->price;

                return $item['quantity'] * $price;
            });

            $sale = Sale::create([
                'invoice_number' => 'INV-' . now()->format('YmdHis'),
                'customer_id' => $data['customer_id'],
                'sale_date' => $data['sale_date'],
                'total_amount' => $totalAmount,
                'payment_status' => $data['payment_status'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                    'subtotal' => $item['quantity'] * $product->price,
                ]);
            }

            return $sale;
        });

        return redirect()->route('transactions.show', $sale)->with('success', 'Transaksi berhasil dibuat.');
    }

    public function edit(Sale $transaction): View
    {
        $transaction->load('items');

        $editableStocks = Product::query()
            ->get()
            ->mapWithKeys(function (Product $product) use ($transaction) {
                $currentQty = (int) $transaction->items
                    ->where('product_id', $product->id)
                    ->sum('quantity');

                return [$product->id => (int) $product->stock + $currentQty];
            });

        return view('transactions.edit', [
            'sale' => $transaction,
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::orderBy('name')->get(),
            'editableStocks' => $editableStocks,
        ]);
    }

    public function update(Request $request, Sale $transaction): RedirectResponse
    {
        $data = $this->validateTransactionRequest($request);

        DB::transaction(function () use ($data, $transaction) {
            $transaction->load('items');

            $existingByProduct = $transaction->items
                ->groupBy('product_id')
                ->map(fn ($items) => (int) collect($items)->sum('quantity'));

            $requestedByProduct = collect($data['items'])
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

            $totalAmount = collect($data['items'])->sum(function ($item) {
                $price = (float) optional($products->get($item['product_id']))->price;

                return $item['quantity'] * $price;
            });

            $transaction->update([
                'customer_id' => $data['customer_id'],
                'sale_date' => $data['sale_date'],
                'total_amount' => $totalAmount,
                'payment_status' => $data['payment_status'],
                'notes' => $data['notes'] ?? null,
            ]);

            $transaction->items()->delete();

            foreach ($data['items'] as $item) {
                $product = $products->get($item['product_id']);

                SaleItem::create([
                    'sale_id' => $transaction->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $product->price,
                    'subtotal' => $item['quantity'] * $product->price,
                ]);
            }
        });

        return redirect()->route('transactions.show', $transaction)->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function show(Sale $transaction): View
    {
        $transaction->load('customer', 'items.product');

        return view('transactions.show', ['sale' => $transaction]);
    }

    public function destroy(Sale $transaction): RedirectResponse
    {
        DB::transaction(function () use ($transaction) {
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
        });

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil dihapus.');
    }

    private function validateTransactionRequest(Request $request): array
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