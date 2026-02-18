<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\Servicios\Model\ServicioAT.php,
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

namespace FacturaScripts\Plugins\TallerVehiculos\Model;

use FacturaScripts\Plugins\Servicios\Model\ServicioAT as parentClass;

/**
 * Description of ServicioAT
 * 
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 * - añade descuento
 */

class ServicioAT extends parentClass
{
    public function calculatePriceNet(): void
    {
        $this->neto = 0.0;
        foreach ($this->getTrabajos() as $trabajo) {
            $this->neto += $trabajo->precio * $trabajo->cantidad;
            if ($trabajo->dtopor != 0){
                $this->neto -= $trabajo->precio * ($trabajo->dtopor / 100) * $trabajo->cantidad;
            }
        }
        $this->pipe('calculatePriceNet');
        $this->save();
    }
}
