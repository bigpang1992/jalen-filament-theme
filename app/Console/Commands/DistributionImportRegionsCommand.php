<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Distribution\RegionLevel;
use App\Models\Distribution\DistRegion;
use App\Support\Distribution\UsRegionNormalizer;
use Illuminate\Console\Command;

/**
 * 从本地 CSV 批量导入美国 County / ZIP 区域字典。
 * CSV 列顺序（含表头）：state,county,county_fips,zip
 */
final class DistributionImportRegionsCommand extends Command
{
    protected $signature = 'distribution:import-regions {file : 本地 CSV 文件路径}';

    protected $description = '从 CSV 批量导入美国 County 与 5 位 ZIP 区域字典';

    public function handle(): int
    {
        $path = (string) $this->argument('file');
        if (! is_file($path) || ! is_readable($path)) {
            $this->error("CSV file not readable: {$path}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->error("Unable to open CSV: {$path}");

            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);
            $this->error('Empty CSV file.');

            return self::FAILURE;
        }

        $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $stateCode = UsRegionNormalizer::normalizeState($row[0] ?? null);
            $countyName = trim((string) ($row[1] ?? ''));
            $fips = preg_replace('/\D/', '', (string) ($row[2] ?? '')) ?? '';
            $zipCode = UsRegionNormalizer::normalizeZip($row[3] ?? null);

            if ($stateCode === null) {
                continue;
            }
            $state = DistRegion::query()->where('code', 'US-'.$stateCode)->first();
            if (! $state) {
                continue;
            }

            $parentId = (int) $state->id;
            if ($countyName !== '') {
                $countyCode = 'US-'.$stateCode.'-COUNTY-'.($fips !== '' ? $fips : strtoupper(substr(md5($countyName), 0, 8)));
                $county = DistRegion::query()->updateOrCreate(
                    ['code' => $countyCode],
                    [
                        'parent_id' => $state->id,
                        'level' => RegionLevel::County,
                        'name' => mb_substr($countyName, 0, 120),
                        'state_code' => $stateCode,
                        'fips_code' => $fips !== '' ? substr($fips, 0, 10) : null,
                        'is_active' => true,
                    ],
                );
                $parentId = (int) $county->id;
                $imported++;
            }

            if ($zipCode !== null) {
                DistRegion::query()->updateOrCreate(
                    ['code' => 'US-'.$stateCode.'-'.$zipCode],
                    [
                        'parent_id' => $parentId,
                        'level' => RegionLevel::Zip,
                        'name' => $countyName !== '' ? mb_substr("{$countyName} {$zipCode}", 0, 120) : "{$stateCode} {$zipCode}",
                        'state_code' => $stateCode,
                        'zip_code' => $zipCode,
                        'is_active' => true,
                    ],
                );
                $imported++;
            }
        }

        fclose($handle);
        $this->info("Imported/updated {$imported} US region record(s).");

        return self::SUCCESS;
    }
}
