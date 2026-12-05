<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateOwner extends Command
{
    protected $signature = 'library:owner {phone} {--name=Library Owner} {--generate : Generate a random password}';

    protected $description = 'Create a new library owner without changing existing accounts';

    public function handle(): int
    {
        $password = $this->option('generate') ? Str::password(24) : $this->secret('Password');
        $data = ['phone' => Phone::normalize($this->argument('phone')), 'name' => $this->option('name'), 'password' => $password];
        $validation = Validator::make($data, ['phone' => ['required', Phone::RULE, 'unique:users'], 'name' => 'required|string|max:255', 'password' => 'required|string|min:8|max:72']);
        if ($validation->fails()) {
            $this->error($validation->errors()->first());

            return self::FAILURE;
        }
        $user = new User($data);
        $user->role = 'owner';
        $user->save();
        if ($this->option('generate')) {
            $this->line($password);
        }

        return self::SUCCESS;
    }
}
