<?php

namespace App\Services;

use App\Models\IpaPhrisView;

class PhrisEmployeeLookup
{
    public function find(string $manNumber): ?array
    {
        $employee = IpaPhrisView::query()
            ->where('con_per_no', $manNumber)
            ->first(['name', 'staff_email', 'mobile_no', 'bu_name']);

        if (! $employee) {
            return null;
        }

        return [
            'applicant_name' => $employee->name,
            'email' => $employee->staff_email,
            'phone' => $employee->mobile_no,
            'employer' => $employee->bu_name,
        ];
    }
}