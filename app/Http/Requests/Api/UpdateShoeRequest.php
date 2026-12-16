<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateShoeRequest extends FormRequest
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
        $requiredRule = $this->isMethod('PUT')
            ? 'required'
            : 'required_without_all:brand,type,size';

        return [
            'brand' => [$requiredRule, 'string', 'max:100'],
            'type' => [$requiredRule, 'string', 'max:100'],
            'size' => [$requiredRule, 'integer', 'min:20', 'max:50'],
        ];
    }
}
