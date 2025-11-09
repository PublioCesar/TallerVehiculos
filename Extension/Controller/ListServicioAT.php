<?php
/**
 * Esta es una modificación de Facturascripts\Core\Controller\ListServicioAT.php,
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

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Controller;

use Closure;
use FacturaScripts\Core\DbQuery;
use FacturaScripts\Core\Tools;//
use FacturaScripts\Core\Where;

/**
 * Description of ListServicioAT
 * 
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <cdad@multired.es>
 */

class ListServicioAT
{
    public function createViews(): Closure
    {
        return function() {
            // obtenemos almacenes, agentes, usuarios, prioridades, tipos
            $warehouses = $this->codeModel->all('almacenes', 'codalmacen', 'nombre');
            $agents = $this->codeModel->all('agentes', 'codagente', 'nombre');
            $users = $this->codeModel->all('users', 'nick', 'nick');
            $priority = $this->codeModel->all('serviciosat_prioridades', 'id', 'nombre');
            $types = $this->codeModel->all('serviciosat_tipos', 'id', 'name');
            // obtenemos fabricantes de vehículos
            $fabricantesTrv = DbQuery::table('fabricantes')->whereFabricavehiculos('1')->orderBy('nombre', 'ASC')->get();
            $manufacturers = [];
            foreach ($fabricantesTrv as $valor) {
                $manufacturers[] = ['code' => $valor['codfabricante'], 'description' => $valor['nombre']];
            }
            // obtenemos los estados editables
            $valuesWhereEdit = [
                ['label' => Tools::lang()->trans('only-active'), 'where' => [Where::column('editable', true)]],
                ['label' => '------', 'where' => [Where::column('editable', true)]],
            ];
            foreach ($this->getServiceStatus() as $estado) {
                if ($estado->editable) {
                    $valuesWhereEdit[] = [
                        'label' => $estado->nombre,
                        'where' => [Where::column('idestado', $estado->id)]
                    ];
                }
            }
            // obtenemos los estados no editables
            $valuesWhereNoEdit = [
                ['label' => Tools::lang()->trans('only-closed'), 'where' => [Where::column('editable', false)]],
                ['label' => '------', 'where' => [Where::column('editable', false)]],
            ];
            foreach ($this->getServiceStatus() as $estado) {
                if (false === $estado->editable) {
                    $valuesWhereNoEdit[] = [
                        'label' => $estado->nombre,
                        'where' => [Where::column('idestado', $estado->id)]
                    ];
                }
            }

            // pestaña ListServicioAT, personalizamos filtros y rotulos del desplegable de ordenación
            $viewName = 'ListServicioAT';
            $this->addView($viewName, 'ServicioAT', 'services', 'fa-solid fa-headset')
                ->addOrderBy(['idservicio'], 'code')
                ->addOrderBy(['fecha', 'hora'], 'date', 2)
                ->addOrderBy(['fechasalida'], 'expected-departure-date')
                ->addOrderBy(['neto'], 'net')
                ->addOrderBy(['odometro'], 'odometer')
                ->addOrderBy(['idprioridad'], 'priority')
                ->addSearchFields(['codigo', 'descripcion', 'idservicio', 'material', 'observaciones', 'solucion', 'telefono1', 'telefono2'])
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', $warehouses)
                ->addFilterSelect('idtipo', 'type', 'idtipo', $types)
                ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
                ->addFilterAutocomplete('idmaquina', 'tuition', 'idmaquina', 'serviciosat_maquinas', 'idmaquina', 'referencia')
                ->addFilterSelectWhere('status', $valuesWhereEdit)
                ->addFilterSelect('nick', 'user', 'nick', $users)
                ->addFilterSelect('asignado', 'assigned', 'asignado', $users)
                ->addFilterSelect('codagente', 'agent', 'codagente', $agents)
                ->addFilterSelect('idprioridad', 'priority', 'idprioridad', $priority)
                ->addFilterNumber('netogt', 'net', 'neto', '>=')
                ->addFilterNumber('netolt', 'net', 'neto', '<=');
            $this->setServicesColors($viewName);

            // pestaña ListServicioAT-closed, personalizamos filtros y rotulos del desplegable de ordenación
            $viewName = 'ListServicioAT-closed';
            $this->addView($viewName, 'ServicioAT', 'closed', 'fa-solid fa-lock')
                ->addOrderBy(['idservicio'], 'code')
                ->addOrderBy(['fecha', 'hora'], 'date', 2)
                ->addOrderBy(['fechasalida'], 'expected-departure-date')
                ->addOrderBy(['neto'], 'net')
                ->addOrderBy(['odometro'], 'odometer')
                ->addOrderBy(['idprioridad'], 'priority')
                ->addSearchFields(['codigo', 'descripcion', 'idservicio', 'material', 'observaciones', 'solucion', 'telefono1', 'telefono2'])
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', $warehouses)
                ->addFilterSelect('idtipo', 'type', 'idtipo', $types)
                ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
                ->addFilterAutocomplete('idmaquina', 'tuition', 'idmaquina', 'serviciosat_maquinas', 'idmaquina', 'referencia')
                ->addFilterSelectWhere('status', $valuesWhereNoEdit)
                ->addFilterSelect('nick', 'user', 'nick', $users)
                ->addFilterSelect('asignado', 'assigned', 'asignado', $users)
                ->addFilterSelect('codagente', 'agent', 'codagente', $agents)
                ->addFilterSelect('idprioridad', 'priority', 'idprioridad', $priority)
                ->addFilterNumber('netogt', 'net', 'neto', '>=')
                ->addFilterNumber('netolt', 'net', 'neto', '<=');
            $this->setServicesColors($viewName);

            // pestaña ListMaquinaAT, personalizamos filtros y rotulos del desplegable de ordenación
            $viewName = 'ListMaquinaAT';
            $this->addView($viewName, 'MaquinaAT', 'machines', 'fa-solid fa-laptop-medical')
                ->addOrderBy(['idmaquina'], 'code', 2)
                ->addOrderBy(['fecha'], 'date')
                ->addOrderBy(['referencia'], 'tuition')
                ->addOrderBy(['nombre'], 'vehicle')
                ->addSearchFields(['descripcion', 'idmaquina', 'nombre', 'numserie', 'referencia'])
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->addFilterSelect('codfabricante', 'manufacturer', 'codfabricante', $manufacturers)
                ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
                ->addFilterSelect('codagente', 'agent', 'codagente', $agents);
        };
    }
}
