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

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez               <publio@aumeq.es>
 */

abstract class AbstractLineaDocumentoVehiculo extends JoinModel
{
    abstract protected function getLineTable(): string;
    abstract protected function getDocTable(): string;
    abstract protected function getDocPrimaryKey(): string;

    protected function getFields(): array
    {
        $lineTable = $this->getLineTable();
        $docTable = $this->getDocTable();
        $pk = $this->getDocPrimaryKey();

        return [
            $pk => "$lineTable.$pk",
            'idlinea' => "$lineTable.idlinea",
            'codigo' => "$docTable.codigo",
            'fecha' => "$docTable.fecha",
            'nombrecliente' => "$docTable.nombrecliente",
            'idproducto' => "$lineTable.idproducto",
            'referencia' => "$lineTable.referencia",
            'descripcion' => "$lineTable.descripcion",
            'cantidad' => "$lineTable.cantidad",
            'servido' => "$lineTable.servido",
            'pvpunitario' => "$lineTable.pvpunitario",
            'dtopor' => "$lineTable.dtopor",
            'dtopor2' => "$lineTable.dtopor2",
            'pvpsindto' => "$lineTable.pvpsindto",
            'neto' => "$lineTable.pvptotal",
            'impuesto' => "$lineTable.iva",
            'recargo' => "$lineTable.recargo",
            'irpf' => "$lineTable.irpf",
            'mostrarcantidad' => "$lineTable.mostrar_cantidad",
            'mostrarprecio' => "$lineTable.mostrar_precio",
            'suplido' => "$lineTable.suplido",
            'idservicio' => "$docTable.idservicio",
            'idmaquina' => 'serviciosat_maquinas.idmaquina',
            'matricula' => 'serviciosat_maquinas.referencia',
            'vin' => 'serviciosat_maquinas.numserie',
            'vehiculo' => 'serviciosat_maquinas.nombre',
        ];
    }

    protected function getSQLFrom(): string
    {
        $lineTable = $this->getLineTable();
        $docTable = $this->getDocTable();
        $pk = $this->getDocPrimaryKey();

        return "$lineTable"
            . " LEFT JOIN $docTable ON $docTable.$pk = $lineTable.$pk"
            . " LEFT JOIN serviciosat ON serviciosat.idservicio = $docTable.idservicio"
            . " LEFT JOIN serviciosat_maquinas ON serviciosat_maquinas.idmaquina = serviciosat.idmaquina";
    }

    protected function getTables(): array
    {
        return [
            $this->getLineTable(),
            $this->getDocTable(),
            'serviciosat',
            'serviciosat_maquinas',
        ];
    }
}
