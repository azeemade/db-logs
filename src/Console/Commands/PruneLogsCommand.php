<?php

namespace Azeemade\DbLogs\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Azeemade\DbLogs\Models\DbLog; // Added this use statement

class PruneLogsCommand extends Command
{
    protected $signature = 'db-logs:prune {--days= : Override configured retention days}';
    protected $description = 'Prune old logs from the database';

    public function handle()
    {
        $enabled = config('db-logs.pruning.enabled', true);

        if (!$enabled) {
            $this->info('Pruning disabled.');
            return;
        }

        $days = $this->option('days') ?? config('db-logs.pruning.days', 60);

        if (!is_numeric($days) || $days < 0) {
            $this->error('Invalid days value.');
            return 1;
        }

        $count = DbLog::where('created_at', '<', now()->subDays((int) $days))->delete();
        $this->info("Pruned {$count} log entries older than {$days} days.");

        return 0;
    }
}
