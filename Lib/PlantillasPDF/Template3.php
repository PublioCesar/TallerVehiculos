<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template3.php,
 * para adaptarlo a las necesidades del plugin TallerVehiculos.
 * 
 * Copyright (C) 2020-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\PlantillasPDF;

use DeepCopy\DeepCopy;
use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\PlantillasPDF\Lib\PlantillasPDF\Template3 as parentClass;

/**
 * Description of Template3
 * 
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <cdad@multired.es>
 */

class Template3 extends parentClass
{
    /** @var bool */
    public $showHeaderTitle = true;

    /**
     * @param BusinessDocument $model
     * @throws MpdfException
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
        $tLines = [];
        foreach ($lines as $line) {
            $tLines[] = $line;
            $line->numlinea = $numLinea;
            $tBody .= '<tr>';
            foreach ($this->getInvoiceLineFields() as $field) {
                $tBody .= '<td class="' . $field['css'] . '" align="' . $field['align'] . '" valign="top">' . $this->getInvoiceLineValue($model, $line, $field) . '</td>';
            }
            $tBody .= '</tr>';
            $numLinea++;

            if (property_exists($line, 'salto_pagina') && $line->salto_pagina) {
                $this->writeHTML('<div class="border1"><div class="table-lines"><table class="table-big table-list no-border">' . $tHead . $tBody . '</table></div></div>');
                $this->writeHTML($this->getInvoiceTotals($model, $tLines, 'mt-20'));
                $this->mpdf->AddPage();
                $tBody = '';
            }
        }

        $htmlLines = '<div class="border1">'
            . '<div class="table-lines">'
            . '<table class="table-big table-list no-border">'
            . $tHead
            . $tBody
            . '</table>'
            . '</div>'
            . $this->getInvoiceAfterLinesQR($model);

        $htmlLines .= '</div>';
        $this->writeHTML($htmlLines);

        //reparamos el salto de linea con nl2br
        if (!empty($this->getObservations($model))) {
            $this->writeHTML('<p class="p3"><b>' . Tools::trans('observations') . '</b><br/>' . nl2br($this->getObservations($model)) . '</p>');
        }

        $this->writeHTML('</div>' . '<br/>');

        // clonamos el documento y añadimos los totales para ver si salta de página
        $copier = new DeepCopy();
        $clonedPdf = $copier->copy($this->mpdf);
        $clonedPdf->writeHTML($this->getInvoiceTotals($model, [], 'mt-20'));

        // comprobamos si clonedPdf tiene más páginas que el original
        if (count($clonedPdf->pages) > count($this->mpdf->pages)) {
            $this->mpdf->AddPage();
        }

        // si tiene las mismas páginas, añadimos los totales
        $this->writeHTML($this->getInvoiceTotals($model, [], 'mt-20'));

    }

}
