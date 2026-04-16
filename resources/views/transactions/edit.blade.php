@extends('layouts.app')

@section('content')
<div class="hero">
    <div>
        <h1 style="margin:0 0 8px;">Edit Transaksi</h1>
    </div>
</div>

@php
    $initialItems = old('items', $sale->items->map(function ($item) {
        return [
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'price' => $item->price,
        ];
    })->values()->all());
@endphp

<div class="card">
    <form method="POST" action="{{ route('transactions.update', $sale) }}" class="stack" id="sale-form">
        @csrf
        @method('PUT')

        <div class="grid grid-3">
            <div>
                <label>Customer</label>
                <select name="customer_id" required>
                    <option value="">Pilih customer</option>
                    @foreach ($customers as $customer)
                        <option value="{{ $customer->id }}" @selected((string) old('customer_id', $sale->customer_id) === (string) $customer->id)>{{ $customer->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label>Tanggal</label>
                <input type="date" name="sale_date" value="{{ old('sale_date', optional($sale->sale_date)->toDateString()) }}" required>
            </div>
            <div>
                <label>Status Pembayaran</label>
                <select name="payment_status" required>
                    @foreach (['paid' => 'Paid', 'unpaid' => 'Unpaid', 'partial' => 'Partial'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('payment_status', $sale->payment_status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label>Catatan</label>
            <textarea name="notes">{{ old('notes', $sale->notes) }}</textarea>
        </div>

        <div class="panel stack">
            <div class="actions" style="justify-content:space-between;align-items:center;">
                <strong>Item Transaksi</strong>
                <button type="button" class="btn btn-secondary" id="add-item">Tambah Baris</button>
            </div>
            <div id="items" class="stack"></div>
        </div>

        <div class="panel">
            <strong>Total sementara:</strong> <span id="grand-total">0</span>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a class="btn btn-secondary" href="{{ route('transactions.index') }}">Batal</a>
        </div>
    </form>
</div>

<template id="item-template">
    <div class="grid grid-3 panel item-row">
        <div>
            <label>Produk</label>
            <select class="product-select" name="items[__index__][product_id]" required>
                <option value="">Pilih produk</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" data-price="{{ $product->price }}" data-stock="{{ $editableStocks[$product->id] ?? $product->stock }}">{{ $product->name }} - {{ number_format($product->price, 2, ',', '.') }}</option>
                @endforeach
            </select>
            <small class="muted stock-hint">Pilih produk untuk melihat stok tersedia.</small>
        </div>
        <div>
            <label>Qty</label>
            <input type="number" min="1" class="qty-input" name="items[__index__][quantity]" value="1" required>
        </div>
        <div>
            <label>Harga</label>
            <input type="number" step="0.01" min="0" class="price-input" name="items[__index__][price]" value="0" readonly tabindex="-1" aria-readonly="true" required>
        </div>
        <div class="actions" style="grid-column:1 / -1;justify-content:flex-end;">
            <button type="button" class="btn btn-danger item-remove">Hapus Item</button>
        </div>
    </div>
</template>

<script>
    const initialItems = @json($initialItems);
    const itemsContainer = document.getElementById('items');
    const template = document.getElementById('item-template');
    const grandTotal = document.getElementById('grand-total');
    const addItemButton = document.getElementById('add-item');
    let itemIndex = 0;

    function numberFormat(value) {
        return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value);
    }

    function recalculateTotal() {
        let total = 0;
        itemsContainer.querySelectorAll('.item-row').forEach((row) => {
            const quantity = parseFloat(row.querySelector('.qty-input').value || 0);
            const price = parseFloat(row.querySelector('.price-input').value || 0);
            total += quantity * price;
        });
        grandTotal.textContent = numberFormat(total);
    }

    function wireRow(row) {
        const productSelect = row.querySelector('.product-select');
        const qtyInput = row.querySelector('.qty-input');
        const priceInput = row.querySelector('.price-input');
        const stockHint = row.querySelector('.stock-hint');
        const removeButton = row.querySelector('.item-remove');

        function syncStockInfo() {
            const option = productSelect.selectedOptions[0];

            if (!option || !option.value) {
                qtyInput.removeAttribute('max');
                qtyInput.disabled = false;
                qtyInput.setCustomValidity('');
                productSelect.setCustomValidity('');
                stockHint.textContent = 'Pilih produk untuk melihat stok tersedia.';
                return;
            }

            const stock = parseInt(option.dataset.stock || '0', 10);
            qtyInput.max = Math.max(stock, 1);

            if (stock <= 0) {
                qtyInput.value = '';
                qtyInput.disabled = true;
                qtyInput.setCustomValidity('Stok produk habis.');
                productSelect.setCustomValidity('Produk ini stoknya habis. Pilih produk lain.');
                stockHint.textContent = 'Stok tersedia: 0 (habis)';
                return;
            }

            qtyInput.disabled = false;
            productSelect.setCustomValidity('');

            if (parseInt(qtyInput.value || '0', 10) > stock) {
                qtyInput.value = stock;
            }

            if (!qtyInput.value || parseInt(qtyInput.value, 10) < 1) {
                qtyInput.value = 1;
            }

            qtyInput.setCustomValidity('');
            stockHint.textContent = `Stok tersedia: ${stock}`;
        }

        priceInput.setAttribute('readonly', 'readonly');

        productSelect.addEventListener('change', () => {
            const option = productSelect.selectedOptions[0];
            if (option && option.dataset.price) {
                priceInput.value = option.dataset.price;
            }
            syncStockInfo();
            recalculateTotal();
        });

        qtyInput.addEventListener('input', () => {
            const option = productSelect.selectedOptions[0];
            if (!option || !option.value) {
                qtyInput.setCustomValidity('');
                recalculateTotal();
                return;
            }

            const stock = parseInt(option.dataset.stock || '0', 10);
            const quantity = parseInt(qtyInput.value || '0', 10);

            if (stock <= 0) {
                qtyInput.setCustomValidity('Stok produk habis.');
                productSelect.setCustomValidity('Produk ini stoknya habis. Pilih produk lain.');
            } else if (quantity > stock) {
                qtyInput.setCustomValidity(`Qty melebihi stok tersedia (${stock}).`);
                productSelect.setCustomValidity('');
            } else {
                qtyInput.setCustomValidity('');
                productSelect.setCustomValidity('');
            }

            recalculateTotal();
        });

        removeButton.addEventListener('click', () => {
            const rows = itemsContainer.querySelectorAll('.item-row');

            if (rows.length > 1) {
                row.remove();
                recalculateTotal();
                return;
            }

            productSelect.value = '';
            qtyInput.value = 1;
            priceInput.value = 0;
            syncStockInfo();
            recalculateTotal();
        });

        syncStockInfo();
    }

    function addRow(initial = null) {
        const html = template.innerHTML.replaceAll('__index__', itemIndex++);
        const wrapper = document.createElement('div');
        wrapper.innerHTML = html.trim();
        const row = wrapper.firstElementChild;

        if (initial) {
            row.querySelector('.product-select').value = initial.product_id ?? '';
            row.querySelector('.qty-input').value = initial.quantity ?? 1;
            row.querySelector('.price-input').value = initial.price ?? 0;
        }

        itemsContainer.appendChild(row);
        wireRow(row);
        recalculateTotal();
    }

    addItemButton.addEventListener('click', () => addRow());

    if (Array.isArray(initialItems) && initialItems.length > 0) {
        initialItems.forEach((item) => addRow(item));
    } else {
        addRow();
    }
</script>
@endsection
