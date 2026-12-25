<?php

namespace Modules\Access\Filament\Pages;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Email and password only. Filament limits tries to 5 a minute for each IP address.
 */
class Login extends BaseLogin
{
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
        ]);
    }

    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        return [
            'email' => Str::lower(trim($data['email'])),
            'password' => $data['password'],
        ];
    }
}
