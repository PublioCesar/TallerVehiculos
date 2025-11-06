<?php
/**
 * Copyright (C) 2019-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\PlantillasPDF;

use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template1 as parentClass;

class Template1 extends parentClass
{
    /** @var bool */
    public $showHeaderTitle = true;

    /**
     * @param BusinessDocument $model
     * @param string $css
     * @return string
     */
    protected function getInvoiceTotalsFinal($model, string $css = ''): string
    {
        $observations = '';
        if (!empty($this->getObservations($model))) {
            $observations .= '<p><b>' . Tools::trans('observations') . '</b><br/>'
                . nl2br($this->getObservations($model)) . '</p>';
        }

        return $this->format->hidetotals ?
            $observations :
            $this->getInvoiceTotalsPartial($model, [], $css) . $observations;
    }

}
