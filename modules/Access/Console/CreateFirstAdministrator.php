<?php

namespace Modules\Access\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Modules\Access\Actions\CreateFirstSuperAdministrator;
use Modules\Access\Rules\UserRules;
use Modules\Shared\Exceptions\ActionRefused;

/**
 * The password is asked for without showing it, and is never accepted as an option,
 * because options stay in the shell history.
 */
#[Signature('admin:create-first')]
#[Description('Create the first Super Administrator')]
class CreateFirstAdministrator extends Command
{
    public function handle(CreateFirstSuperAdministrator $create): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command without --no-interaction: it asks for a password.');

            return self::FAILURE;
        }

        try {
            $create->requireNone();

            $data = $this->answers();
            $validator = Validator::make($data, [
                ...UserRules::identity(),
                'password' => ['required', 'confirmed', ...UserRules::password()],
            ]);

            if ($validator->fails()) {
                array_map($this->error(...), $validator->errors()->all());

                return self::FAILURE;
            }

            $user = $create->handle($data['name'], $data['email'], $data['password']);
        } catch (ActionRefused $refused) {
            $this->error($refused->getMessage());

            return self::FAILURE;
        }

        $this->info("Super Administrator {$user->email} is ready. Sign in at ".url('/admin').'.');

        return self::SUCCESS;
    }

    /**
     * @return array{name: string, email: string, password: string, password_confirmation: string}
     */
    private function answers(): array
    {
        return [
            'name' => trim((string) $this->ask('Name')),
            'email' => trim((string) $this->ask('Email')),
            'password' => (string) $this->secret('Password (10 or more, with letters and numbers)', false),
            'password_confirmation' => (string) $this->secret('Password again', false),
        ];
    }
}
