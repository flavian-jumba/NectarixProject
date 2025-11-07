<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class CurrentCompanyScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! session()->has('current_company_id') && Auth::check()) {
            $companyId = Auth::user()->currentCompany?->id;
            
            if ($companyId) {
                session(['current_company_id' => $companyId]);
            }
        }

        if ($companyId = session('current_company_id')) {
            $builder->where($model->getTable() . '.company_id', $companyId);
        }
    }
}
