<?php

namespace App\Services;

use App\Models\produk;
use Illuminate\Support\Collection;
use RuntimeException;

/**
 * Menghitung ongkos kirim untuk satu keranjang yang bisa memuat produk dari
 * beberapa penjual sekaligus.
 *
 * Setiap penjual memiliki kota asal sendiri, sehingga ongkir dihitung per
 * penjual lalu dijumlahkan. Hasilnya disimpan pada kolom `shipping` payment
 * agar nomor resi dapat dicatat per penjual.
 */
class ShippingService
{
    public function __construct(private readonly RajaOngkirService $rajaOngkir) {}

    /**
     * @param  array<int, array{product_id: string, quantity: int, variant_id?: int|null}>  $lines
     * @param  array<int, string>  $couriers  daftar kode ekspedisi
     * @return array<int, array{seller_id: ?int, seller_name: ?string, origin_city_id: ?int, origin_city: ?string, weight: int, courier: string, service: string, description: string, cost: int, etd: string}>
     */
    public function options(array $lines, int $destinationCityId, array $couriers): array
    {
        $groups = $this->groupBySeller($lines);

        $options = [];

        foreach ($groups as $group) {
            if (! $group['origin_city_id']) {
                throw new RuntimeException('Toko belum mengatur kota asal pengiriman.');
            }

            $rates = $this->rajaOngkir->cost(
                $group['origin_city_id'],
                $destinationCityId,
                $group['weight'],
                implode(':', array_values(array_unique($couriers)))
            );

            $groupOptions = [];
            foreach ($rates as $cost) {
                $courier = strtolower((string) ($cost['code'] ?? ''));
                if ($courier === '' || ! in_array($courier, $couriers, true)) {
                    continue;
                }

                $option = array_merge($group, [
                    'courier' => $courier,
                    'courier_name' => ($cost['name'] ?? '') ?: config("rajaongkir.couriers.{$courier}", strtoupper($courier)),
                    'service' => $cost['service'],
                    'description' => $cost['description'],
                    'cost' => $cost['cost'],
                    'etd' => $cost['etd'],
                ]);
                $options[] = $option;
                $groupOptions[] = $option;
            }

            if ($groupOptions === []) {
                throw new RuntimeException('Tidak ada layanan kurir untuk toko '.$group['seller_name'].' pada alamat tujuan ini.');
            }
        }

        return $options;
    }

    /**
     * Pilih layanan yang sudah ditampilkan kepada pembeli untuk setiap penjual.
     *
     * @param  array<int, array{product_id: string, quantity: int}>  $lines
     * @return array{shipping: array<int, array<string, mixed>>, shipping_cost: int}
     */
    public function resolve(array $lines, int $destinationCityId, array $selections): array
    {
        $options = $this->options($lines, $destinationCityId, array_values(array_unique(array_column($selections, 'courier'))));

        $perSeller = [];
        foreach ($selections as $selection) {
            $sellerId = (int) ($selection['seller_id'] ?? 0);
            $match = collect($options)->first(fn ($option) => (int) ($option['seller_id'] ?? 0) === $sellerId
                && $option['courier'] === $selection['courier']
                && $option['service'] === $selection['service']);

            if (! $match || isset($perSeller[$sellerId])) {
                throw new RuntimeException('Pilihan layanan pengiriman tidak valid. Silakan hitung ongkir kembali.');
            }

            $perSeller[$sellerId] = $match;
        }

        $shipping = array_values($perSeller);
        $shippingCost = (int) collect($shipping)->sum('cost');

        if (count($perSeller) !== $this->groupBySeller($lines)->count()) {
            throw new RuntimeException('Pilih layanan pengiriman untuk setiap toko.');
        }

        return ['shipping' => $shipping, 'shipping_cost' => $shippingCost];
    }

    /**
     * @param  array<int, array{product_id: string, quantity: int, variant_id?: int|null}>  $lines
     * @return Collection<int, array{seller_id: ?int, seller_name: ?string, origin_city_id: ?int, origin_city: ?string, weight: int}>
     */
    private function groupBySeller(array $lines): Collection
    {
        $productIds = array_map(fn ($line) => (string) $line['product_id'], $lines);
        $products = produk::with(['seller', 'variants'])->whereIn('id', $productIds)->get()->keyBy('id');

        return collect($lines)
            ->groupBy(function ($line) use ($products) {
                $product = $products->get($line['product_id']);

                return $product?->seller_id ?? 0;
            })
            ->map(function ($group, $sellerId) use ($products) {
                $first = $products->get($group->first()['product_id']);
                $seller = $first?->seller;

                $weight = $group->sum(function ($line) use ($products) {
                    $product = $products->get($line['product_id']);

                    $variant = isset($line['variant_id']) ? $product?->variants->firstWhere('id', (int) $line['variant_id']) : null;

                    return ($variant?->weight ?? $product?->berat ?? 1000) * (int) $line['quantity'];
                });

                return [
                    'seller_id' => $sellerId ? (int) $sellerId : null,
                    'seller_name' => $seller?->nama_toko,
                    'origin_city_id' => $seller?->city_id,
                    'origin_city' => $seller?->city_name,
                    'weight' => (int) $weight,
                ];
            })
            ->values();
    }
}
