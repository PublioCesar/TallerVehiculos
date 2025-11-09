<?php
/**
 * Esta es una modificación de Facturascripts\Core\Controller\ListFabricante.php,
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

/**
 * Description of ListFabricante
 * 
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <cdad@multired.es>
 */

class ListFabricante
{
    public function createViews(): Closure
    {
        return function() {
            //añadimos el filtro (Fabrica vehículos)
            $this->addFilterCheckbox('ListFabricante', 'fabrica-vehiculos', 'build-vehicles', 'fabricavehiculos');
        };
    }
}
