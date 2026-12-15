@extends('app')

@section('title', 'Daftar Jadi Seller')

@section('main-content')
<div class="mx-auto max-w-2xl rounded-2xl border border-gray-200 bg-white p-6 sm:p-8">
    <h1 class="text-2xl font-extrabold text-gray-900">Daftar Jadi Seller</h1>
    <p class="mt-2 text-gray-600">Lengkapi informasi toko untuk mulai berjualan.</p>
    <form action="{{ route('seller.register.store') }}" method="POST" class="mt-8 space-y-5" id="sellerRegisterForm">
        @csrf
        <div><label for="nama_toko" class="mb-1 block font-semibold">Nama Toko</label><input id="nama_toko" name="nama_toko" value="{{ old('nama_toko') }}" required maxlength="255" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">@error('nama_toko')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="alamat" class="mb-1 block font-semibold">Alamat Toko</label><textarea id="alamat" name="alamat" required rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('alamat') }}</textarea>@error('alamat')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="province_id" class="mb-1 block font-semibold">Provinsi</label><select id="province_id" name="province_id" required class="min-h-11 w-full rounded-lg border border-gray-300 px-3"><option value="">Pilih provinsi</option>@foreach($provinces as $province)<option value="{{ $province->id }}" @selected((string) old('province_id') === (string) $province->id)>{{ $province->name }}</option>@endforeach</select>@error('province_id')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="city_id" class="mb-1 block font-semibold">Kota/kabupaten asal pengiriman</label><select id="city_id" name="city_id" required disabled class="min-h-11 w-full rounded-lg border border-gray-300 px-3"><option value="">Pilih provinsi terlebih dahulu</option></select><p class="mt-1 text-xs text-gray-600">Dipakai untuk menghitung ongkos kirim tokomu.</p>@error('city_id')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="no_telp" class="mb-1 block font-semibold">Nomor Telepon</label><input id="no_telp" name="no_telp" value="{{ old('no_telp') }}" required maxlength="20" inputmode="tel" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">@error('no_telp')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <div><label for="email" class="mb-1 block font-semibold">Email Toko</label><input id="email" name="email" type="email" value="{{ old('email', auth()->user()->email) }}" required maxlength="255" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">@error('email')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror</div>
        <button type="submit" class="min-h-12 w-full rounded-lg bg-blue-600 px-4 font-bold text-white hover:bg-blue-700">Daftar Jadi Seller</button>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const province = document.getElementById('province_id');
    const city = document.getElementById('city_id');
    const endpoint = @json(route('seller.locations.cities', ['provinceCode' => '__PROVINCE__']));
    const oldCityId = @json(old('city_id'));

    async function loadCities(selectedCityId = '') {
        city.disabled = true;
        city.replaceChildren(new Option('Memuat kota/kabupaten...', ''));
        if (!province.value) {
            city.replaceChildren(new Option('Pilih provinsi terlebih dahulu', ''));
            return;
        }

        try {
            const response = await fetch(endpoint.replace('__PROVINCE__', encodeURIComponent(province.value)), {headers: {Accept: 'application/json'}});
            if (!response.ok) throw new Error();
            const cities = await response.json();
            city.replaceChildren(new Option('Pilih kota/kabupaten', ''));
            cities.forEach(item => city.add(new Option(`${item.type ? item.type + ' ' : ''}${item.name}`, item.id)));
            city.disabled = false;
            if (selectedCityId) city.value = selectedCityId;
        } catch {
            city.replaceChildren(new Option('Data kota belum tersedia. Coba muat ulang halaman.', ''));
        }
    }

    province.addEventListener('change', () => loadCities());
    if (province.value) loadCities(oldCityId);
});
</script>
@endpush
