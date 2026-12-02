<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Exception, RuntimeException;

class FormacionInicialSeeder extends Seeder
{
    /**
     * Datos obligatorios para las tablas de formación
     */
    private $_tablas_iniciales = [
        "estado_curso",
        "estado_matricula",
        "estado_oferta",
        "familia_profesional",
        "nivel_curso",
        "tipo_iva",
        "unidad_servicio"
    ];

    public function run(): void
    {
        // Comprobación de tablas
        foreach ($this->_tablas_iniciales as $tabla) {
            if (!Schema::hasTable($tabla)) {
                throw new RuntimeException("La tabla {$tabla} no existe, es necesario ejecutar las migraciones");
            }
        }

        DB::transaction(function (): void {
            // Los datos de cada tabla
            $datos_estado_curso = [
                [1, 'ALTA'],
                [2, 'BAJA']
            ];
            $datos_estado_matricula = [
                [0, 'EN CURSO'],
                [1, 'ACEPTADA'],
                [2, 'CANCELADA']
            ];
            $datos_estado_oferta = [
                [1, 'BORRADOR'],
                [2, 'ENVIADO'],
                [3, 'ACEPTADO'],
                [4, 'RECHAZADO'],
                [5, 'SUSTITUIDO']
            ];
            $datos_familia_profesional = [
                [1, 'AGA', 'Agraria'],
                [2, 'AFD', 'Actividades Físicas y Deportivas'],
                [3, 'ADG', 'Administración y Gestión'],
                [4, 'ARG', 'Artes Gráficas'],
                [5, 'ART', 'Artes y Artesanías'],
                [6, 'COM', 'Comercio y Marketing'],
                [7, 'EOC', 'Edificación y Obra Civil'],
                [8, 'ELE', 'Electricidad y Electrónica'],
                [9, 'ENA', 'Energía y Agua'],
                [10, 'FME', 'Fabricación Mecánica'],
                [11, 'HOT', 'Hostelería y Turismo'],
                [12, 'IFC', 'Informática y Comunicaciones'],
                [13, 'IMA', 'Instalación y Mantenimiento'],
                [14, 'IMP', 'Imagen Personal'],
                [15, 'IMS', 'Imagen y Sonido'],
                [16, 'INA', 'Industrias Alimentarias'],
                [17, 'MAM', 'Madera, Mueble y Corcho'],
                [18, 'MAP', 'Marítimo-Pesquera'],
                [19, 'QUI', 'Química'],
                [20, 'SAN', 'Sanidad'],
                [21, 'SEA', 'Seguridad y Medio Ambiente'],
                [22, 'SSC', 'Servicios Socioculturales y a la Comunidad'],
                [23, 'TCP', 'Textil, Confección y Piel'],
                [24, 'TMV', 'Transporte y Mantenimiento de Vehículos'],
                [25, 'VIC', 'Vidrio y Cerámica'],
                [99, '-', 'Otros']
            ];
            $datos_nivel_curso = [
                [0, '-'],
                [1, 'NIVEL 1'],
                [2, 'NIVEL 2'],
                [3, 'NIVEL 3']
            ];
            $datos_tipo_iva = [
                [1, 'general', 21],
                [2, 'reducido', 10],
                [3, 'superreducido', 4],
                [4, 'exento', 0],
                [5, 'especial', 5]
            ];
            $datos_unidad_servicio = [
                [1, 'hora'],
                [2, 'dia'],
                [3, 'alumno'],
                [4, 'alumno_dia'],
                [5, 'alumno_hora'],
                [6, 'grupo'],
                [7, 'ud']
            ];
            // Cada tabla se referencia a sus datos
            $tablas = [
                $this->_tablas_iniciales[0] => $datos_estado_curso,
                $this->_tablas_iniciales[1] => $datos_estado_matricula,
                $this->_tablas_iniciales[2] => $datos_estado_oferta,
                $this->_tablas_iniciales[3] => $datos_familia_profesional,
                $this->_tablas_iniciales[4] => $datos_nivel_curso,
                $this->_tablas_iniciales[5] => $datos_tipo_iva,
                $this->_tablas_iniciales[6] => $datos_unidad_servicio,
            ];
            // Listado de tablas
            try {
                foreach ($tablas as $tabla => $datos) {
                    // Borrado inicial
                    DB::table($tabla)->delete();
                    // Nombre de las columnas
                    $columnas = Schema::getColumnListing($tabla);
                    // Inserciones de datos en la tabla
                    foreach ($datos as $fila) {
                        // Columnas que se insertarán
                        $tupla = [];
                        for ($i = 0; $i < sizeof($fila); $i++) {
                            $tupla[$columnas[$i]] = $fila[$i];
                        }
                        // Inserción
                        DB::table($tabla)->insert($tupla);
                    }
                }
            } catch (Exception $e) {
                dd($e);
            }
        });
    }
}
