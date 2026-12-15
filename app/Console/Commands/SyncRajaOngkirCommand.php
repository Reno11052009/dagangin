<?php

namespace App\Console\Commands;

use App\Models\City;
use App\Models\Province;
use App\Services\RajaOngkirService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncRajaOngkirCommand extends Command
{
    protected $signature = 'rajaongkir:sync {--cities-only : Hanya sinkronkan kota}';

    protected $description = 'Sinkronkan data provinsi dan kota dari RajaOngkir ke database lokal.';

    public function handle(RajaOngkirService $rajaOngkir): int
    {
        if (! $rajaOngkir->configured()) {
            $this->error('RAJAONGKIR_API_KEY belum diisi pada file .env.');

            return self::FAILURE;
        }

        if (! $this->option('cities-only')) {
            $this->syncProvinces($rajaOngkir);
        }

        $this->syncCities($rajaOngkir);

        $this->info('Selesai. Provinsi: '.Province::count().', Kota: '.City::count().'.');

        return self::SUCCESS;
    }

    private function syncProvinces(RajaOngkirService $rajaOngkir): void
    {
        $this->info('Mengambil data provinsi...');
        $provinces = $rajaOngkir->provinces();

        DB::transaction(function () use ($provinces) {
            foreach ($provinces as $province) {
                Province::updateOrCreate(
                    ['id' => $province['id']],
                    ['name' => $province['name']],
                );
            }
        });

        $this->info('Provinsi tersinkron: '.count($provinces));
    }

    private function syncCities(RajaOngkirService $rajaOngkir): void
    {
        $this->info('Mengambil data kota/kabupaten per provinsi...');

        $provinces = Province::all();
        $total = 0;

        foreach ($provinces as $province) {
            try {
                $cities = $rajaOngkir->cities($province->id);
            } catch (\Throwable $exception) {
                $this->warn("Lewati {$province->name}: {$exception->getMessage()}");

                continue;
            }

            DB::transaction(function () use ($cities) {
                foreach ($cities as $city) {
                    City::updateOrCreate(
                        ['id' => $city['id']],
                        [
                            'province_id' => $city['province_id'],
                            'name' => $city['name'],
                            'type' => $city['type'],
                            'postal_code' => $city['postal_code'],
                        ],
                    );
                }
            });

            $total += count($cities);
            $this->line("  {$province->name}: ".count($cities).' kota');
        }

        $this->info('Kota tersinkron: '.$total);
    }
}
