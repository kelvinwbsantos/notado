<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'email' => [...$this->emailRules(), $this->allowedDomainRule()],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }

    /**
     * Restrict sign-ups to the company's e-mail domains, when configured.
     */
    private function allowedDomainRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            /** @var list<string> $domains */
            $domains = config('notado.allowed_email_domains');
            $domain = strtolower((string) str($value)->afterLast('@'));

            if ($domains !== [] && ! in_array($domain, $domains, true)) {
                $fail('Use seu e-mail corporativo para criar a conta.');
            }
        };
    }
}
