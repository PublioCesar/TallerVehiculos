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
use FacturaScripts\Dinamic\Model\FacturaCliente;

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class LineaFacturaClienteVehiculo extends JoinModel
{
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->setMasterModel(new FacturaCliente());
    }

    protected function getFields(): array
    {
        return [
            'idfactura'         => 'lineasfacturascli.idfactura',
            'idlinea'           => 'lineasfacturascli.idlinea',
            'factura'           => 'facturascli.codigo',
            'fecha'             => 'facturascli.fecha',
            'nombrecliente'     => 'facturascli.nombrecliente',
            'idproducto'        => 'lineasfacturascli.idproducto',
            'referencia'        => 'lineasfacturascli.referencia',
            'descripcion'       => 'lineasfacturascli.descripcion',
            'cantidad'          => 'lineasfacturascli.cantidad',
            'servido'           => 'lineasfacturascli.servido',
            'pvpunitario'       => 'lineasfacturascli.pvpunitario',
            'dtopor'            => 'lineasfacturascli.dtopor',
            'dtopor2'           => 'lineasfacturascli.dtopor2',
            'pvpsindto'         => 'lineasfacturascli.pvpsindto',
            'neto'              => 'lineasfacturascli.pvptotal',
            'impuesto'          => 'lineasfacturascli.iva',
            'recargo'           => 'lineasfacturascli.recargo',
            'irpf'              => 'lineasfacturascli.irpf',
            'mostrarcantidad'   => 'lineasfacturascli.mostrar_cantidad',
            'mostrarprecio'     => 'lineasfacturascli.mostrar_precio',
            'suplido'           => 'lineasfacturascli.suplido',
            'idservicio'        => 'facturascli.idservicio',
            'idmaquina'         => 'serviciosat_maquinas.idmaquina',
            'matricula'         => 'serviciosat_maquinas.referencia',
            'vin'               => 'serviciosat_maquinas.numserie',
            'vehiculo'          => 'serviciosat_maquinas.nombre',
        ];
    }

    protected function getSQLFrom(): string
    {
        return 'lineasfacturascli'
            . ' LEFT JOIN facturascli ON facturascli.idfactura = lineasfacturascli.idfactura'
            . ' LEFT JOIN serviciosat ON serviciosat.idservicio = facturascli.idservicio'
            . ' LEFT JOIN serviciosat_maquinas ON serviciosat_maquinas.idmaquina = serviciosat.idmaquina';
    }

    protected function getTables(): array
    {
        return [
            'lineasfacturascli',
            'facturascli',
            'serviciosat',
            'serviciosat_maquinas',
        ];
    }
}
