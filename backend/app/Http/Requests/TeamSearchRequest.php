<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TeamSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $maxLength = (int) config('football.search.query_max_length');

        return [
            'q' => ['required', 'string', 'min:1', 'max:'.$maxLength],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('q') && is_string($this->query('q'))) {
            $this->merge([
                'q' => trim($this->query('q')),
            ]);
        }
    }
}
