<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Klien tipis untuk RajaOngkir API v1 (rajaongkir.komerce.id).
 *
 * Data provinsi dan kota disimpan di database lokal lewat command
 * `rajaongkir:sync`, sehingga perhitungan ongkir tidak bergantung pada
 * ketersediaan endpoint wilayah setiap kali dipanggil.
 */
class RajaOngkirService
{
    private readonly string $apiKey;

    private readonly string $baseUrl;

    private readonly int $timeout;

    public function __construct(?string $apiKey = null, ?string $baseUrl = null, ?int $timeout = null)
    {
        $this->apiKey = $apiKey ?? (string) config('rajaongkir.api_key');
        $this->baseUrl = rtrim($baseUrl ?? (string) config('rajaongkir.base_url'), '/');
        $this->timeout = $timeout ?? (int) config('rajaongkir.timeout', 15);
    }

    public function configured(): bool
    {
        return $this->apiKey !== '' && $this->baseUrl !== '';
    }

    /**
     * Ambil daftar provinsi dari RajaOngkir.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function provinces(): array
    {
        $results = $this->get('/api/v1/destination/province');

        return array_map(fn (array $row) => [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
        ], $results);
    }

    /**
     * Ambil daftar kota/kabupaten berdasarkan ID provinsi.
     *
     * @return array<int, array{id: int, province_id: int, name: string, type: string, postal_code: string}>
     */
    public function cities(?int $provinceId = null): array
    {
        if ($provinceId === null || $provinceId <= 0) {
            throw new RuntimeException('provinceId wajib diisi untuk RajaOngkir API v1.');
        }

        $results = $this->get('/api/v1/destination/city/'.$provinceId);

        return array_map(fn (array $row) => [
            'id' => (int) $row['id'],
            'province_id' => $provinceId,
            'name' => (string) $row['name'],
            'type' => '',
            'postal_code' => '',
        ], $results);
    }

    /**
     * Hitung ongkos kirim untuk satu ekspedisi.
     *
     * @return array<int, array{service: string, description: string, cost: int, etd: string}>
     */
    public function cost(
        int $originId,
        int $destinationId,
        int $weightGram,
        string $courier,
        string $price = 'lowest'
    ): array {
        if (trim($courier) === '') {
            throw new RuntimeException('Courier wajib diisi.');
        }

        $allowedPrices = ['lowest', 'highest'];

        if (! in_array($price, $allowedPrices, true)) {
            throw new RuntimeException('Pilihan price tidak valid.');
        }

        $results = $this->post('/api/v1/calculate/domestic-cost', [
            'origin' => $originId,
            'destination' => $destinationId,
            'weight' => max(1, $weightGram),
            'courier' => $courier,
            'price' => $price,
        ]);

        return array_map(fn (array $row) => [
            'name' => (string) ($row['name'] ?? ''),
            'code' => (string) ($row['code'] ?? ''),
            'service' => (string) ($row['service'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'cost' => (int) ($row['cost'] ?? 0),
            'etd' => (string) ($row['etd'] ?? ''),
        ], $results);
    }

    /**
     * Lacak nomor resi kurir lewat API RajaOngkir/Komerce.
     * Mengembalikan null jika layanan tidak mendukung atau resi belum terbaca.
     *
     * @return array{delivered: bool, status: string, manifest: array<int, array{description: string, date: string, time: string, city: string}>}|null
     */
    public function waybill(string $awb, string $courier): ?array
    {
        $awb = trim($awb);
        $courier = strtolower(trim($courier));
        if (! $this->configured() || $awb === '' || $courier === '') {
            return null;
        }

        try {
            $data = $this->post('/api/v1/track/waybill', [
                'awb' => $awb,
                'courier' => $courier,
            ]);
        } catch (\Throwable) {
            return null;
        }

        $summary = is_array($data['summary'] ?? null) ? $data['summary'] : [];
        $manifestRows = is_array($data['manifest'] ?? null) ? $data['manifest'] : [];

        return [
            'delivered' => (bool) ($data['delivered'] ?? false),
            'status' => (string) ($summary['status'] ?? ($data['delivery_status']['status'] ?? '')),
            'manifest' => array_map(fn (array $row) => [
                'description' => (string) ($row['manifest_description'] ?? $row['description'] ?? ''),
                'date' => (string) ($row['manifest_date'] ?? $row['date'] ?? ''),
                'time' => (string) ($row['manifest_time'] ?? $row['time'] ?? ''),
                'city' => (string) ($row['city_name'] ?? $row['city'] ?? ''),
            ], array_values(array_filter($manifestRows, 'is_array'))),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function get(string $path, array $query = []): array
    {
        return $this->request('get', $path, ['query' => $query]);
    }

    /**
     * @return array<int, mixed>
     */
    private function post(string $path, array $payload): array
    {
        return $this->request('post', $path, ['form_params' => $payload]);
    }

    private function request(string $method, string $path, array $options): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('RAJAONGKIR_API_KEY belum dikonfigurasi.');
        }

        try {
            $request = Http::withHeaders(['key' => $this->apiKey])->timeout($this->timeout);
            if (array_key_exists('form_params', $options)) {
                $request->asForm();
            }

            $response = $request->send($method, $this->baseUrl.$path, $options);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Tidak dapat terhubung ke RajaOngkir: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            $providerMessage = $response->json('meta.message')
                ?? $response->json('message')
                ?? $response->json('rajaongkir.status.description');
            $detail = is_string($providerMessage) && trim($providerMessage) !== '' ? ': '.trim($providerMessage) : '';

            throw new RuntimeException('RajaOngkir menolak permintaan: HTTP '.$response->status().$detail);
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw new RuntimeException('Response RajaOngkir tidak valid.');
        }

        if (isset($body['meta'])) {
            if ((int) ($body['meta']['code'] ?? 500) !== 200) {
                throw new RuntimeException(
                    $body['meta']['message'] ?? 'Permintaan RajaOngkir gagal.'
                );
            }

            $data = $body['data'] ?? [];

            return is_array($data) ? $data : [];
        }

        // Format lama (api.rajaongkir.com): { rajaongkir: { status, results } }.
        if (($body['rajaongkir']['status']['code'] ?? 500) !== 200) {
            throw new RuntimeException($body['rajaongkir']['status']['description'] ?? 'Permintaan RajaOngkir gagal.');
        }

        return $body['rajaongkir']['results'] ?? [];
    }
}
