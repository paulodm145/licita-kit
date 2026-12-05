<?php

namespace App\Modules\Radar\Http\Requests;

use App\Modules\Radar\Enums\PncpModality;
use App\Modules\Radar\Rules\ValidSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RadarSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'name' => [$required, 'string', 'max:120'],
            'keywords' => ['sometimes', 'array', 'max:30'],
            'keywords.*' => ['string', 'min:2', 'max:80'],
            'excluded_keywords' => ['sometimes', 'array', 'max:30'],
            'excluded_keywords.*' => ['string', 'min:2', 'max:80'],
            'ufs' => ['sometimes', 'array', 'max:27'],
            'ufs.*' => ['string', 'size:2', 'alpha'],
            'municipality_codes' => ['sometimes', 'array', 'max:50'],
            'municipality_codes.*' => ['digits:7'],
            'modalities' => ['sometimes', 'array', 'min:1'],
            'modalities.*' => ['integer', Rule::enum(PncpModality::class)],
            'min_value' => ['nullable', 'numeric', 'min:0'],
            'max_value' => ['nullable', 'numeric', 'min:0', 'gte:min_value'],
            'lookahead_days' => ['sometimes', 'integer', 'between:1,180'],
            'schedule' => [$required, 'string', new ValidSchedule],
            'notify' => ['sometimes', 'boolean'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = $this->validated();

        if (isset($data['ufs'])) {
            $data['ufs'] = array_values(array_unique(array_map('strtoupper', $data['ufs'])));
        }

        if ($this->isMethod('post')) {
            $data['modalities'] ??= PncpModality::defaults();
        }

        return $data;
    }
}
