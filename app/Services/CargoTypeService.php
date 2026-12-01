<?php

namespace App\Services;

use App\Models\CargoType;
use Illuminate\Support\Facades\DB;

class CargoTypeService
{
    public function create(array $data): CargoType
    {
        return DB::transaction(fn () => CargoType::create($this->normalize($data)));
    }

    public function update(int $id, array $data): CargoType
    {
        $data = $this->normalize($data);

        return DB::transaction(function () use ($id, $data) {
            $cargoType = CargoType::findOrFail($id);
            $cargoType->update($data);

            return $cargoType->refresh();
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        if (is_string($data['cargo_type'] ?? null)) {
            $data['cargo_type'] = trim($data['cargo_type']);
        }

        return $data;
    }
}
