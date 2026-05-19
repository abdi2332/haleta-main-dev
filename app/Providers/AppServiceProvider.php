<?php

namespace App\Providers;

use App\Console\Commands\Module\MakeModuleControllerCommand;
use App\Console\Commands\Module\MakeModuleFactoryCommand;
use App\Console\Commands\Module\MakeModuleMigrationCommand;
use App\Console\Commands\Module\MakeModuleModelCommand;
use App\Console\Commands\Module\MakeModuleSeederCommand;
use App\Console\Commands\Module\ModuleFrontendCommand;
use App\Console\Commands\Module\ModuleListCommand;
use App\Console\Commands\Module\ModuleToggleCommand;
use App\Console\Commands\ModuleMigrateAllCommand;
use App\Console\Commands\ModuleMigrateBatchRollbackCommand;
use App\Console\Commands\ModuleMigrateCommand;
use App\Console\Commands\ModuleMigrateRollbackAllCommand;
use App\Console\Commands\ModuleMigrateRollbackCommand;
use App\Console\Commands\ModuleMigrationStatusCommand;
use App\Services\ModuleFrontendService;
use App\Validation\CustomValidator;
use Carbon\Carbon;
use Helper\Field\Field;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider {
    /**
     * Register any application services.
     */

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {
        if (class_exists(Passport::class)) {
            Passport::tokensExpireIn(
                Carbon::now()->addDays(ACCESS_TOKEN_EXPIRE_DAYS)
            );

            Passport::refreshTokensExpireIn(
                Carbon::now()->addDays(REFRESH_TOKEN_EXPIRE_DAYS)
            );
        }

        // Register module commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                MakeModuleModelCommand::class,
                MakeModuleMigrationCommand::class,
                MakeModuleControllerCommand::class,
                MakeModuleSeederCommand::class,
                MakeModuleFactoryCommand::class,
                ModuleMigrateCommand::class,
                ModuleMigrateRollbackCommand::class,
                ModuleMigrateBatchRollbackCommand::class,
                ModuleMigrateRollbackAllCommand::class,
                ModuleMigrateAllCommand::class,
                ModuleMigrationStatusCommand::class,
                ModuleListCommand::class,
                ModuleToggleCommand::class,
                ModuleFrontendCommand::class,
            ]);
        }


        // Register module frontend paths
        ModuleFrontendService::registerModuleFrontendPaths();

        // Register Field Macros
        Field::registerMacros();

        Validator::resolver(function ($translator, $data, $rules, $messages, $attributes) {
            return new CustomValidator($translator, $data, $rules, $messages, $attributes);
        });
    }
}
