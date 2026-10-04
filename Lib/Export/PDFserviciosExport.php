<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\Servicios\Lib\Export\PDFServiciosExport.php,
 * para adaptarlo a las necesidades del plugin TallerVehiculos.
 * 
 * This file is part of TallerVehiculos plugin for FacturaScripts
 * Copyright (C) 2020-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\Export;

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Plugins\Servicios\Lib\Export\PDFserviciosExport as parentClass;

/**
 * Description of PDFserviciosExport
 * 
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class PDFserviciosExport extends parentClass
{
    /**
     * @param ServicioAT $model
     * @param array $columns
     * @param string $title
     *
     * @return bool
     */
    public function addModelPage($model, $columns, $title = ''): bool
    {
        $this->newPage();
        $this->insertHeader($model->idempresa);
        if (Tools::settings('servicios', 'title', false)){
            $this->pdf->ezText("\n", self::FONT_SIZE - 2);
            $this->pdf->ezText(Tools::settings('servicios', 'title', false) . ' ' . ($model->codigo ?? $model->idservicio) . "\n", self::FONT_SIZE + 6);
        }else{
            $this->pdf->ezText("\n" . $title . ': ' . ($model->codigo ?? $model->idservicio) . "\n", self::FONT_SIZE + 6);
        } 
        $this->newLine();

        $this->insertParallelTable($this->serviceData($model), '', $this->tableOptions());

        $machinesData = $this->machinesData($model);
        if (!empty($machinesData) && (bool)Tools::settings('servicios', 'print_pdf_machine_info', false)) {
            $this->printTableSection('machines', $machinesData);
        }

        if (!empty($model->descripcion)) $this->printTextSection('description', $model->descripcion);

        if (!empty($model->material) && (bool)Tools::settings('servicios', 'print_pdf_material', false)) {
            $this->printTextSection('material', $model->material);
        }

        if (!empty($model->solucion) && (bool)Tools::settings('servicios', 'print_pdf_solution', false)) {
            $this->printTextSection('solution', $model->solucion);
        }

        if (!empty($model->observaciones) && (bool)Tools::settings('servicios', 'print_pdf_observations', false)) {
            $this->printTextSection('observations', $model->observaciones);
        }

        $worksData = $this->worksData($model);
        if ($worksData && (bool)Tools::settings('servicios', 'print_pdf_works', false)) {
            $this->printTableSection('work', $worksData);
        }

        if ((bool)Tools::settings('servicios', 'print_pdf_signature_box', false)) {
            $this->pdf->ezText("\n");
            $this->printSignatureBox();
        }

        if ((bool)Tools::settings('servicios', 'print_pdf_text_blocks', false)) {
            $this->printTextBlocks();
        }

        $footer = Tools::settings('servicios', 'print_pdf_footer_text', '');
        $this->printTextSection("", $footer, false);

        return false;
    }

    /**
     * @param ServicioAT $model
     *
     * @return array
     */
    protected function machinesData(&$model): array
    {
        $result = [];
        foreach ($model->getMachines() as $machine) {
            $result[] = [
                ('<b>'.$this->i18n->trans('vehicle').'</b>') => $machine->nombre,
                ('<b>'.$this->i18n->trans('vehicle-identication-number').'</b>') => $machine->numserie,
                ('<b>'.$this->i18n->trans('tuition').'</b>') => $machine->referencia,
                ('<b>'.$this->i18n->trans('odometer').'</b>') => $model->odometro.' '.$machine->unidadodometro
            ];
        }
        return $result;
    }

    /**
     * Print a section with an array of data.
     *
     * @param string $title
     * @param array $data
     */
    protected function printTableSection(string $title, array $data): void
    {
        if ($title === 'machines'){
            $this->pdf->ezText("\n", self::FONT_SIZE - 5);
        }else{
            $this->pdf->ezText("\n" . $this->i18n->trans($title) . "\n", self::FONT_SIZE + 4);
            $this->newLine();
        }
        $this->pdf->ezTable($data, '', '', $this->tableOptions(1));
    }

    /**
     * Print a section with a text data.
     *
     * @param string $title
     * @param string $text
     */
    protected function printTextSection(string $title, ?string $text, bool $addLine = true): void
    {
        if (empty($text)) {
            return;
        }

        $this->pdf->ezText("\n" . $this->i18n->trans($title) . "\n", self::FONT_SIZE + 4);
        if ($addLine) {
            $this->newLine();
        }

        $this->pdf->ezText(nl2br($text), self::FONT_SIZE + 1);
    }

    /**
     * @param ServicioAT $model
     *
     * @return array
     */
    protected function serviceData(ServicioAT $model): array
    {
        $subject = $model->getSubject();
        $tipoidfiscal = empty($subject->tipoidfiscal) ? $this->i18n->trans('cifnif') : $subject->tipoidfiscal;

        $data = [['key' => $this->i18n->trans('date_entry'), 'value' => $model->fecha . ' ' . $model->hora]];
        if (!empty($model->fechasalida)) $data[] = ['key' => $this->i18n->trans('expected-departure-date'), 'value' => Tools::fixHtml($model->fechasalida)];
        $data[] = ['key' => $this->i18n->trans('customer'), 'value' => Tools::fixHtml($subject->nombre)];
        $data[] = ['key' => $tipoidfiscal, 'value' => $subject->cifnif];
        $data[] = ['key' => $this->i18n->trans('address'), 'value' => $this->combineAddress($subject->getDefaultAddress())];

        if($model->telefono1||$subject->email){
            $data[] = ['key' => $this->i18n->trans('contact'), 'value' => ($model->telefono1==""?"":$model->telefono1).($model->telefono2==""?"":" - ".$model->telefono2).($subject->email==""?"":"  ".$subject->email)];
        }

        if (Tools::settings('servicios', 'print_pdf_agent', false)) {
            $agent = $model->getAgent();
            if ($agent->nombre) $data[] = ['key' => $this->i18n->trans('agent'), 'value' => $agent->nombre];
        }

        if (Tools::settings('servicios', 'print_pdf_assigned', false)) {
            if ($model->asignado) $data[] = ['key' => $this->i18n->trans('assigned'), 'value' => $model->asignado];
        }

        return $data;
    }

    /**
     * @param ServicioAT $model
     *
     * @return array
     */
    protected function worksData(ServicioAT &$model): array
    {
        $result = [];
        foreach ($model->getTrabajos() as $work) {
            $data = [
                ('<b>'.$this->i18n->trans('from-date').'</b>') => $work->fechainicio,
                ('<b>'.$this->i18n->trans('from-hour').'</b>') => $work->horainicio,
                ('<b>'.$this->i18n->trans('until-date').'</b>') => $work->fechafin,
                ('<b>'.$this->i18n->trans('until-hour').'</b>') => $work->horafin,
                ('<b>'.$this->i18n->trans('observations').'</b>') => $work->observaciones
            ];

            if (Tools::settings('servicios', 'print_pdf_work_reference', false)) {
                $data['<b>'.$this->i18n->trans('reference').'</b>'] = $work->referencia;
            }

            if (Tools::settings('servicios', 'print_pdf_work_description', false)) {
                $data['<b>'.$this->i18n->trans('description').'</b>'] = $work->descripcion;
            }

            if (Tools::settings('servicios', 'print_pdf_work_quantity', false)) {
                $data['<b>'.$this->i18n->trans('quantity').'</b>'] = $work->cantidad;
            }

            if (Tools::settings('servicios', 'print_pdf_work_price', false)) {
                $data['<b>'.$this->i18n->trans('price').'</b>'] = Tools::money($work->precio-($work->precio*$work->dtopor/100));
            }

            if (Tools::settings('servicios', 'print_pdf_work_net', false)) {
                $data['<b>'.$this->i18n->trans('net').'</b>'] = Tools::money(($work->precio-($work->precio*$work->dtopor/100))*$work->cantidad);
            }

            $result[] = $data;
        }
        return $result;
    }

   /**
     * Imprime cuadro de firmas.
     */
    protected function printSignatureBox(): void
    {
        $titulo = '';
        $datos = [];
        $titulosColumnas = ['texto' => '', 'firma' => ''];
        $colOptiones = array('texto' => ['justification' => 'left', 'width' => 450], 'firma' => ['heigth' => 100,'justification' => 'center']);
        $opciones = ['width' => 534, 'showHeadings' => 0, 'shaded' => 0, 'cols' => $colOptiones];

        if (Tools::settings('servicios', 'signature_box_title', '')) {
            $titulo = Tools::fixHtml(Tools::settings('servicios', 'signature_box_title', ''));
        }

        if (Tools::settings('servicios', 'signature_box_text_1', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_1', '')),
                'firma' => $this->i18n->trans('client-signature') ."\n\n\n",
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'signature_box_text_2', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_2', '')),
                'firma' => $this->i18n->trans('client-signature') ."\n\n\n",
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'signature_box_text_3', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_3', '')),
                'firma' => $this->i18n->trans('client-signature') ."\n\n\n",
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'signature_box_text_4', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_4', '')),
                'firma' => $this->i18n->trans('client-signature') ."\n\n\n",
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'signature_box_text_5', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_5', '')),
                'firma' => $this->i18n->trans('client-signature') ."\n\n\n",
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }
    }

   /**
     * Imprime bloques de texto.
     */
    protected function printTextBlocks(): void
    {
        if (Tools::settings('servicios', 'block_title_1', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'block_title_1', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'block_text_1', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'block_title_1', '') ? "" : "\n") . Tools::settings('servicios', 'block_text_1', ''), self::FONT_SIZE + 1);
        }

        if (Tools::settings('servicios', 'block_title_2', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'block_title_2', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'block_text_2', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'block_title_2', '') ? "" : "\n") . Tools::settings('servicios', 'block_text_2', ''), self::FONT_SIZE + 1);
        }

        if (Tools::settings('servicios', 'block_title_3', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'block_title_3', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'block_text_3', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'block_title_3', '') ? "" : "\n") . Tools::settings('servicios', 'block_text_3', ''), self::FONT_SIZE + 1);
        }

        if (Tools::settings('servicios', 'block_title_4', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'block_title_4', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'block_text_4', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'block_title_4', '') ? "" : "\n") . Tools::settings('servicios', 'block_text_4', ''), self::FONT_SIZE + 1);
        }

        if (Tools::settings('servicios', 'block_title_5', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'block_title_5', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'block_text_5', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'block_title_5', '') ? "" : "\n") . Tools::settings('servicios', 'block_text_5', ''), self::FONT_SIZE + 1);
        }
    }
}
