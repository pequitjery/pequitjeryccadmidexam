<?php

namespace App\Services;

use App\Models\Truck;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TruckService
{
    public function create(array $data): Truck
    {
        $data = $this->validate($this->normalize($data));

        return DB::transaction(fn () => Truck::create($data));
    }

    public function update(int $id, array $data): Truck
    {
        return DB::transaction(function () use ($id, $data) {
            $truck = Truck::findOrFail($id);
            $data = $this->validate($this->normalize($data), $truck->id);
            $truck->update($data);

            return $truck->refresh();
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        if (is_string($data['truck_plate'] ?? null)) {
            $data['truck_plate'] = strtoupper(trim($data['truck_plate']));
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function validate(array $data, ?int $ignoreId = null): array
    {
        $uniqueRule = Rule::unique('trucks', 'truck_plate');

        if ($ignoreId !== null) {
            $uniqueRule->ignore($ignoreId);
        }

        return Validator::make($data, [
            'truck_plate' => ['required', 'string', 'max:32', $uniqueRule],
        ])->validate();
    }
}
