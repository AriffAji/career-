<?php

namespace App\Services;

use App\Models\ContractDecision;
use App\Models\Employee;
use Illuminate\Support\Collection;

class RetirementService
{
    /** @return array{date: ?\Carbon\CarbonInterface, basis: string, ended: bool} */
    public function estimate(Employee $e): array
    {
        $sk = \App\Models\RetirementRecord::where('employee_id', $e->id)->where('status', 'selesai')->latest('id')->first();
        if ($sk) {
            return ['date' => $sk->effective_tmt, 'basis' => 'SK pensiun', 'ended' => true];
        }
        if ($e->employment_type === 'PPPK') {
            return $this->contract($e);
        }

        if (! $e->birth_date) {
            return ['date' => null, 'basis' => 'Tanggal lahir kosong', 'ended' => false];
        }

        $text = trim($e->position_name.' '.$e->position_level);
        if ($text === '') {
            return ['date' => null, 'basis' => 'Jabatan kosong', 'ended' => false];
        }

        $age = null;
        foreach (config('retirement.rules') as $pattern => $value) {
            if (preg_match($pattern, $text)) {
                $age = $value;
                break;
            }
        }

        $basis = $age ? "BUP {$age} tahun" : 'BUP '.config('retirement.default_age').' tahun (asumsi pelaksana, periksa)';
        $date = $e->birth_date->copy()->addYears($age ?? config('retirement.default_age'))
            ->startOfMonth()->addMonthNoOverflow();

        return ['date' => $date, 'basis' => $basis, 'ended' => false];
    }

    private function contract(Employee $e): array
    {
        $years = config('retirement.pppk_contract_years');
        $last = ContractDecision::where('employee_id', $e->id)->orderByDesc('previous_end')->first();

        if ($last) {
            return $last->new_end
                ? ['date' => $last->new_end, 'basis' => 'Kontrak PPPK (diperpanjang)', 'ended' => false]
                : ['date' => $last->previous_end, 'basis' => 'PPPK tidak diperpanjang', 'ended' => true];
        }

        if (! $e->cpns_tmt) {
            return ['date' => null, 'basis' => 'TMT PPPK kosong', 'ended' => false];
        }

        return ['date' => $e->cpns_tmt->copy()->addYears($years)->subDay(), 'basis' => "Kontrak PPPK {$years} tahun", 'ended' => false];
    }

    public function all(): Collection
    {
        return Employee::where('employment_status', 'aktif')->with('department')->get()
            ->map(fn ($e) => ['employee' => $e] + $this->estimate($e))
            ->sortBy(fn ($row) => $row['date']?->format('Y-m-d') ?? '9999');
    }

    /** Jatuh dalam jendela notifikasi, termasuk yang sudah lewat. */
    public function isDue(?\Carbon\CarbonInterface $date): bool
    {
        return $date !== null && $date->lte(now()->addMonths(config('retirement.notify_from_months')));
    }

    public function decide(Employee $e, bool $extend, ?string $note): void
    {
        $current = $this->estimate($e);
        abort_unless($e->employment_type === 'PPPK' && ! $current['ended'] && $this->isDue($current['date']), 422);

        $end = $current['date'];
        ContractDecision::create([
            'employee_id' => $e->id,
            'previous_end' => $end,
            'new_end' => $extend ? $end->copy()->addDay()->addYears(config('retirement.pppk_contract_years'))->subDay() : null,
            'note' => $note,
        ]);
    }
}
