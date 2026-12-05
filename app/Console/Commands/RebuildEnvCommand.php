<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\AsCommand;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Artisan;

#[AsCommand(name: 'app:rebuild-env', description: 'Rebuild local/dev environment: clear caches, migrate:fresh and seed.\n\nUsage examples:\n  php artisan app:rebuild-env\n  php artisan app:rebuild-env --no-seed\n  php artisan app:rebuild-env --force')]
class RebuildEnvCommand extends Command
{
    protected $signature = 'app:rebuild-env '
        .'{--no-seed : Skip database seeders} '
        .'{--force : Force run even in production environments}';

    public function handle(): int
    {
        $noSeed = (bool) $this->option('no-seed');
        $force = (bool) $this->option('force');

        // Safety guard for production/CI
        $isProduction = App::environment('production') || (config('app.env') === 'production');
        if ($isProduction && ! $force) {
            $this->error('Refusing to run in production without --force.');

            return self::FAILURE;
        }

        $this->info('Clearing caches...');
        if ($this->callAndReport('cache:clear') !== 0) {
            return self::FAILURE;
        }
        if ($this->callAndReport('config:clear') !== 0) {
            return self::FAILURE;
        }

        $this->info('Refreshing database (migrate:fresh)...');
        if ($this->callAndReport('migrate:fresh', ['--force' => true]) !== 0) {
            return self::FAILURE;
        }

        if (! $noSeed) {
            $this->info('Seeding database (db:seed)...');
            if ($this->callAndReport('db:seed', ['--force' => true]) !== 0) {
                return self::FAILURE;
            }
        } else {
            $this->line('Skipping seed as requested (--no-seed).');
        }

        $this->info('Environment rebuild completed successfully.');

        return self::SUCCESS;
    }

    /**
     * Call an Artisan command and stream its result to the console.
     */
    protected function callAndReport(string $command, array $parameters = []): int
    {
        $this->line(sprintf('> php artisan %s%s', $command, $parameters ? ' '.$this->formatParamsForEcho($parameters) : ''));
        $code = Artisan::call($command, $parameters);
        $output = trim(Artisan::output());
        if ($output !== '') {
            $this->line($output);
        }
        if ($code !== 0) {
            $this->error(sprintf('Command "%s" failed with exit code %d.', $command, $code));
        }

        return (int) $code;
    }

    protected function formatParamsForEcho(array $params): string
    {
        $parts = [];
        foreach ($params as $k => $v) {
            if (is_bool($v)) {
                if ($v) {
                    $parts[] = $k;
                } // e.g., --force
            } else {
                $parts[] = $k.'='.(string) $v;
            }
        }

        return implode(' ', $parts);
    }
}
