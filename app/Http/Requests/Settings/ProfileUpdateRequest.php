<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfileUpdateRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Accept the birthday as "DD/MM" and store it as "MM-DD".
     */
    protected function prepareForValidation(): void
    {
        $birthday = trim($this->string('birthday')->toString());

        if (preg_match('#^(\d{1,2})/(\d{1,2})$#', $birthday, $matches)) {
            $birthday = sprintf('%02d-%02d', $matches[2], $matches[1]);
        }

        $this->merge(['birthday' => $birthday === '' ? null : $birthday]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->profileRules($this->user()->id),
            'birthday' => ['nullable', 'string', function (string $attribute, mixed $value, Closure $fail) {
                // 2024 is a leap year, so 29/02 is accepted.
                if (! is_string($value) || ! preg_match('/^(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[1], (int) $m[2], 2024)) {
                    $fail('Informe o aniversário como dia e mês, por exemplo 25/10.');
                }
            }],
        ];
    }
}
