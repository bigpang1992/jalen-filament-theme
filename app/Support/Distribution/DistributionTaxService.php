<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Enums\Distribution\TaxFormType;
use App\Models\Distribution\DistLedgerLog;
use App\Models\Distribution\DistTaxProfile;
use App\Models\Shop\Customer;
use Illuminate\Support\Collection;

/**
 * 美国分销税务合规服务：W-9 / W-8BEN 加密采集、掩码展示与年度 1099-NEC 阈值汇总。
 */
final class DistributionTaxService
{
    /**
     * @param  array{tax_form_type: string, legal_name: string, tax_id: string, country?: string, address?: string}  $data
     */
    public static function saveProfile(Customer $customer, array $data): DistTaxProfile
    {
        $type = TaxFormType::from($data['tax_form_type']);
        $rawId = trim((string) preg_replace('/[^A-Za-z0-9]/', '', $data['tax_id']));
        $last4 = strlen($rawId) >= 4 ? substr($rawId, -4) : $rawId;

        return DistTaxProfile::query()->updateOrCreate(
            ['customer_id' => $customer->id],
            [
                'tax_form_type' => $type,
                'legal_name' => mb_substr(trim($data['legal_name']), 0, 120),
                'tax_id_encrypted' => $rawId,
                'tax_id_last4' => $last4,
                'country' => UsRegionNormalizer::normalizeCountry($data['country'] ?? 'us'),
                'address' => mb_substr(trim((string) ($data['address'] ?? '')), 0, 255),
                'status' => 'pending',
                'verified_at' => null,
                'verified_by' => null,
            ],
        );
    }

    /**
     * 按公历年度统计达到 1099-NEC 阈值（默认 $600）的受益人列表。
     *
     * @return Collection<int, array{customer_id: int, total_settled: float, tax_form: ?string, legal_name: ?string, masked_tax_id: string, threshold_reached: bool}>
     */
    public static function annual1099Report(int $year): Collection
    {
        $threshold = (float) DistributionSettings::current()->tax_threshold;
        $start = sprintf('%04d-01-01 00:00:00', $year);
        $end = sprintf('%04d-12-31 23:59:59', $year);

        $totals = DistLedgerLog::query()
            ->selectRaw('customer_id, SUM(delta) as total_settled')
            ->whereIn('type', ['commission_settle', 'dividend'])
            ->whereBetween('created_at', [$start, $end])
            ->groupBy('customer_id')
            ->get();

        $profiles = DistTaxProfile::query()
            ->whereIn('customer_id', $totals->pluck('customer_id')->all())
            ->get()
            ->keyBy('customer_id');

        return $totals->map(static function ($row) use ($profiles, $threshold): array {
            $id = (int) $row->customer_id;
            $amount = round((float) $row->getAttribute('total_settled'), 2);
            /** @var DistTaxProfile|null $profile */
            $profile = $profiles->get($id);

            return [
                'customer_id' => $id,
                'total_settled' => $amount,
                'tax_form' => $profile?->tax_form_type?->value,
                'legal_name' => $profile?->legal_name,
                'masked_tax_id' => $profile ? $profile->maskedTaxId() : '—',
                'threshold_reached' => $amount >= $threshold,
            ];
        })->values();
    }
}
