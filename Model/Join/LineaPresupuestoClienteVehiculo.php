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
use FacturaScripts\Dinamic\Model\PresupuestoCliente;

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class LineaPresupuestoClienteVehiculo extends JoinModel
{
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->setMasterModel(new PresupuestoCliente());
    }

    protected function getFields(): array
    {
        return [
            'idpresupuesto'     => 'lineaspresupuestoscli.idpresupuesto',
            'idlinea'           => 'lineaspresupuestoscli.idlinea',
            'presupuesto'       => 'presupuestoscli.codigo',
            'fecha'             => 'presupuestoscli.fecha',
            'nombrecliente'     => 'presupuestoscli.nombrecliente',
            'idproducto'        => 'lineaspresupuestoscli.idproducto',
            'referencia'        => 'lineaspresupuestoscli.referencia',
            'descripcion'       => 'lineaspresupuestoscli.descripcion',
            'cantidad'          => 'lineaspresupuestoscli.cantidad',
            'servido'           => 'lineaspresupuestoscli.servido',
            'pvpunitario'       => 'lineaspresupuestoscli.pvpunitario',
            'dtopor'            => 'lineaspresupuestoscli.dtopor',
            'dtopor2'           => 'lineaspresupuestoscli.dtopor2',
            'pvpsindto'         => 'lineaspresupuestoscli.pvpsindto',
            'neto'              => 'lineaspresupuestoscli.pvptotal',
            'impuesto'          => 'lineaspresupuestoscli.iva',
            'recargo'           => 'lineaspresupuestoscli.recargo',
            'irpf'              => 'lineaspresupuestoscli.irpf',
            'mostrarcantidad'   => 'lineaspresupuestoscli.mostrar_cantidad',
            'mostrarprecio'     => 'lineaspresupuestoscli.mostrar_precio',
            'suplido'           => 'lineaspresupuestoscli.suplido',
            'idservicio'        => 'presupuestoscli.idservicio',
            'idmaquina'         => 'serviciosat_maquinas.idmaquina',
            'matricula'         => 'serviciosat_maquinas.referencia',
            'vin'               => 'serviciosat_maquinas.numserie',
            'vehiculo'          => 'serviciosat_maquinas.nombre',
        ];
    }

    protected function getSQLFrom(): string
    {
        return 'lineaspresupuestoscli'
            . ' LEFT JOIN presupuestoscli ON presupuestoscli.idpresupuesto = lineaspresupuestoscli.idpresupuesto'
            . ' LEFT JOIN serviciosat ON serviciosat.idservicio = presupuestoscli.idservicio'
            . ' LEFT JOIN serviciosat_maquinas ON serviciosat_maquinas.idmaquina = serviciosat.idmaquina';
    }

    protected function getTables(): array
    {
        return [
            'lineaspresupuestoscli',
            'presupuestoscli',
            'serviciosat',
            'serviciosat_maquinas',
        ];
    }
}
