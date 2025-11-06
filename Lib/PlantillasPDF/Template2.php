<?php
/**
 * Copyright (C) 2019-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\PlantillasPDF;

use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template2 as parentClass;

class Template2 extends parentClass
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
                . nl2br($this->getObservations($model)) . '</p>&nbsp;';
        }

        if ($this->format->hidetotals) {
            return $observations;
        }

        $text = empty($observations) ? '<p class="end-text">' . $this->getEndText($model) . '</p>' : $observations;
        return $this->getInvoiceTotalsPartial($model, [], $css) . $text;
    }

}
