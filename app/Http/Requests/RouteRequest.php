<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RouteRequest extends FormRequest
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
        /* 
            {
    "origin": "Sogamoso",
    "destination": "Duitama",
    "coordinates": [
        [
            5.7183,
            -72.9339
        ],
        [
            5.8245,
            -73.0341
        ]
    ]
}
        */
        /* Save a new route on DB's */
        return [
            'origin' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'coordinates' => ['required', 'array', 'min:2'],
            'distance_km' => ['required', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'numeric', 'min:0'],
            'edges' => ['required', 'array', 'min:1'],
            /* 'coordinates.*.lat' => ['required', 'numeric'],
            'coordinates.*.lng' => ['required', 'numeric'], */
        ];
    }
}
