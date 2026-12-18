<?php

namespace App\Modules\Leads\Requests;

class StorePublishPropertyRequest extends PublicLeadRequest
{
    public function rules(): array
    {
        return [
            ...$this->contactRules(),
            'photos' => ['bail', 'array', 'max:10', function ($attribute, $files, $fail) {
                $total = 0;
                foreach ($files as $file) {
                    if (! $file instanceof \Illuminate\Http\UploadedFile || ! $file->isValid()) {
                        return $fail(__('publish.invalid'));
                    }
                    $total += $file->getSize();
                    $size = @getimagesize($file->getRealPath());
                    if (! $size || $size[0] * $size[1] > 25000000 || $total > 35 * 1048576) {
                        return $fail(__('publish.invalid'));
                    }
                }
            }],
            'photos.*' => ['bail', 'file', 'max:8192', 'mimes:jpg,jpeg,png,webp'],
            'property_type_id' => ['required', 'integer', 'exists:property_types,id'],
            'operation_type' => ['required', 'in:sale,rent,temporary_rent'],
            'province_id' => ['required', 'integer', 'exists:provinces,id'],
            'location' => ['required', 'string', 'max:200'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:99'],
            'bathrooms' => ['nullable', 'numeric', 'min:0', 'max:99'],
            'area' => ['nullable', 'numeric', 'min:1', 'max:9999999'],
            'expected_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'currency' => ['required', 'in:USD,DOP'],
            'message' => ['nullable', 'string', 'max:5000'],
            'consent' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return ['photos.max' => __('publish.invalid'), 'photos.*.*' => __('publish.invalid')];
    }
}
