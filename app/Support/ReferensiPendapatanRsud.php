<?php

namespace App\Support;

class ReferensiPendapatanRsud
{
    private ?array $data = null;

    public static function isRsud(?string $upt): bool
    {
        return strcasecmp(trim((string) $upt), 'RSUD Al-Mulk') === 0;
    }

    public function catalog(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        $path = resource_path('data/referensi-pendapatan-rsud-almulk.json');
        if (!is_file($path)) {
            return $this->data = ['units' => []];
        }

        $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        return $this->data = is_array($decoded) ? $decoded : ['units' => []];
    }

    public function units(): array
    {
        return $this->catalog()['units'] ?? [];
    }

    public function find(?string $unitPelayanan, string $uraian): ?array
    {
        $target = trim($uraian);
        if ($target === '') {
            return null;
        }

        $units = $this->units();
        $unitKey = trim((string) $unitPelayanan);
        $candidates = ($unitKey !== '' && isset($units[$unitKey]))
            ? [$unitKey => $units[$unitKey]]
            : $units;

        foreach ($candidates as $unitName => $unitData) {
            $categories = $unitData['categories'] ?? [];
            $subCategories = $unitData['sub_categories'] ?? [];
            foreach ($unitData['items'] ?? [] as $item) {
                if (($item[2] ?? '') === $target) {
                    return [
                        'unit_pelayanan' => $unitName,
                        'kategori' => $categories[$item[0]] ?? '',
                        'sub_kategori' => $subCategories[$item[1]] ?? '',
                        'uraian' => $item[2],
                        'harga_satuan' => $item[3] ?? 0,
                    ];
                }
            }
        }

        return null;
    }
}
