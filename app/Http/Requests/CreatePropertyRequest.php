<?php

namespace App\Http\Requests;

use App\Enums\AreaUnit;
use App\Enums\PropertyPurpose;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreatePropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'location_id' => ['required', 'exists:locations,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'property_type' => [
                'required',
                'string',
                'in:house,flat,residential_plot,commercial_plot,commercial_building,farmhouse,shop,office,penthouse,warehouse,plot_file',
            ],
            'purpose' => ['required', new Enum(PropertyPurpose::class)],
            'price' => ['required', 'numeric', 'min:1'],
            'currency' => ['nullable', 'string', 'max:10'],
            'size' => ['required', 'numeric', 'min:0.1'],
            'size_unit' => ['required', new Enum(AreaUnit::class)],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'furnishing' => ['nullable', 'in:unfurnished,semi_furnished,furnished'],
            'construction_status' => ['nullable', 'in:under_construction,ready,grey_structure,balloted,possession_available'],
            'address_details' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'is_public' => ['nullable', 'boolean'],
            'assigned_agent_id' => ['nullable', 'exists:users,id'],
            'amenity_ids' => ['nullable', 'array'],
            'amenity_ids.*' => ['exists:amenities,id'],
            'media' => ['nullable', 'array'],
            'media.*.url' => ['required', 'string'],
            'media.*.type' => ['nullable', 'in:image,video_tour,floor_plan,document'],
            'features' => ['nullable', 'array'],
        ];
    }
}

