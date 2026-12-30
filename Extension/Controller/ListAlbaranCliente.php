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

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Controller;

use Closure;
use FacturaScripts\Plugins\TallerVehiculos\Helper\ViewHelper;

/**
 * Description of ListAlbaranCliente
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * @author Cristo M. Estévez Hernández   <cristom.estevez@gmail.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class ListAlbaranCliente
{
    public function createViews(): Closure
    {
        return function () {
            ViewHelper::setupLineaVehiculoView(
                $this,
                'ListLineaAlbaranCliente',
                'ListLineaDocumentoClienteVehiculo',
                'Join\LineaAlbaranClienteVehiculo',
                'albaranescli',
                'lineasalbaranescli',
                'delivery-note'
            );
        };
    }
}
