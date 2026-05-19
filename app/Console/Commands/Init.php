<?php

namespace App\Console\Commands;

use App\Services\ModuleDiscoveryService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use ReflectionClass;

class Init extends Command {
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'qelem:init';
    protected $phpArtisan = 'php artisan ';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'It will initialize the project for the first time';

    /**
     * Execute the console command.
     */
    public function handle() {
        passthru('composer dump-autoload');
        $this->cleanOtherModulesTable();
        $this->artisan('migrate:fresh');
        $this->ensureMigrationTableExists();
        $this->artisan('module:migrate:rollback-all --force');
        $this->artisan('module:migrate:all --force');
        $this->artisan('db:seed');
        $this->artisan('passport:keys --force');
        $this->registerPassportPersonalClients();
        $this->artisan('optimize:clear');

        $this->info('INITIATED');
    }

    protected function cleanOtherModulesTable(): void {

        $modules = ModuleDiscoveryService::getModulesInOrder();
        foreach ($modules as $module) {
            $possibleConnectionClass = "Module\\{$module}\\Constants\\{$module}Constant";
            if (class_exists($possibleConnectionClass)) {
                $possibleConnectionName = strtoupper($module) . "_MODULE_DATABASE_CONNECTION";
                $ref = new ReflectionClass($possibleConnectionClass);
                if ($ref->hasConstant($possibleConnectionName)) {
                    $connection = $ref->getConstant($possibleConnectionName);
                    $this->dropAllTablesInConnection($connection);
                }
            }
        }
    }

    /**
     * Drop all tables in the specified database connection
     *
     * @param string $connectionName
     * @return void
     */
    protected function dropAllTablesInConnection(string $connectionName): void {
        try {
            $connection = DB::connection($connectionName);

            $tables = $connection->select("
                SELECT tablename 
                FROM pg_tables 
                WHERE schemaname = 'public'
            ");

            foreach ($tables as $table) {
                $connection->statement("DROP TABLE IF EXISTS {$table->tablename} CASCADE");
            }

            $this->info("Dropped all tables in connection: {$connectionName}");
        } catch (Exception $e) {
            $this->warn("Failed to clean tables in connection {$connectionName}: " . $e->getMessage());
        }
    }

    /**
     * Runs an artisan command
     *
     * @param string $command
     * @return void
     */
    protected function artisan($command): void {
        passthru($this->phpArtisan . $command);
    }

    /**
     * Loads and egisters each auth provider
     *
     * @return void
     */
    protected function registerPassportPersonalClients(): void {
        $authProviders = array_keys(config('auth')['providers']);
        foreach ($authProviders as $provider) {
            $this->artisan('passport:client --personal --name=' . $provider . ' --provider=' . $provider);
        }
    }

    /**
     * Ensure the module migrations table exists
     *
     * @return void
     */
    protected function ensureMigrationTableExists(): void {
        try {
            if (!DB::getSchemaBuilder()->hasTable(MODULE_MIGRATION_TRACKING_TABLE)) {
                DB::getSchemaBuilder()->create(MODULE_MIGRATION_TRACKING_TABLE, function ($table) {
                    $table->id();
                    $table->string('module');
                    $table->string('migration');
                    $table->integer('batch');
                    $table->timestamp('executed_at');
                    $table->unique(['module', 'migration']);
                });
            }
        } catch (Exception $e) {
        }
    }
}
