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
use FacturaScripts\Dinamic\Model\PedidoCliente;

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class LineaPedidoClienteVehiculo extends JoinModel
{
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->setMasterModel(new PedidoCliente());
    }

    protected function getFields(): array
    {
        return [
            'idpedido'          => 'lineaspedidoscli.idpedido',
            'idlinea'           => 'lineaspedidoscli.idlinea',
            'pedido'            => 'pedidoscli.codigo',
            'fecha'             => 'pedidoscli.fecha',
            'nombrecliente'     => 'pedidoscli.nombrecliente',
            'idproducto'        => 'lineaspedidoscli.idproducto',
            'referencia'        => 'lineaspedidoscli.referencia',
            'descripcion'       => 'lineaspedidoscli.descripcion',
            'cantidad'          => 'lineaspedidoscli.cantidad',
            'servido'           => 'lineaspedidoscli.servido',
            'pvpunitario'       => 'lineaspedidoscli.pvpunitario',
            'dtopor'            => 'lineaspedidoscli.dtopor',
            'dtopor2'           => 'lineaspedidoscli.dtopor2',
            'pvpsindto'         => 'lineaspedidoscli.pvpsindto',
            'neto'              => 'lineaspedidoscli.pvptotal',
            'impuesto'          => 'lineaspedidoscli.iva',
            'recargo'           => 'lineaspedidoscli.recargo',
            'irpf'              => 'lineaspedidoscli.irpf',
            'mostrarcantidad'   => 'lineaspedidoscli.mostrar_cantidad',
            'mostrarprecio'     => 'lineaspedidoscli.mostrar_precio',
            'suplido'           => 'lineaspedidoscli.suplido',
            'idservicio'        => 'pedidoscli.idservicio',
            'idmaquina'         => 'serviciosat_maquinas.idmaquina',
            'matricula'         => 'serviciosat_maquinas.referencia',
            'vin'               => 'serviciosat_maquinas.numserie',
            'vehiculo'          => 'serviciosat_maquinas.nombre',
        ];
    }

    protected function getSQLFrom(): string
    {
        return 'lineaspedidoscli'
            . ' LEFT JOIN pedidoscli ON pedidoscli.idpedido = lineaspedidoscli.idpedido'
            . ' LEFT JOIN serviciosat ON serviciosat.idservicio = pedidoscli.idservicio'
            . ' LEFT JOIN serviciosat_maquinas ON serviciosat_maquinas.idmaquina = serviciosat.idmaquina';
    }

    protected function getTables(): array
    {
        return [
            'lineaspedidoscli',
            'pedidoscli',
            'serviciosat',
            'serviciosat_maquinas',
        ];
    }
}
