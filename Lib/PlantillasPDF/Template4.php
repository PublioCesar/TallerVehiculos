<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template4.php,
 * para adaptarlo a las necesidades del plugin TallerVehiculos.
 * 
 * Copyright (C) 2020-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\PlantillasPDF;

use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template4 as parentClass;

/**
 * Description of Template4
 * 
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <cdad@multired.es>
 */

class Template4 extends parentClass
{
    /** @var bool */
    public $showHeaderTitle = true;

    /**
     * @param BusinessDocument $model
     */
    public function addInvoiceLines($model): void
    {
        $lines = $model->getLines();
        $this->autoHideLineColumns($lines);

        $tHead = '<thead><tr>';
        foreach ($this->getInvoiceLineFields() as $field) {
            $tHead .= '<th class="' . $field['css'] . '" align="' . $field['align'] . '">' . $field['title'] . '</th>';
        }
        $tHead .= '</tr></thead>';

        $tBody = '';
        $numLinea = 1;
        foreach ($lines as $line) {
            $this->tLines[] = $line;
            $line->numlinea = $numLinea;
            $tBody .= '<tr>';
            foreach ($this->getInvoiceLineFields() as $field) {
                $tBody .= '<td class="' . $field['css'] . '" align="' . $field['align'] . '" valign="top">' . $this->getInvoiceLineValue($model, $line, $field) . '</td>';
            }
            $tBody .= '</tr>';
            $numLinea++;

            if (property_exists($line, 'salto_pagina') && $line->salto_pagina) {
                $this->writeHTML('<div class="border1"><div class="table-lines"><table class="table-big table-list">' . $tHead . $tBody . '</table></div></div>');
                $this->writeHTML('<br/><div class="border1">' . $this->getInvoiceTotalsPartial($model) . '</div>');
                $this->mpdf->AddPage();
                $tBody = '';
            }
        }

        $htmlLines = '<div class="border1">'
            . '<div class="table-lines">'
            . '<table class="table-big table-list">'
            . $tHead
            . $tBody
            . '</table>'
            . '</div>'
            . $this->getInvoiceAfterLinesQR($model);

        $htmlLines .= '</div>';
        $this->writeHTML($htmlLines);

        //reparamos el salto de linea con nl2br
        $observations = $this->getObservations($model);
        if (!empty($observations)) {
            $this->writeHTML('<p class="p5"><b>' . Tools::trans('observations') . '</b><br/>' . nl2br($observations) . '</p>');
        }

        $this->writeHTML('</div>');
    }

}
