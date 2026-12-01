<?php

namespace App\Services;

use App\Models\Hub;
use Illuminate\Support\Facades\DB;

class HubService
{
    public function create(array $data): Hub
    {
        return DB::transaction(fn () => Hub::create($this->normalize($data)));
    }

    public function update(int $id, array $data): Hub
    {
        $data = $this->normalize($data);

        return DB::transaction(function () use ($id, $data) {
            $hub = Hub::findOrFail($id);
            $hub->update($data);

            return $hub->refresh();
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function normalize(array $data): array
    {
        if (is_string($data['hub_name'] ?? null)) {
            $data['hub_name'] = trim($data['hub_name']);
        }

        return $data;
    }
}
