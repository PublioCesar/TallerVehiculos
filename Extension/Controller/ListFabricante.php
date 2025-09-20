<?php
/**
 * This file is part of FacturaScripts
 * Copyright (C) 2017-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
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

/**
 * Controller to list the items in the Fabricante model
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <cdad@multired.es>
 * Personaliza el Controller ListFabricante
 * - añade filtro para mostrar sólo fabricantes de vehículos
 */

class ListFabricante
{
    public function createViews(): Closure
    {
        return function() {
            //añadimos el filtro (Fabrica vehículos)
            $this->addFilterCheckbox('ListFabricante', 'trv_fabricavehiculos', 'build_vehicles', 'trv_fabricavehiculos');
        };
    }
}
