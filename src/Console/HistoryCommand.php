<?php

namespace SuperAdmin\Admin\Console;

use Illuminate\Console\Command;
use SuperAdmin\Admin\Auth\Database\ChangeRecord;
use SuperAdmin\Admin\Facades\Admin;

class HistoryCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'admin:history
        {--prune= : Delete the entries older than this many days, with their deleted uploads}
        {--menu : Add the "Change history" item to the Admin menu}
        {--force : Prune without asking}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show the size of the change history, delete old entries or add its menu item';

    public function handle(): int
    {
        $history = Admin::history();

        if (! $history->canStore()) {
            $this->error(admin_text('history.not_migrated'));

            return self::FAILURE;
        }

        if ($this->option('menu')) {
            $this->installMenu();
        }

        if (($days = $this->option('prune')) !== null) {
            if (! ctype_digit((string) $days) || (int) $days < 1) {
                $this->error('Give --prune a number of days, such as --prune=365.');

                return self::FAILURE;
            }

            if (! $this->option('force') && ! $this->confirm("Delete the history older than {$days} days? Those changes can no longer be rolled back.")) {
                return self::SUCCESS;
            }

            $this->info($history->prune(now()->subDays((int) $days)).' entries deleted.');
        }

        $this->table(['Setting', 'Value'], [
            ['Recording', config('admin.history.enable', true) ? 'on' : 'off (history.enable is false)'],
            ['Entries', ChangeRecord::query()->count()],
            ['Oldest', ChangeRecord::query()->min('created_at') ?? '-'],
        ]);

        return self::SUCCESS;
    }

    protected function installMenu(): void
    {
        $menuModel = config('admin.database.menu_model');

        if ($menuModel::query()->where('uri', 'auth/history')->exists()) {
            $this->line('Menu item "Change history" already exists.');

            return;
        }

        $menuModel::query()->create([
            'parent_id' => $menuModel::query()->where('uri', 'auth/menu')->value('parent_id') ?? 0,
            'order' => (int) $menuModel::query()->max('order') + 1,
            'title' => 'Change history',
            'icon' => 'icon-undo',
            'uri' => 'auth/history',
        ]);
        $this->info('Menu item "Change history" added.');
    }
}
