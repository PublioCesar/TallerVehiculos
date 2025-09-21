<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2021-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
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

use FacturaScripts\Core\Lib\Export\PDFExport;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Plugins\TallerVehiculos\Model\ServicioAT as ModelServicioAT;

/**
 * Description of PDFserviciosExport
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <cdad@multired.es>
 * Personaliza Lib\Export\PDFserviciosExport.php
 * - En modo depósito, personaliza la impresión por defecto al formato "Resguardoo de depósito" normalizado
 */

class PDFserviciosExport extends PDFExport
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
        if (Tools::settings('servicios', 'trv_imprimircomodeposito', false)){
            $this->pdf->ezText("\n", self::FONT_SIZE - 2);
            $this->pdf->ezText($this->i18n->trans('deposit_receipt') . ': ' . ($model->codigo ?? $model->idservicio) . "\n", self::FONT_SIZE + 6);
        }else{
            $this->pdf->ezText("\n" . $title . ': ' . ($model->codigo ?? $model->idservicio) . "\n", self::FONT_SIZE + 6);
        } 
        $this->newLine();

        $this->insertParallelTable($this->serviceData($model), '', $this->tableOptions());
//        $this->pdf->ezText('');

        $machinesData = $this->machinesData($model);
        if ($machinesData && Tools::settings('servicios', 'print_pdf_machine_info', false)) {
            $this->printTableSection('machines', $machinesData);
        }

        $this->printTextSection('description', $model->descripcion);

        if (!Tools::settings('servicios', 'trv_imprimircomodeposito', false)) {
            $this->printTextSection('material', $model->material);
            $this->printTextSection('solution', $model->solucion);
        }

        if (Tools::settings('servicios', 'print_pdf_observations', false)) {
            $this->printTextSection('observations', $model->observaciones);
        }

        $worksData = $this->worksData($model);
        if ($worksData && Tools::settings('servicios', 'print_pdf_works', false)) {
            $this->printTableSection('work', $worksData);
        }

        if (Tools::settings('servicios', 'trv_imprimircomodeposito', true)) {
            $this->pdf->ezText("\n");
            $this->printLegalSection();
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
    private function machinesData(&$model): array
    {
        $result = [];
        foreach ($model->getMachines() as $machine) {
            $result[] = [
                ('<b>'.$this->i18n->trans('vehicle').'</b>') => $machine->nombre,
                ('<b>'.$this->i18n->trans('vehicle_identication_number').'</b>') => $machine->numserie,
                ('<b>'.$this->i18n->trans('tuition').'</b>') => $machine->referencia,
                ('<b>'.$this->i18n->trans('odometer').'</b>') => $model->trv_odometro.' '.$machine->trv_unidadodometro,
                ('<b>'.$this->i18n->trans('description').'</b>') => $machine->descripcion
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
        if ($title === 'machines' && Tools::settings('servicios', 'trv_imprimircomodeposito', false)){
            $this->pdf->ezText("\n", self::FONT_SIZE - 5);
        }else{
            $this->pdf->ezText("\n" . $this->i18n->trans($title) . "\n", self::FONT_SIZE + 4);
            $this->newLine();
        }
        $this->pdf->ezTable($data, '', '', $this->tableOptions(1));
//        $this->pdf->ezText('');
    }

    /**
     * Print a section with a text data.
     *
     * @param string $title
     * @param string $text
     */
    protected function printTextSection(string $title, string $text, bool $addLine = true): void
    {
        if (empty($text)) {
            return;
        }

        $this->pdf->ezText("\n" . $this->i18n->trans($title) . "\n", self::FONT_SIZE + 4);
        if ($addLine) {
            $this->newLine();
        }

        if (Tools::settings('servicios', 'trv_imprimircomodeposito', false)){
            $this->pdf->ezText(nl2br($text), self::FONT_SIZE + 1);
        }else{
            $this->pdf->ezText(nl2br($text) . "\n", self::FONT_SIZE + 2);
        }
    }

    protected function tableOptions($headings = 0): array
    {
        return [
            'width' => $this->tableWidth,
            'showHeadings' => $headings,
            'shaded' => 0,
            'lineCol' => [1, 1, 1],
            'cols' => []
        ];
    }

    private function serviceData(ServicioAT $model): array
    {
        $subject = $model->getSubject();
        $tipoidfiscal = empty($subject->tipoidfiscal) ? $this->i18n->trans('cifnif') : $subject->tipoidfiscal;

        if (Tools::settings('servicios', 'trv_imprimircomodeposito', false)){
            $data = [['key' => $this->i18n->trans('date_entry'), 'value' => $model->fecha . ' ' . $model->hora]];
//                ['key' => $this->i18n->trans('hour'), 'value' => $model->hora],
            if (!empty($model->trv_fechasalida)) $data[] = ['key' => $this->i18n->trans('expected_departure_date'), 'value' => Tools::fixHtml($model->trv_fechasalida)];
            $data[] = ['key' => $this->i18n->trans('customer'), 'value' => Tools::fixHtml($subject->nombre)];
            $data[] = ['key' => $tipoidfiscal, 'value' => $subject->cifnif];
            $data[] = ['key' => $this->i18n->trans('address'), 'value' => $this->combineAddress($subject->getDefaultAddress())];
            if($model->telefono1||$subject->email){
                $data[] = ['key' => $this->i18n->trans('contact'), 'value' => ($model->telefono1==""?"":$model->telefono1).($model->telefono2==""?"":" - ".$model->telefono2).($subject->email==""?"":"  ".$subject->email)];
            }
        }else{
            $data = [
                ['key' => $this->i18n->trans('date'), 'value' => $model->fecha],
                ['key' => $this->i18n->trans('hour'), 'value' => $model->hora],
                ['key' => $this->i18n->trans('customer'), 'value' => Tools::fixHtml($subject->nombre)],
                ['key' => $tipoidfiscal, 'value' => $subject->cifnif],
                ['key' => $this->i18n->trans('address'), 'value' => $subject->getDefaultAddress()->direccion],
                ['key' => $this->i18n->trans('phone'), 'value' => ($model->telefono1 ?? $subject->telefono1)],
                ['key' => $this->i18n->trans('phone2'), 'value' => ($model->telefono2 ?? $subject->telefono2)],
            ];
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
    private function worksData(ServicioAT &$model): array
    {
        $result = [];
        foreach ($model->getTrabajos() as $work) {
            $data = [
                $this->i18n->trans('from-date') => $work->fechainicio,
                $this->i18n->trans('from-hour') => $work->horainicio,
                $this->i18n->trans('until-date') => $work->fechafin,
                $this->i18n->trans('until-hour') => $work->horafin,
                $this->i18n->trans('observations') => $work->observaciones
            ];

            if (Tools::settings('servicios', 'print_pdf_work_reference', false)) {
                $data[$this->i18n->trans('reference') ] = $work->referencia;
            }

            if (Tools::settings('servicios', 'print_pdf_work_description', false)) {
                $data[$this->i18n->trans('description')] = $work->descripcion;
            }

            if (Tools::settings('servicios', 'print_pdf_work_quantity', false)) {
                $data[$this->i18n->trans('quantity')] = $work->cantidad;
            }

            if (Tools::settings('servicios', 'print_pdf_work_price', false)) {
                $data[$this->i18n->trans('price')] = Tools::money($work->precio);
            }

            $result[] = $data;
        }
        return $result;
    }

   /**
     * Imprime una sección con texto legales del depósito.
     */
    protected function printLegalSection()
    {
        $titulo = '';
        $datos = [];
        $titulosColumnas = ['texto' => '', 'firma' => ''];
        $colOptiones = array('texto' => ['justification' => 'left', 'width' => 450], 'firma' => ['heigth' => 100,'justification' => 'center']);
        $opciones = ['width' => 534, 'showHeadings' => 0, 'shaded' => 0, 'cols' => $colOptiones];

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_title', '')) {
            $titulo = Tools::fixHtml(Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_title', ''));
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_one', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_one', '')),
                'firma' => $this->i18n->trans('client_signature'),
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_two', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_two', '')),
                'firma' => $this->i18n->trans('client_signature'),
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_three', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_three', '')),
                'firma' => $this->i18n->trans('client_signature'),
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_four', '')) {
            $datos = [[
                'texto' => Tools::fixHtml(Tools::settings('servicios', 'trv_print_pdf_deposit_signatore_four', '')),
                'firma' => $this->i18n->trans('client_signature'),
                'firmaColor' => [0.7,0.7,0.7]
            ]];
            $this->pdf->ezTable($datos, $titulosColumnas, $titulo, $opciones);
            $titulo = '';
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_one_title', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'trv_print_pdf_deposit_block_one_title', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_one_text', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'trv_print_pdf_deposit_block_one_title', '') ? "" : "\n") . Tools::settings('servicios', 'trv_print_pdf_deposit_block_one_text', ''), self::FONT_SIZE + 1);
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_two_title', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'trv_print_pdf_deposit_block_two_title', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_two_text', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'trv_print_pdf_deposit_block_two_title', '') ? "" : "\n") . Tools::settings('servicios', 'trv_print_pdf_deposit_block_two_text', ''), self::FONT_SIZE + 1);
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_three_title', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'trv_print_pdf_deposit_block_three_title', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_three_text', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'trv_print_pdf_deposit_block_three_title', '') ? "" : "\n") . Tools::settings('servicios', 'trv_print_pdf_deposit_block_three_text', ''), self::FONT_SIZE + 1);
        }

        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_four_title', '')) {
            $this->pdf->ezText("\n" . Tools::settings('servicios', 'trv_print_pdf_deposit_block_four_title', '') . "\n", self::FONT_SIZE + 2);
            $this->newLine();
        }
 
        if (Tools::settings('servicios', 'trv_print_pdf_deposit_block_four_text', '')) {
            $this->pdf->ezText((Tools::settings('servicios', 'trv_print_pdf_deposit_block_four_title', '') ? "" : "\n") . Tools::settings('servicios', 'trv_print_pdf_deposit_block_four_text', ''), self::FONT_SIZE + 1);
        }

    }

}
