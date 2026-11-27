<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\KitchenStation;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Command\Command as SymfonyCommand;

class PreflightCommand extends Command
{
    protected $signature = 'app:preflight';

    protected $description = 'Verifica que la instalación esté lista para producción';

    public function handle(): int
    {
        $this->info('Verificación previa al lanzamiento — Leo Restaurant');
        $this->newLine();

        $failures = 0;

        $checks = [
            'APP_KEY configurada' => ! empty(config('app.key')),
            'Conexión a base de datos' => $this->databaseWorks(),
            'Tablas principales' => $this->mainTablesExist(),
            'Almacenamiento enlazado' => File::exists(public_path('storage')),
            'Assets compilados' => File::exists(public_path('build/manifest.json')),
            'Directorios escribibles' => $this->directoriesAreWritable(),
            'Métodos de pago cargados' => PaymentMethod::query()->exists(),
            'Estaciones de cocina cargadas' => KitchenStation::query()->exists(),
            'Administrador activo' => User::query()->where('role', UserRole::Admin->value)->where('is_active', true)->exists(),
        ];

        foreach ($checks as $label => $ok) {
            $this->line(sprintf(
                '  %-32s %s',
                $label,
                $ok ? '<info>OK</info>' : '<error>FALLO</error>',
            ));

            if (! $ok) {
                $failures++;
            }
        }

        if (App::isProduction() && config('app.debug')) {
            $this->warn('  APP_DEBUG está activo en producción.');
            $failures++;
        }

        if (! App::isProduction()) {
            $this->comment('  Entorno no productivo: se omiten comprobaciones de producción.');
        }

        if (config('fiscal.enabled')) {
            $this->warn('  Fiscal aparece habilitado: confirme homologación y adaptador real.');
        } else {
            $this->line('  '.sprintf('%-32s', 'Emisión fiscal').'<comment>DESHABILITADA (correcto)</comment>');
        }

        $this->newLine();

        if ($failures > 0) {
            $this->error("Verificación terminada con {$failures} problema(s).");

            return SymfonyCommand::FAILURE;
        }

        $this->info('Verificación completada sin fallos.');

        return SymfonyCommand::SUCCESS;
    }

    private function databaseWorks(): bool
    {
        try {
            DB::select('select 1');

            return true;
        } catch (\Throwable $exception) {
            return false;
        }
    }

    private function mainTablesExist(): bool
    {
        $tables = [
            'users',
            'restaurant_profiles',
            'categories',
            'products',
            'dining_tables',
            'table_sessions',
            'orders',
            'payments',
            'kitchen_tickets',
        ];

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    private function directoriesAreWritable(): bool
    {
        return is_writable(storage_path('framework'))
            && is_writable(base_path('bootstrap/cache'));
    }
}
