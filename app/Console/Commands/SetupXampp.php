<?php

namespace App\Console\Commands;

use Dotenv\Dotenv;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SetupXampp extends Command
{
    protected $signature = 'library:setup-xampp';

    protected $description = 'Connect this local installation to project_library in XAMPP and run pending migrations';

    public function handle(): int
    {
        if (app()->configurationIsCached()) {
            $this->error('Run php artisan config:clear first, then retry.');

            return self::FAILURE;
        }
        if (! app()->environment('local') && File::exists(base_path('.env'))) {
            $this->error('This command is only for local XAMPP installations.');

            return self::FAILURE;
        }

        $path = base_path('.env');
        $exists = File::exists($path);
        $original = File::get($exists ? $path : base_path('.env.example'));
        $env = Dotenv::parse($original);
        $connection = config('database.connections.mariadb');
        if ($connection['url'] || $connection['unix_socket'] || ! in_array($connection['host'], ['127.0.0.1', 'localhost'], true)) {
            $this->error('Expected a local TCP connection. Check DB_HOST, DB_URL and DB_SOCKET.');

            return self::FAILURE;
        }
        if (! extension_loaded('pdo_mysql')) {
            $this->error('Enable pdo_mysql in the PHP configuration used by the command line.');

            return self::FAILURE;
        }

        $settings = [
            'DB_CONNECTION' => 'mariadb',
            'DB_HOST' => '127.0.0.1',
            'DB_PORT' => (int) $connection['port'],
            'DB_DATABASE' => 'project_library',
        ];
        if (empty($env['APP_KEY'])) {
            $settings['APP_KEY'] = 'base64:'.base64_encode(Encrypter::generateKey(config('app.cipher')));
        }
        $contents = $original;
        $eol = str_contains($contents, "\r\n") ? "\r\n" : "\n";
        foreach ($settings as $key => $value) {
            $pattern = '/^[ \t]*(?:export[ \t]+)?'.$key.'[ \t]*=[^\r\n]*/m';
            $contents = preg_replace($pattern, $key.'='.$value, $contents, -1, $count);
            if (! $count) {
                $contents = rtrim($contents, "\r\n").$eol.$key.'='.$value.$eol;
            }
        }

        config([
            'database.default' => 'mariadb',
            'database.connections.mariadb.host' => $settings['DB_HOST'],
            'database.connections.mariadb.database' => $settings['DB_DATABASE'],
            'database.connections.mariadb.port' => $settings['DB_PORT'],
        ]);
        DB::purge('mariadb');
        $this->info('MariaDB at 127.0.0.1:'.$settings['DB_PORT'].' / project_library');
        if ($this->call('migrate', ['--database' => 'mariadb', '--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }
        foreach (['users', 'categories', 'books', 'orders', 'order_items', 'favorites', 'library_notifications', 'personal_access_tokens'] as $table) {
            if (! Schema::connection('mariadb')->hasTable($table)) {
                $this->error("Missing table: {$table}. Check the migration history.");

                return self::FAILURE;
            }
        }
        if (! $exists || $contents !== $original) {
            if ($exists) {
                $backup = $path.'.xampp-'.bin2hex(random_bytes(5));
                if (! File::copy($path, $backup)) {
                    $this->error('Could not back up .env. Local settings were not changed.');

                    return self::FAILURE;
                }
                $this->line('Previous settings: '.basename($backup));
            }
            File::replace($path, $contents, 0600);
        }
        $this->info('Ready: project_library. Refresh phpMyAdmin and expand project_library.');

        return self::SUCCESS;
    }
}
