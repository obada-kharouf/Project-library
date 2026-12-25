<?php

namespace App\Console\Commands;

use App\Actions\Notifications\RemindDueOrdersAction;
use Illuminate\Console\Command;

class RemindBorrowers extends Command
{
    protected $signature = 'library:remind';

    protected $description = 'Notify readers daily about books that are due within three days or overdue';

    public function handle(RemindDueOrdersAction $action): int
    {
        $action();

        return self::SUCCESS;
    }
}
