<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting\CompanyDefault;
use App\Models\Setting\Currency;
use App\Models\Setting\DocumentDefault;
use App\Models\Setting\Localization;
use App\Models\User;

class CompanyDefaultService
{
    /**
     * Create all company defaults for a new company.
     */
    public function createCompanyDefaults(
        Company $company,
        User $user,
        string $currencyCode,
        string $countryCode,
        string $locale = 'en'
    ): CompanyDefault {
        // Create default currency
        $currency = $this->createCurrency($company, $user, $currencyCode);

        // Create document defaults
        $this->createDocumentDefaults($company, $user);

        // Create localization settings
        $this->createLocalization($company, $user, $countryCode, $locale);

        // Create company defaults
        return CompanyDefault::create([
            'company_id' => $company->id,
            'currency_code' => $currency->code,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]);
    }

    /**
     * Create default currency for the company.
     */
    protected function createCurrency(Company $company, User $user, string $currencyCode): Currency
    {
        return Currency::firstOrCreate(
            [
                'company_id' => $company->id,
                'code' => $currencyCode,
            ],
            [
                'enabled' => true,
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]
        );
    }

    /**
     * Create document defaults (invoice, bill, estimate).
     */
    protected function createDocumentDefaults(Company $company, User $user): void
    {
        $documentTypes = ['invoice', 'bill', 'estimate'];

        foreach ($documentTypes as $type) {
            DocumentDefault::firstOrCreate(
                [
                    'company_id' => $company->id,
                    'type' => $type,
                ],
                [
                    'number_prefix' => strtoupper(substr($type, 0, 3)),
                    'number_digits' => 5,
                    'number_next' => 1,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]
            );
        }
    }

    /**
     * Create localization settings for the company.
     */
    protected function createLocalization(Company $company, User $user, string $countryCode, string $locale): void
    {
        Localization::firstOrCreate(
            [
                'company_id' => $company->id,
            ],
            [
                'country' => $countryCode,
                'language' => $locale,
                'timezone' => config('app.timezone', 'UTC'),
                'date_format' => 'Y-m-d',
                'time_format' => 'H:i:s',
                'created_by' => $user->id,
                'updated_by' => $user->id,
            ]
        );
    }

    /**
     * Update company default currency.
     */
    public function updateDefaultCurrency(Company $company, string $currencyCode): void
    {
        $company->default()->update([
            'currency_code' => $currencyCode,
        ]);
    }
}
