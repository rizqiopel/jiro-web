<?php

namespace App\Console\Commands;

use App\Support\Presets\PresetManager;
use Database\Seeders\Presets\BlogPresetSeeder;
use Database\Seeders\Presets\MadrasahPresetSeeder;
use Illuminate\Console\Command;

class SwitchPresetCommand extends Command
{
    protected $signature = 'jiro:preset
        {preset? : Preset key to activate (blog, madrasah, portfolio, toko)}
        {--seed : Seed starter sample content for the selected preset}
        {--write-env : Persist JIRO_PRESET to the environment file even during tests}';

    protected $description = 'Inspect or switch the active Jiro Web niche preset (JIRO_PRESET).';

    public function handle(PresetManager $presets): int
    {
        $requested = $this->argument('preset');

        if (! is_string($requested) || trim($requested) === '') {
            $current = $presets->current();
            $this->info("Active preset: {$current['key']} ({$current['label']})");
            $this->line("Theme skin: {$current['theme']}");
            $this->line("Organization schema: {$current['organization_schema']}");
            $this->line("Status: {$current['status']}");
            $this->line('Features: '.implode(', ', $current['features']));

            return self::SUCCESS;
        }

        $target = strtolower(trim($requested));

        if (! $presets->isValid($target)) {
            $valid = implode(', ', $presets->keys());
            $this->error("Invalid preset [{$requested}]. Available presets: {$valid}.");

            return self::FAILURE;
        }

        config(['jiro-presets.active' => $target]);

        $shouldWriteEnv = (bool) $this->option('write-env') || ! $this->laravel->runningUnitTests();
        if ($shouldWriteEnv) {
            $this->writeEnvironmentPreset($target);
        }

        $active = $presets->current();
        $this->info("Switched active preset to [{$active['key']}] ({$active['label']}).");
        $this->line("Theme skin: {$active['theme']} | Schema: {$active['organization_schema']}");

        if ($this->option('seed')) {
            $seederClass = match ($active['key']) {
                'madrasah' => MadrasahPresetSeeder::class,
                'blog' => BlogPresetSeeder::class,
                default => null,
            };

            if ($seederClass !== null) {
                $this->call('db:seed', ['--class' => $seederClass, '--no-interaction' => true]);
                $this->info("Seeded starter sample content for [{$active['key']}].");
            } else {
                $this->warn("No starter seeder is available yet for scaffold preset [{$active['key']}].");
            }
        }

        return self::SUCCESS;
    }

    private function writeEnvironmentPreset(string $preset): void
    {
        $envPath = $this->laravel->environmentFilePath();

        if (! is_file($envPath) || ! is_writable($envPath)) {
            return;
        }

        $contents = file_get_contents($envPath);
        if (! is_string($contents)) {
            return;
        }

        if (preg_match('/^JIRO_PRESET=.*$/m', $contents) === 1) {
            $updated = preg_replace('/^JIRO_PRESET=.*$/m', "JIRO_PRESET={$preset}", $contents);
        } else {
            $separator = str_ends_with($contents, "\n") ? '' : PHP_EOL;
            $updated = $contents.$separator."JIRO_PRESET={$preset}".PHP_EOL;
        }

        if (is_string($updated)) {
            file_put_contents($envPath, $updated);
        }
    }
}
