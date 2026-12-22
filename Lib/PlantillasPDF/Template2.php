<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template2.php,
 * para adaptarlo a las necesidades del plugin TallerVehiculos.
 * 
 * Copyright (C) 2020-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\PlantillasPDF;

use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template2 as parentClass;

/**
 * Description of Template2
 * 
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class Template2 extends parentClass
{
     /** @var bool */
    protected $showHeaderTitle = false;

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
            $observations .= '<p><b>' . Tools::trans('observations') . '</b><br/>'
                . nl2br($this->getObservations($model)) . '</p>&nbsp;';
                
        }

        $vatExceptions = $this->getVatExceptionsTexts($model, $lines);

        if ($this->format->hidetotals) {
            return $observations . $vatExceptions;
        }

//        $text = empty($observations . $vatExceptions) ? '<p class="end-text">' . $this->getEndText($model) . '</p>' : $observations . $vatExceptions;
        return $this->getInvoiceTotalsPartial($model, [], $css) . $observations . $vatExceptions;

    }

}
