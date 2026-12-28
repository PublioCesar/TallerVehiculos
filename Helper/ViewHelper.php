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

namespace FacturaScripts\Plugins\TallerVehiculos\Helper;

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class ViewHelper
{
    public static function replaceView(object $controller, string $oldViewName, string $newViewName): void
    {
        if (!isset($controller->views[$newViewName])) {
            return;
        }

        $pos = array_search($oldViewName, array_keys($controller->views), true);
        if ($pos === false) {
            return;
        }

        $nuevaVista = [$newViewName => $controller->views[$newViewName]];
        unset($controller->views[$newViewName]);

        $controller->views = array_slice($controller->views, 0, $pos, true)
            + $nuevaVista
            + array_slice($controller->views, $pos + 1, null, true);
    }
}