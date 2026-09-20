<?php
/**
 * Esta es una modificación de FacturaScripts\Plugins\Servicios\Model\Join\TrabajoServicio.php,
 * para adaptarlo a las necesidades del plugin TallerVehiculos.
 * 
 * This file is part of TallerVehiculos plugin for FacturaScripts
 * Copyright (C) 2020-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Plugins\TallerVehiculos\Model\Join;

use FacturaScripts\Core\Model\Base\JoinModel;
//use FacturaScripts\Core\Tools;

use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Dinamic\Model\TrabajoAT;
use FacturaScripts\Plugins\Servicios\Model\Join\TrabajoServicio as parentClass;

/**
 * Description of TrabajoServicio
 * 
 * @author Daniel Fernández Giménez      <contacto@danielfg.es>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 * - añade descuento
 */

class TrabajoServicio extends parentClass
{
    /**
     * @return array
     */
    protected function getFields(): array
    {
        return [
            'cantidad' => 'serviciosat_trabajos.cantidad',
            'codagente' => 'serviciosat_trabajos.codagente',
            'descripcion' => 'serviciosat_trabajos.descripcion',
            'estado' => 'serviciosat_trabajos.estado',
            'fechafin' => 'serviciosat_trabajos.fechafin',
            'fechainicio' => 'serviciosat_trabajos.fechainicio',
            'horafin' => 'serviciosat_trabajos.horafin',
            'horainicio' => 'serviciosat_trabajos.horainicio',
            'idservicio' => 'serviciosat_trabajos.idservicio',
            'idtrabajo' => 'serviciosat_trabajos.idtrabajo',
            'nick' => 'serviciosat_trabajos.nick',
            'observaciones' => 'serviciosat_trabajos.observaciones',
            'precio' => 'serviciosat_trabajos.precio',
            'referencia' => 'serviciosat_trabajos.referencia',
            'dtopor' => 'serviciosat_trabajos.dtopor',
            'codcliente' => 'serviciosat.codcliente',
            'codigo' => 'serviciosat.codigo',
        ];
    }
}