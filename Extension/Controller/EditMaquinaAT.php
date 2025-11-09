<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\Servicios\Controller\EditMaquinaAT.php,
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

/**
 * Description of EditMaquinaAT
 * 
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <cdad@multired.es>
 */

class EditMaquinaAT
{
    public function loadData(): Closure
    {
        return function($viewName, $view) {
            // personalizamos rotulos de algunos campos y cargamos opciones del select fabricantes
            $column = $this->tab($viewName)->columnForField('nombre');
            if($column && $column->order) {
                $column->title='vehicle';
            }

            $column = $this->tab($viewName)->columnForField('numserie');
            if($column && $column->order) {
                $column->title='vehicle-identication-number';
            }

            $column = $this->tab($viewName)->columnForField('referencia');
            if($column && $column->order) {
                $column->title='tuition';
            }

            $fabricantesTrv = DbQuery::table('fabricantes')->whereFabricavehiculos('1')->orderBy('nombre', 'ASC')->get();
            $column = $this->tab($viewName)->columnForName('manufacturer');
            if($column && $column->widget->getType() === 'select') {
                $values = [];
                foreach ($fabricantesTrv as $valor) {
                    $values[] = ['title' => $valor['nombre'], 'value' => $valor['codfabricante']];
                }
                $column->widget->setValuesFromArray($values, true);
            }
        };
    }
}
