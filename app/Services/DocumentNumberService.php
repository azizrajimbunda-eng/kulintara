<?php

namespace App\Services;

use App\Models\DocumentSequence;
use App\Models\FundCluster;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    /**
     * Document types whose sequences reset every month. `ors` is per-year.
     *
     * @var list<string>
     */
    private const PER_MONTH = ['jev', 'dv', 'dep'];

    private const PER_YEAR = ['ors'];

    /**
     * Atomically allocate the next serial number for the given document type,
     * fund cluster and date, returning the fully formatted document number.
     *
     * Formats (per DESIGN.md §1):
     *  - jev/dv: {FC}-{YYYY}-{MM}-{NNNN}   e.g. 01-2026-07-0001
     *  - ors:    {FC}-{YYYY}-{NNNNN}       e.g. 01-2026-00001
     *  - dep:    DEP-{YYYY}-{MM}-{NNNN}    e.g. DEP-2026-07-0001
     *
     * @throws \DomainException when the document type is unknown.
     */
    public function next(string $docType, int $fundClusterId, CarbonInterface $date): string
    {
        if (! in_array($docType, [...self::PER_MONTH, ...self::PER_YEAR], true)) {
            throw new \DomainException("Unknown document type [{$docType}]. Expected one of: jev, ors, dv, dep.");
        }

        $fundCluster = FundCluster::find($fundClusterId);

        if ($fundCluster === null) {
            throw new \DomainException("Fund cluster [{$fundClusterId}] not found.");
        }

        $year = (int) $date->format('Y');
        $month = in_array($docType, self::PER_MONTH, true) ? (int) $date->format('n') : null;

        return DB::transaction(function () use ($docType, $fundCluster, $year, $month): string {
            $sequence = DocumentSequence::query()
                ->where('doc_type', $docType)
                ->where('fund_cluster_id', $fundCluster->id)
                ->where('year', $year)
                ->when(
                    $month === null,
                    fn ($query) => $query->whereNull('month'),
                    fn ($query) => $query->where('month', $month),
                )
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = DocumentSequence::create([
                    'doc_type' => $docType,
                    'fund_cluster_id' => $fundCluster->id,
                    'year' => $year,
                    'month' => $month,
                    'last_no' => 0,
                ]);
            }

            $sequence->last_no += 1;
            $sequence->save();

            return $this->format($docType, $fundCluster->code, $year, $month, $sequence->last_no);
        });
    }

    private function format(string $docType, string $fundClusterCode, int $year, ?int $month, int $number): string
    {
        return match ($docType) {
            'jev', 'dv' => sprintf('%s-%04d-%02d-%04d', $fundClusterCode, $year, $month, $number),
            'ors' => sprintf('%s-%04d-%05d', $fundClusterCode, $year, $number),
            'dep' => sprintf('DEP-%04d-%02d-%04d', $year, $month, $number),
        };
    }
}
