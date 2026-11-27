<?php

namespace App\Http\Requests\Emis;

use App\Models\RdmScore;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportRdmScoresRequest extends FormRequest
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
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.nisn' => ['required', 'string', 'max:20'],
            'rows.*.semester' => ['required', 'integer', 'min:1', 'max:12'],
            'rows.*.scores' => ['required', 'array'],
            'rows.*.scores.*.subject' => ['required', 'string', Rule::in(RdmScore::SUBJECTS_MI)],
            'rows.*.scores.*.score' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rows.required' => 'Tidak ada baris nilai valid yang dapat diimpor.',
            'rows.min' => 'Tidak ada baris nilai valid yang dapat diimpor.',
        ];
    }
}