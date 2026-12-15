<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VwBudgetCodesCombined extends Model
{
    use HasFactory;

    public const VIEW = 'BUDGETSYSTEM1.VW_BUDGET_CODES_COMBINED';

    protected $connection = 'budgets_connection';

    protected $table = self::VIEW;

    public $timestamps = false;

    protected $primaryKey = null;

    public $incrementing = false;
}
