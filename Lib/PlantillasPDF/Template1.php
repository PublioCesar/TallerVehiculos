<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template1.php,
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

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\PlantillasPDF;

use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template1 as parentClass;

/**
 * Description of Template1
 * 
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class Template1 extends parentClass
{
    /** @var bool */
    public $showHeaderTitle = true;

    /**
     * @param BusinessDocument $model
     * @param array $lines
     * @param string $css
     * @return string
     */
    protected function getInvoiceTotalsFinal($model, array $lines = [], string $css = ''): string
    {
        //reparamos el salto de linea con nl2br
        $observations = '';
        if (!empty($this->getObservations($model))) {
            $observations .= '<p><b>' . $this->trans('observations') . '</b><br/>'
                . nl2br($this->getObservations($model)) . '</p>';
        }

        $vatExceptions = $this->getVatExceptionsTexts($model, $lines);

        return $this->format->hidetotals ?
            $observations . $vatExceptions :
            $this->getInvoiceTotalsPartial($model, [], $css) . $observations . $vatExceptions;
    }

}
