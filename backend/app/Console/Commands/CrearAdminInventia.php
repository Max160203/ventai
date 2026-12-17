<?php

namespace App\Console\Commands;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Throwable;

class CrearAdminInventia extends Command
{
    protected $signature = 'inventia:crear-admin';

    protected $description = 'Crea el usuario administrador general de InventIA';

    public function handle(): int
    {
        $nombres = $this->ask('Nombres');
        $apellidos = $this->ask('Apellidos');
        $usuario = $this->ask('Nombre de usuario');
        $correo = $this->ask('Correo');
        $password = $this->secret('Contraseña');

        try {
            $validator = Validator::make([
                'nombres' => $nombres,
                'apellidos' => $apellidos,
                'usuario' => $usuario,
                'correo' => $correo,
                'password' => $password,
            ], [
                'nombres' => ['required', 'string', 'max:100'],
                'apellidos' => ['required', 'string', 'max:100'],
                'usuario' => ['required', 'string', 'max:100', 'unique:pgsql.usuarios,usuario'],
                'correo' => ['required', 'email', 'max:150', 'unique:pgsql.usuarios,correo'],
                'password' => ['required', 'string', 'min:12'],
            ]);

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->error($error);
                }

                return self::FAILURE;
            }

            $creado = DB::connection('pgsql')->transaction(function () use (
                $nombres,
                $apellidos,
                $usuario,
                $correo,
                $password,
            ): bool {
                $rol = Rol::on('pgsql')->where('nombre', 'ADMIN_GENERAL')->first();

                if (! $rol) {
                    return false;
                }

                Usuario::on('pgsql')->create([
                    'id_rol' => $rol->id_rol,
                    'id_sucursal' => null,
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                    'usuario' => $usuario,
                    'correo' => $correo,
                    'password_hash' => Hash::make($password),
                    'estado' => 'ACTIVO',
                ]);

                return true;
            });

            if (! $creado) {
                $this->error('No existe el rol ADMIN_GENERAL en la base de datos.');

                return self::FAILURE;
            }
        } catch (Throwable $exception) {
            report($exception);
            $this->error('No se pudo validar o crear el administrador usando la conexión pgsql. Verifica la conexión e inténtalo nuevamente.');

            return self::FAILURE;
        }

        $this->info("Administrador general '$usuario' creado correctamente.");

        return self::SUCCESS;
    }
}
