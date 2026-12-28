<?php
/**
 * This file is part of TallerVehiculos plugin for FacturaScripts
 * Copyright (C) 2017-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

use FacturaScripts\Core\Template\JoinModel;
use FacturaScripts\Dinamic\Model\AlbaranCliente;

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class LineaAlbaranClienteVehiculo extends JoinModel
{
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->setMasterModel(new AlbaranCliente());
    }

    protected function getFields(): array
    {
        return [
            'idalbaran'         => 'lineasalbaranescli.idalbaran',
            'idlinea'           => 'lineasalbaranescli.idlinea',
            'albaran'           => 'albaranescli.codigo',
            'fecha'             => 'albaranescli.fecha',
            'nombrecliente'     => 'albaranescli.nombrecliente',
            'idproducto'        => 'lineasalbaranescli.idproducto',
            'referencia'        => 'lineasalbaranescli.referencia',
            'descripcion'       => 'lineasalbaranescli.descripcion',
            'cantidad'          => 'lineasalbaranescli.cantidad',
            'servido'           => 'lineasalbaranescli.servido',
            'pvpunitario'       => 'lineasalbaranescli.pvpunitario',
            'dtopor'            => 'lineasalbaranescli.dtopor',
            'dtopor2'           => 'lineasalbaranescli.dtopor2',
            'pvpsindto'         => 'lineasalbaranescli.pvpsindto',
            'neto'              => 'lineasalbaranescli.pvptotal',
            'impuesto'          => 'lineasalbaranescli.iva',
            'recargo'           => 'lineasalbaranescli.recargo',
            'irpf'              => 'lineasalbaranescli.irpf',
            'mostrarcantidad'   => 'lineasalbaranescli.mostrar_cantidad',
            'mostrarprecio'     => 'lineasalbaranescli.mostrar_cantidad',
            'suplido'           => 'lineasalbaranescli.suplido',
            'idservicio'        => 'albaranescli.idservicio',
            'idmaquina'         => 'serviciosat_maquinas.idmaquina',
            'matricula'         => 'serviciosat_maquinas.referencia',
            'vin'               => 'serviciosat_maquinas.numserie',
            'vehiculo'          => 'serviciosat_maquinas.nombre',
        ];
    }

    protected function getSQLFrom(): string
    {
        return 'lineasalbaranescli'
            . ' LEFT JOIN albaranescli ON albaranescli.idalbaran = lineasalbaranescli.idalbaran'
            . ' LEFT JOIN serviciosat ON serviciosat.idservicio = albaranescli.idservicio'
            . ' LEFT JOIN serviciosat_maquinas ON serviciosat_maquinas.idmaquina = serviciosat.idmaquina';
    }

    protected function getTables(): array
    {
        return [
            'lineasalbaranescli',
            'albaranescli',
            'serviciosat',
            'serviciosat_maquinas',
        ];
    }
}
