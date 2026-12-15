@extends('app')

@section('title', $address->exists ? 'Ubah Alamat' : 'Tambah Alamat')

@section('main-content')
<div class="mx-auto max-w-2xl">
    <div class="mb-8 border-b border-gray-300 pb-6">
        <p class="mb-2 text-sm font-bold uppercase tracking-wide text-[#A6492D]">Alamat pengiriman</p>
        <h1 class="text-3xl font-extrabold text-gray-900">{{ $address->exists ? 'Ubah alamat' : 'Tambah alamat' }}</h1>
        <p class="mt-2 text-gray-600">Isi detail penerima dan lokasi pengiriman.</p>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-lg bg-red-50 p-4 text-sm text-red-800" role="alert">
            <p class="font-bold">Periksa kembali data alamat:</p>
            <ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ $address->exists ? route('addresses.update', $address) : route('addresses.store') }}" method="POST" class="space-y-5 rounded-xl border border-gray-300 bg-white p-5 sm:p-7">
        @csrf
        @if($address->exists) @method('PUT') @endif

        <div>
            <label for="label" class="mb-1 block text-sm font-bold">Label alamat</label>
            <input id="label" name="label" maxlength="50" value="{{ old('label', $address->label ?: 'Rumah') }}" placeholder="Rumah, Kantor, dll." class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
        </div>
        <div>
            <label for="recipient_name" class="mb-1 block text-sm font-bold">Nama penerima</label>
            <input id="recipient_name" name="recipient_name" required maxlength="255" value="{{ old('recipient_name', $address->recipient_name) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
        </div>
        <div>
            <label for="phone" class="mb-1 block text-sm font-bold">Nomor telepon</label>
            <input id="phone" name="phone" required maxlength="20" value="{{ old('phone', $address->phone) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
        </div>
        <div>
            <label for="address" class="mb-1 block text-sm font-bold">Alamat lengkap</label>
            <textarea id="address" name="address" required maxlength="2000" rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('address', $address->address) }}</textarea>
        </div>
        <div>
            <label for="province_id" class="mb-1 block text-sm font-bold">Provinsi</label>
            <select id="province_id" name="province_id" class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3" required>
                <option value="">Pilih provinsi</option>
            </select>
        </div>
        <div>
            <label for="city_id" class="mb-1 block text-sm font-bold">Kota/Kabupaten</label>
            <select id="city_id" name="city_id" class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-3" required>
                <option value="">Pilih kota/kabupaten</option>
            </select>
        </div>
        <div>
            <label for="postal_code" class="mb-1 block text-sm font-bold">Kode pos</label>
            <input id="postal_code" name="postal_code" maxlength="10" value="{{ old('postal_code', $address->postal_code) }}" class="min-h-11 w-full rounded-lg border border-gray-300 px-3">
        </div>
        <label class="flex items-center gap-3 text-sm font-semibold">
            <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default)) class="size-4 rounded border-gray-300">
            Jadikan alamat utama
        </label>

        <div class="flex flex-wrap gap-3 pt-2">
            <button class="min-h-11 rounded-lg bg-[#245B45] px-5 font-bold text-white hover:bg-[#173D2F]">Simpan alamat</button>
            <a href="{{ route('addresses.index') }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-5 font-bold text-gray-800">Batal</a>
        </div>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', async () => {
        const provinceSelect = document.getElementById('province_id');
        const citySelect = document.getElementById('city_id');
        const postalInput = document.getElementById('postal_code');
        const initialCityId = @json(old('city_id', $address->city_id));
        const initialProvinceId = @json(old('province_id', $address->province_id));
        const initialProvinceName = @json(old('province_name', $address->province_name));
        const initialCityName = @json(old('city_name', $address->city_name));
        const provincesUrl = @json(route('locations.provinces'));
        const citiesUrl = @json(route('locations.cities'));

        const normalize = (value) => String(value || '')
            .toLocaleLowerCase('id-ID')
            .replace(/[^\p{L}\p{N}]/gu, '')
            .replace(/^(kotaadministrasi|kabupatenadministrasi|kota|kabupaten)/, '');

        const loadCities = async (provinceId, selectedCityId = null) => {
            citySelect.innerHTML = '<option value="">Memuat kota/kabupaten...</option>';
            citySelect.disabled = true;
            try {
                const response = await fetch(`${citiesUrl}?province_id=${encodeURIComponent(provinceId)}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Gagal memuat data kota');
                if (payload.length === 0) {
                    citySelect.innerHTML = '<option value="">Data kota belum tersedia. Sinkronkan data RajaOngkir.</option>';
                    return;
                }
                const cities = payload;
                citySelect.innerHTML = '<option value="">Pilih kota/kabupaten</option>';
                cities.forEach((city) => {
                    const selected = String(city.id) === String(selectedCityId)
                        || (!selectedCityId && normalize(city.full_name) === normalize(initialCityName));
                    const option = new Option(city.full_name, city.id, false, selected);
                    citySelect.add(option);
                });
            } catch (error) {
                citySelect.replaceChildren(new Option(error.message || 'Gagal memuat kota/kabupaten', ''));
            } finally {
                citySelect.disabled = citySelect.options.length <= 1;
            }
        };

        try {
            const response = await fetch(provincesUrl, { headers: { 'Accept': 'application/json' } });
            if (!response.ok) throw new Error('Gagal memuat data provinsi');
            const provinces = await response.json();
            if (provinces.length === 0) {
                provinceSelect.innerHTML = '<option value="">Data wilayah belum tersedia. Sinkronkan data RajaOngkir.</option>';
                provinceSelect.disabled = true;
                return;
            }
            provinces.forEach((province) => {
                const option = new Option(province.name, province.id);
                provinceSelect.add(option);
            });
            if (initialProvinceId) {
                provinceSelect.value = initialProvinceId;
            } else if (initialProvinceName) {
                const match = [...provinceSelect.options].find((option) => normalize(option.text) === normalize(initialProvinceName));
                if (match) provinceSelect.value = match.value;
            }
            if (provinceSelect.value) await loadCities(provinceSelect.value, initialCityId);
        } catch (error) {
            provinceSelect.insertAdjacentHTML('beforeend', '<option value="">Gagal memuat provinsi</option>');
        }

        provinceSelect.addEventListener('change', () => {
            if (provinceSelect.value) loadCities(provinceSelect.value);
            else {
                citySelect.innerHTML = '<option value="">Pilih kota/kabupaten</option>';
                citySelect.disabled = true;
            }
        });
    });
</script>
@endsection
