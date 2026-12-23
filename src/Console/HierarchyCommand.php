<?php

namespace SuperAdmin\Admin\Console;

use Illuminate\Console\Command;
use SuperAdmin\Admin\Facades\Admin;

class HierarchyCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'admin:hierarchy
        {--enable : Turn the user hierarchy on}
        {--disable : Turn the user hierarchy off}
        {--permissions= : Default for inheriting permissions: on or off}
        {--rows= : Default for inheriting grid rows: on or off}
        {--users= : Default for limiting the users page: on or off}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Show or change the user hierarchy switches';

    public function handle(): int
    {
        $hierarchy = Admin::hierarchy();

        if (! $hierarchy->canStore()) {
            $this->error('The hierarchy columns are missing. Run "php artisan admin:upgrade".');

            return self::FAILURE;
        }

        $changes = [];

        if ($this->option('enable') || $this->option('disable')) {
            $changes['enable'] = ! $this->option('disable');
        }

        foreach (['permissions', 'rows', 'users'] as $name) {
            $value = $this->option($name);

            if ($value === null) {
                continue;
            }

            if (! in_array($value, ['on', 'off'], true)) {
                $this->error("Give --{$name} the value on or off.");

                return self::FAILURE;
            }

            $changes[$name] = $value === 'on';
        }

        if ($changes) {
            $hierarchy->saveSettings($changes);
        }

        $rows = [];

        foreach ($hierarchy->settings() as $name => $value) {
            $rows[] = [$name, $value ? 'on' : 'off'];
        }

        $this->table(['Switch', 'Value'], array_merge($rows, [['Top user', $hierarchy->rootId() ?? '-'], ['Users', count($hierarchy->parents())]]));

        return self::SUCCESS;
    }
}
