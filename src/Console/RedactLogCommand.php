<?php

namespace SuperAdmin\Admin\Console;

use Illuminate\Console\Command;
use SuperAdmin\Admin\Auth\Database\OperationLog;
use SuperAdmin\Admin\Auth\SensitiveData;

class RedactLogCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $signature = 'admin:redact-log {--dry-run : Only count the entries that hold a secret}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mask passwords, two-factor codes and tokens that older versions wrote to the operation log';

    public function handle(): int
    {
        $found = 0;

        OperationLog::query()->select(['id', 'path', 'input'])->chunkById(500, function ($logs) use (&$found) {
            foreach ($logs as $log) {
                $input = json_decode((string) $log->input, true);

                if (is_array($input)) {
                    $safe = SensitiveData::redactRequest((string) $log->path, $input);

                    if ($safe === $input) {
                        continue;
                    }
                } elseif (preg_match('/passw|secret|token|recovery_code/i', (string) $log->input)) {
                    // Cut off by the column size, so it cannot be masked field by field.
                    $safe = ['input' => SensitiveData::MASK];
                } else {
                    continue;
                }

                $found++;

                if (! $this->option('dry-run')) {
                    OperationLog::query()->whereKey($log->id)->toBase()->update(['input' => json_encode($safe)]);
                }
            }
        });

        $this->info($this->option('dry-run')
            ? "{$found} operation log entries hold a secret."
            : "{$found} operation log entries masked.");

        return self::SUCCESS;
    }
}
