<?php

namespace App\Http\Requests\Admin;

use App\Enums\BusinessStatus;
use App\Http\Requests\Business\BusinessRules;
use App\Models\Business;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveBusinessRequest extends FormRequest
{
    use BusinessRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = $this->profileRules();
        $business = $this->route('business');
        if ($business instanceof Business) {
            if ($this->integer('district_id') === (int) $business->district_id) {
                $rules['district_id'] = ['integer', Rule::exists('districts', 'id')];
            }
            $currentVehicleIds = $business->vehicleTypes()->pluck('vehicle_types.id')->all();
            $rules['vehicle_type_ids.*'] = [
                'integer', 'distinct',
                Rule::exists('vehicle_types', 'id')->where(fn (Builder $query) => $query->where(
                    fn (Builder $eligible) => $eligible->where('is_active', true)->orWhereIn('id', $currentVehicleIds),
                )),
            ];
        }
        foreach (['name', 'phone', 'district_id', 'latitude', 'longitude', 'vehicle_type_ids'] as $field) {
            array_unshift($rules[$field], 'required');
        }

        $creationRules = $this->isMethod('POST') ? [
            'owner_user_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->whereNull('team_business_id')->whereNull('disabled_at'),
                Rule::unique('businesses', 'owner_user_id'),
            ],
            'trade_id' => ['required', 'integer', Rule::exists('trades', 'id')->where('is_active', true)],
            'service_ids' => ['required', 'array', 'min:1', 'max:60'],
            'service_ids.*' => [
                'integer', 'distinct',
                Rule::exists('services', 'id')->where('is_active', true)->where('trade_id', $this->integer('trade_id')),
            ],
        ] : [];

        return [
            ...$rules,
            ...$creationRules,
            'status' => ['required', Rule::enum(BusinessStatus::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'is_mobile' => ['required', 'boolean'],
            'service_radius_km' => ['nullable', 'integer', 'between:1,50'],
            'is_24_7' => ['required', 'boolean'],
        ];
    }
}
