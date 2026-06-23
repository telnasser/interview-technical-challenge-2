<?php

namespace App\Http\Requests;

use App\Enums\VehicleType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParkVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plate'        => ['required', 'string', 'max:20'],
            'vehicle_type' => ['required', 'string', Rule::enum(VehicleType::class)],
        ];
    }
}
