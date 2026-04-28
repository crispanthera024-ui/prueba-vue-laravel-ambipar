<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GenerateRouteRequest extends FormRequest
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
            'origin' => ['required', 'string', 'max:255'],
            'destination' => ['required', 'string', 'max:255'],
            'nodes' => ['required', 'array', 'min:2'],
            'nodes.*.id' => ['required', 'string'],
            'nodes.*.name' => ['nullable', 'string', 'max:255'],
            'nodes.*.label' => ['nullable', 'string', 'max:255'],
            'nodes.*.lat' => ['required', 'numeric'],
            'nodes.*.lng' => ['required', 'numeric'],
            'edges' => ['required', 'array', 'min:1'],
            'edges.*.from' => ['required', 'string'],
            'edges.*.to' => ['required', 'string'],
            'edges.*.weight' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages() : array {
        return [
            'origin.required' => 'The origin field is required.',
            'destination.required' => 'The destination field is required.',
            'nodes.required' => 'The nodes field is required.',
            'nodes.*.id.required' => 'Each node must have an id.',
            'nodes.*.lat.required' => 'Each node must have a latitude.',
            'nodes.*.lng.required' => 'Each node must have a longitude.',
            'edges.required' => 'The edges field is required.',
            'edges.*.from.required' => 'Each edge must have a from field.',
            'edges.*.to.required' => 'Each edge must have a to field.',
            'edges.*.weight.required' => 'Each edge must have a weight.',
        ];
    }
}
