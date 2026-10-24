<?php

use App\Models\User;

test('sign-ups can be restricted to company domains', function () {
    config(['notado.allowed_email_domains' => ['acme.com']]);

    $this->post(route('register.store'), [
        'name' => 'Pessoa de Fora',
        'email' => 'pessoa@gmail.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors(['email' => 'Use seu e-mail corporativo para criar a conta.']);

    $this->post(route('register.store'), [
        'name' => 'Pessoa da Acme',
        'email' => 'pessoa@ACME.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasNoErrors();

    expect(User::pluck('email')->all())->toBe(['pessoa@acme.com']);
});
