<?php

namespace Modules\SuperPdp\Services;

class SuperPdpValidationService
{
    public function passed(array $validationReport): bool
    {
        $reports = $validationReport['data'] ?? null;

        return is_array($reports)
            && $reports !== []
            && collect($reports)->every(fn (array $report) => ($report['is_valid'] ?? false) === true);
    }
}
