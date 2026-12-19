<?php

namespace App\Services\Contracts;

use Carbon\CarbonInterface;

interface ExpenseAnalyzerInterface
{
    public function analyze(iterable $expenses, CarbonInterface $processedAt): array;

}
