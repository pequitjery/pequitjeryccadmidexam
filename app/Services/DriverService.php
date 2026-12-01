<?php

namespace App\Services;

use App\Models\Driver;
use Illuminate\Support\Facades\DB;

class DriverService
{
    public function create(array $data): Driver
    {
        return DB::transaction(fn () => Driver::create($this->normalize($data)));
    }

    public function update(int $id, array $data): Driver
    {
        $data = $this->normalize($data);

        return DB::transaction(function () use ($id, $data) {
            $driver = Driver::findOrFail($id);
            $driver->update($data);

            return $driver->refresh();
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        if (is_string($data['driver_name'] ?? null)) {
            $data['driver_name'] = trim($data['driver_name']);
        }

        return $data;
    }
}
