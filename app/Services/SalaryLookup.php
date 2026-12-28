<?php

namespace App\Services;

use App\Models\SalaryTable;
use App\Models\SalaryTableRow;

final class SalaryLookup
{
    public function __construct(
        public readonly ?string $amount,          // nominal desimal (string), null bila tidak bisa ditentukan
        public readonly ?SalaryTable $table,
        public readonly ?SalaryTableRow $row,
        public readonly bool $needsVerification,
        public readonly ?string $reason,
        public readonly bool $approximated = false, // true bila memakai baris masa kerja di bawahnya
    ) {}
}

