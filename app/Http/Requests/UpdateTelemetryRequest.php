<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTelemetryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'satelliteId' => ['required', 'string', 'max:100'],
            'altitude'    => ['required', 'numeric', 'min:0'],
            'velocity'    => ['required', 'numeric', 'min:0'],
            'status'      => ['required', 'in:nominal,warning,critical'],
            'recorded_at' => ['required', 'date'],
        ];
    }
}
