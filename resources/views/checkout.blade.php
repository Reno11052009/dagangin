@extends('app')

@section('title', 'Checkout')

@section('main-content')
<div class="mx-auto max-w-5xl">
    <div class="mb-8 border-b border-gray-300 pb-6">
        <p class="mb-2 text-sm font-bold uppercase tracking-wide text-[#A6492D]">Langkah terakhir</p>
        <h1 class="text-3xl font-extrabold text-gray-900 lg:text-4xl">Periksa pesananmu</h1>
        <p class="mt-2 text-gray-600">Harga dan jumlah akan diperiksa lagi oleh server sebelum pembayaran dibuat.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
        <section class="overflow-hidden rounded-[14px] border border-gray-300 bg-white" aria-labelledby="itemsTitle">
            <div class="border-b border-gray-300 p-5">
                <h2 id="itemsTitle" class="text-xl font-extrabold">Barang pesanan</h2>
            </div>
            <ul class="divide-y divide-gray-200 px-5">
                @foreach($cart as $lineKey => $item)
                    <li class="flex items-start justify-between gap-4 py-5">
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-gray-900">{{ $item['nama_produk'] }}</h3>
                            <p class="mt-1 text-sm text-gray-600">Rp {{ number_format($item['harga'], 0, ',', '.') }} per unit</p>
                            <form action="{{ route('checkout.quantity') }}" method="POST" class="mt-3 flex flex-wrap items-end gap-2">
                                @csrf
                                <input type="hidden" name="line_key" value="{{ $lineKey }}">
                                <input type="hidden" name="product_id" value="{{ $item['product_id'] ?? $item['id'] ?? '' }}">
                                @if(!empty($item['variant_id']))<input type="hidden" name="variant_id" value="{{ $item['variant_id'] }}">@endif
                                <label class="text-sm font-semibold">Jumlah
                                    <input type="number" name="quantity" min="1" max="{{ $item['stok'] }}" value="{{ $item['quantity'] }}" required class="mt-1 min-h-10 w-24 rounded-lg border border-gray-300 px-2">
                                </label>
                                <button class="min-h-10 rounded-lg border border-gray-300 px-3 text-sm font-bold hover:bg-gray-50">Perbarui</button>
                            </form>
                        </div>
                        <p class="shrink-0 font-bold">Rp {{ number_format($item['harga'] * $item['quantity'], 0, ',', '.') }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        <aside class="h-fit rounded-[14px] border border-gray-300 bg-white p-5 lg:sticky lg:top-28" aria-labelledby="summaryTitle">
            <h2 id="summaryTitle" class="text-xl font-extrabold">Ringkasan</h2>
            <form action="{{ route('checkout.process') }}" method="POST" class="mt-5" id="checkoutForm">
                @csrf
                <div class="mb-5">
                    <label for="address_id" class="mb-1 block text-sm font-bold text-gray-900">Alamat pengiriman</label>
                    @if($addresses->isEmpty())
                        <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Belum ada alamat pengiriman. Tambahkan alamat melalui website untuk melanjutkan.</p>
                        <a href="{{ route('addresses.create') }}" class="mt-3 inline-flex min-h-11 items-center rounded-lg bg-[#245B45] px-4 font-bold text-white">Tambah alamat</a>
                    @else
                        <select name="address_id" id="address_id" required class="min-h-12 w-full rounded-lg border border-gray-300 bg-white px-3">
                            @foreach($addresses as $address)
                                <option value="{{ $address->id }}" @selected($address->id === $defaultAddressId)>{{ $address->label }} - {{ $address->recipient_name }}, {{ $address->city_name }}</option>
                            @endforeach
                        </select>
                        <p id="shippingMessage" class="mt-2 text-sm text-gray-600" aria-live="polite">Pilih alamat untuk menghitung ongkos kirim.</p>
                        <a href="{{ route('addresses.index') }}" class="mt-2 inline-flex min-h-10 items-center font-bold text-[#245B45] hover:underline">Kelola alamat pengiriman</a>
                    @endif
                </div>

                <div id="shippingSelections" class="space-y-3"></div>
                <div id="shippingSelectionFields"></div>

                <div class="mb-5 rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <label for="voucher_input" class="mb-1 block text-sm font-bold text-gray-900">Kode voucher (opsional)</label>
                    <div class="flex gap-2">
                        <input id="voucher_input" type="text" maxlength="50" value="{{ old('voucher_code') }}" placeholder="Masukkan kode voucher" class="min-h-11 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 uppercase">
                        <button type="button" id="applyVoucherBtn" class="min-h-11 rounded-lg border border-[#245B45] px-3 text-sm font-bold text-[#245B45] hover:bg-[#eef5f0]">Terapkan</button>
                    </div>
                    <input type="hidden" name="voucher_code" id="voucher_code" value="{{ old('voucher_code') }}">
                    <p id="voucherMessage" class="mt-2 text-xs text-gray-600" aria-live="polite"></p>
                    @error('voucher_code')<p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                </div>

                <dl class="space-y-3">
                    <div class="flex justify-between gap-4 text-gray-600"><dt>Subtotal</dt><dd>Rp {{ number_format($subtotal, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between gap-4 text-gray-600"><dt>Ongkos kirim</dt><dd id="shippingTotal">Hitung setelah memilih alamat</dd></div>
                    <div id="discountRow" class="hidden justify-between gap-4 text-green-700"><dt>Diskon voucher</dt><dd id="discountTotal">-Rp 0</dd></div>
                    <div class="flex justify-between gap-4 border-t border-gray-300 pt-4 text-lg font-extrabold"><dt>Total</dt><dd class="text-[#245B45]" id="grandTotal">Rp {{ number_format($total, 0, ',', '.') }}</dd></div>
                </dl>

                <div class="mt-6 rounded-lg bg-gray-50 p-4">
                    <p class="text-sm font-bold text-gray-900">Dibuat untuk</p>
                    <p class="mt-1 text-sm text-gray-700">{{ $user->name }}</p>
                    <p class="text-sm text-gray-600">{{ $user->email }}</p>
                </div>

                <button type="submit" id="checkoutSubmit" class="mt-5 min-h-12 w-full rounded-lg bg-[#245B45] px-4 font-bold text-white hover:bg-[#173D2F] disabled:cursor-not-allowed disabled:bg-gray-400">Buat pembayaran</button>
            </form>
            <a href="{{ route('products.index') }}" class="mt-3 flex min-h-11 items-center justify-center font-bold text-[#245B45] hover:underline">Kembali ke katalog</a>
        </aside>
    </div>
</div>

@if($addresses->isNotEmpty())
<script>
(() => {
    const form = document.getElementById('checkoutForm');
    const address = document.getElementById('address_id');
    const selections = document.getElementById('shippingSelections');
    const selectionFields = document.getElementById('shippingSelectionFields');
    const message = document.getElementById('shippingMessage');
    const shippingTotal = document.getElementById('shippingTotal');
    const grandTotal = document.getElementById('grandTotal');
    const submit = document.getElementById('checkoutSubmit');
    const voucherInput = document.getElementById('voucher_input');
    const voucherHidden = document.getElementById('voucher_code');
    const applyVoucherBtn = document.getElementById('applyVoucherBtn');
    const voucherMessage = document.getElementById('voucherMessage');
    const discountRow = document.getElementById('discountRow');
    const discountTotal = document.getElementById('discountTotal');
    const subtotal = {{ (int) $subtotal }};
    let currentShipping = 0;
    let currentDiscount = 0;
    let requestId = 0;

    const format = amount => 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
    const refreshGrandTotal = () => {
        if (currentDiscount > 0) {
            discountRow.classList.remove('hidden');
            discountRow.classList.add('flex');
            discountTotal.textContent = '-' + format(currentDiscount);
        } else {
            discountRow.classList.add('hidden');
            discountRow.classList.remove('flex');
        }
        grandTotal.textContent = format(Math.max(0, subtotal + currentShipping - currentDiscount));
    };

    applyVoucherBtn?.addEventListener('click', async () => {
        const code = (voucherInput.value || '').trim().toUpperCase();
        if (!code) {
            currentDiscount = 0;
            voucherHidden.value = '';
            voucherMessage.textContent = 'Voucher dihapus.';
            refreshGrandTotal();
            return;
        }
        voucherMessage.textContent = 'Memeriksa voucher…';
        try {
            const res = await fetch(@json(route('checkout.voucher')), {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name=_token]').value},
                body: JSON.stringify({code}),
            });
            const payload = await res.json();
            if (!res.ok) throw new Error(payload.message || 'Voucher tidak valid.');
            currentDiscount = Number(payload.data?.discount || 0);
            voucherHidden.value = payload.data?.code || code;
            voucherInput.value = voucherHidden.value;
            voucherMessage.textContent = `Voucher ${voucherHidden.value} diterapkan (-${format(currentDiscount)}).`;
            refreshGrandTotal();
        } catch (err) {
            currentDiscount = 0;
            voucherHidden.value = '';
            voucherMessage.textContent = err.message;
            refreshGrandTotal();
        }
    });
    const updateSelections = () => {
        selectionFields.replaceChildren();
        document.querySelectorAll('.shipping-choice').forEach(select => {
            const group = select.closest('[data-seller-id]');
            const fields = {
                seller_id: group.dataset.sellerId,
                courier: group.querySelector('.shipping-courier').value,
                service: select.value,
            };
            Object.entries(fields).forEach(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `shipping_selections[${select.dataset.index}][${key}]`;
                input.value = value;
                selectionFields.append(input);
            });
        });
        submit.disabled = document.querySelectorAll('.shipping-choice').length === 0;
    };

    async function calculate() {
        const current = ++requestId;
        selections.replaceChildren();
        selectionFields.replaceChildren();
        submit.disabled = true;
        shippingTotal.textContent = 'Menghitung…';
        message.textContent = 'Mengambil tarif kurir untuk setiap toko.';
        try {
            const response = await fetch(@json(route('checkout.shipping-cost')), {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name=_token]').value},
                body: JSON.stringify({address_id: address.value})
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Tarif ongkir tidak tersedia.');
            if (current !== requestId) return;
            const groups = result.data || [];
            if (!Array.isArray(groups) || groups.length === 0) {
                throw new Error('Belum ada layanan pengiriman yang diterima. Periksa pengaturan kurir toko lalu coba lagi.');
            }
            selections.replaceChildren();
            let total = 0;
            groups.forEach((options, index) => {
                if (!options.length) throw new Error('Tidak ada layanan kurir untuk salah satu toko.');
                const fieldset = document.createElement('fieldset');
                fieldset.className = 'mb-4 rounded-lg border border-gray-300 p-3';
                fieldset.dataset.sellerId = options[0].seller_id ?? '';
                const legend = document.createElement('legend');
                legend.className = 'px-1 text-sm font-bold';
                legend.textContent = `Pengiriman dari ${options[0].seller_name || 'Toko'}`;
                fieldset.append(legend);
                const courierLabel = document.createElement('label');
                courierLabel.className = 'mb-1 mt-2 block text-sm font-semibold';
                courierLabel.textContent = 'Kurir';
                const courierSelect = document.createElement('select');
                courierSelect.className = 'shipping-courier mb-3 min-h-11 w-full rounded border border-gray-300 bg-white px-2';
                courierSelect.setAttribute('aria-label', `Kurir ${options[0].seller_name || 'toko'}`);
                [...new Map(options.map(option => [option.courier, option])).values()].forEach(option => {
                    const item = document.createElement('option');
                    item.value = option.courier;
                    item.textContent = option.courier_name;
                    courierSelect.append(item);
                });
                const serviceLabel = document.createElement('label');
                serviceLabel.className = 'mb-1 block text-sm font-semibold';
                serviceLabel.textContent = 'Layanan';
                const select = document.createElement('select');
                select.className = 'shipping-choice min-h-11 w-full rounded border border-gray-300 bg-white px-2';
                select.dataset.index = index;
                const fillServices = () => {
                    select.replaceChildren();
                    options.filter(option => option.courier === courierSelect.value).forEach(option => {
                    const item = document.createElement('option');
                    item.value = option.service;
                    item.dataset.cost = option.cost;
                    item.textContent = `${option.service}${option.description ? ` (${option.description})` : ''} · ${format(option.cost)}${option.etd ? ` · ${option.etd} hari` : ''}`;
                    select.append(item);
                    });
                    updateTotals();
                };
                courierSelect.addEventListener('change', fillServices);
                select.addEventListener('change', updateTotals);
                fieldset.append(courierLabel, courierSelect, serviceLabel, select);
                selections.append(fieldset);
                fillServices();
            });
            function updateTotals() {
                currentShipping = [...document.querySelectorAll('.shipping-choice')].reduce((sum, select) => sum + Number(select.selectedOptions[0]?.dataset.cost || 0), 0);
                shippingTotal.textContent = format(currentShipping);
                refreshGrandTotal();
                updateSelections();
            }
            updateTotals();
            message.textContent = 'Pilih kurir dan layanan pengiriman untuk setiap toko.';
        } catch (error) {
            if (current !== requestId) return;
            currentShipping = 0;
            shippingTotal.textContent = 'Tidak tersedia';
            refreshGrandTotal();
            message.textContent = error.message;
            selections.replaceChildren();
            submit.disabled = true;
        }
    }

    address.addEventListener('change', calculate);
    form.addEventListener('submit', event => {
        if (!document.querySelector('.shipping-choice')) {
            event.preventDefault();
            calculate();
        }
    });
    calculate();
})();
</script>
@endif

@endsection
