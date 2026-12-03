<?php
// database/seeders/ParroquiasYaracuySeeder.php

namespace Database\Seeders;

use App\Models\Municipio;
use App\Models\Parroquia;
use Illuminate\Database\Seeder;

class ParroquiasYaracuySeeder extends Seeder
{
    public function run(): void
    {
        $municipios = Municipio::whereHas('estado', function($q) {
            $q->where('nombre', 'Yaracuy');
        })->get();

       $parroquias = [
    'Arístides Bastidas' => ['Arístides Bastidas'],
    'Bolívar'            => ['Bolívar'],
    'Bruzual'            => ['Chivacoa', 'Campo Elías'],
    'Cocorote'           => ['Cocorote'],
    'Independencia'      => ['Independencia'],
    'José Antonio Páez'  => ['José Antonio Páez'],
    'La Trinidad'        => ['La Trinidad'],
    'Manuel Monge'       => ['Manuel Monge'],
    'Nirgua'             => ['Nirgua', 'Salóm', 'Temerla'],
    'Peña'               => ['Yaritagua', 'San Andrés'],
    'San Felipe'         => ['San Felipe', 'Albarico', 'San Javier'],
    'Sucre'              => ['Sucre'],
    'Urachiche'          => ['Urachiche'],
    'Veroes'             => ['Farriar', 'El Guayabo'],
];

        $total = 0;
        foreach ($parroquias as $municipioNombre => $lista) {
            $municipio = $municipios->firstWhere('nombre', $municipioNombre);
            if (!$municipio) continue;

            foreach ($lista as $nombre) {
                Parroquia::updateOrCreate(
                    ['municipio_id' => $municipio->id, 'nombre' => $nombre],
                    ['activo' => true]
                );
                $total++;
            }
        }

        $this->command->info('✅ ' . $total . ' parroquias de Yaracuy creadas');
    }
}
