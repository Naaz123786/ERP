<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Multi-tenant scope. The legacy app put `WHERE company_id = $_SESSION['company_id']`
 * in every query; here it is applied automatically to every model that has a company_id,
 * and company_id is filled automatically on create.
 */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $query) {
            if ($companyId = session('company_id')) {
                $query->where($query->getModel()->getTable() . '.company_id', $companyId);
            }
        });

        static::creating(function ($model) {
            if (empty($model->company_id) && session('company_id')) {
                $model->company_id = session('company_id');
            }
        });
    }
}
