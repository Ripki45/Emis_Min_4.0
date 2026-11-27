<?php

namespace App\Http\Requests\Emis;

use App\Models\RdmScore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRdmScoresRequest extends FormRequest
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
        return [
            'scores' => ['required', 'array'],
            'scores.*.subject' => ['required', 'string', Rule::in(RdmScore::SUBJECTS_MI)],
            'scores.*.semester' => ['required', 'integer', 'min:1', 'max:12'],
            'scores.*.score' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scores.*.score.numeric' => 'Nilai RDM harus berupa angka.',
            'scores.*.score.min' => 'Nilai RDM minimal 0.',
            'scores.*.score.max' => 'Nilai RDM maksimal 100.',
        ];
    }
}