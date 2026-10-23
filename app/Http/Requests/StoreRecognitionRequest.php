<?php

namespace App\Http\Requests;

use App\Enums\Visibility;
use App\Models\RecognitionTrigger;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRecognitionRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_id' => ['required', 'integer', Rule::exists('users', 'id'), Rule::notIn([$this->user()?->id])],
            'title' => ['nullable', 'string', 'max:100'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'values' => ['required', 'array', 'min:1'],
            'values.*' => ['integer', 'distinct', Rule::exists('culture_values', 'id')],
            'visibility' => ['required', Rule::enum(Visibility::class)],
            'trigger_id' => ['nullable', 'integer', Rule::exists('recognition_triggers', 'id')],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('trigger_id')) {
                    return;
                }

                $trigger = RecognitionTrigger::find($this->integer('trigger_id'));

                /** @var User $user */
                $user = $this->user();

                if ($trigger === null
                    || $trigger->user_id !== $this->integer('recipient_id')
                    || $user->cannot('update', $trigger)) {
                    $validator->errors()->add('trigger_id', 'Esta oportunidade não pertence à pessoa escolhida ou já foi resolvida.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recipient_id.required' => 'Escolha quem você quer reconhecer.',
            'recipient_id.not_in' => 'Você não pode reconhecer a si mesmo.',
            'title.max' => 'O título pode ter até 100 caracteres.',
            'message.required' => 'Conte o que essa pessoa fez.',
            'message.min' => 'Escreva ao menos 10 caracteres.',
            'message.max' => 'A mensagem pode ter até 2000 caracteres.',
            'values.required' => 'Selecione ao menos um valor.',
            'values.min' => 'Selecione ao menos um valor.',
            'visibility.required' => 'Escolha quem pode ver.',
        ];
    }
}
