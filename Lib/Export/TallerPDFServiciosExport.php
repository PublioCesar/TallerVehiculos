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

namespace FacturaScripts\Plugins\TallerVehiculos\Lib\Export;

use FacturaScripts\Plugins\Servicios\Lib\Export\PDFserviciosExport as parentClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\ServicioAT;

/**
 * Description of PDFserviciosExport
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class TallerPDFServiciosExport extends parentClass
{
    /**
     * Genera el PDF del servicio: cabecera, datos, máquinas, textos, trabajos y pie, según los ajustes de impresión.
     *
     * @param ServicioAT $model   servicio.
     * @param array      $columns columnas (no se usan).
     * @param string     $title   título del documento.
     *
     * @return bool false para que el exportador no añada su propio contenido.
     */
    public function addModelPage($model, $columns, $title = ''): bool
    {
        $this->newPage();
        $this->insertHeader($model->idempresa);
        if (Tools::settings('servicios', 'title', false)){
            $this->pdf->ezText("\n", self::FONT_SIZE - 2);
            $title = Tools::fixHtml((string) Tools::settings('servicios', 'title'));
            $this->pdf->ezText(trim($title . ' ' . ($model->codigo ?? $model->idservicio)) . "\n", self::FONT_SIZE + 6);
        }else{
            $this->pdf->ezText("\n" . $title . ': ' . ($model->codigo ?? $model->idservicio) . "\n", self::FONT_SIZE + 6);
        } 
/*
        OTRA OPCION
        if (Tools::settings('servicios', 'title', false)) $title = Tools::fixHtml((string) Tools::settings('servicios', 'title'));
        $this->pdf->ezText("\n" . $title . ': ' . ($model->codigo ?? $model->idservicio) . "\n", self::FONT_SIZE + 6);
*/
        $this->newLine();

        $this->insertParallelTable($this->serviceData($model), '', $this->tableOptions());
//        $this->pdf->ezText('');

        $machinesData = $this->machinesData($model);
        if ($machinesData && Tools::settings('servicios', 'print_pdf_machine_info', false)) {
            $this->printTableSection('machines', $machinesData);
        }

        if (!empty($model->descripcion) && (bool)Tools::settings('servicios', 'print_pdf_description', false)) {
            $this->printTextSection('description', $model->descripcion);
        }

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
     * Datos de las máquinas del servicio para su tabla.
     *
     * @param ServicioAT $model servicio.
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
     * Imprime un título y una tabla.
     *
     * @param string $title clave de traducción del título.
     * @param array  $data  filas de la tabla.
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
     * Imprime un título y un texto. Si el texto está vacío, no imprime nada.
     *
     * @param string      $title   clave de traducción del título.
     * @param string|null $text    texto.
     * @param bool        $addLine si es true, añade una línea en blanco antes.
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
     * Datos principales del servicio (fecha, estado, cliente, agente, asignado...) para la tabla paralela.
     *
     * @param ServicioAT $model servicio.
     *
     * @return array
     */
    protected function serviceData(ServicioAT $model): array
    {
        $subject = $model->getSubject();
        $tipoidfiscal = empty($subject->tipoidfiscal) ? $this->i18n->trans('cifnif') : $subject->tipoidfiscal;
        $data = [];

        $partesEntrada = array_filter([
            (Tools::settings('servicios', 'document_start_date') && !empty($model->fecha)) ? str_replace('-', '/', $model->fecha) : null,
            (Tools::settings('servicios', 'document_start_hour') && !empty($model->hora)) ? substr($model->hora, 0, 5) : null,
        ]);
        if ($partesEntrada) $data[] = ['key' => $this->i18n->trans('entry-date'), 'value' => implode(' ', $partesEntrada)];
        
        $partesSalida = array_filter([
            (Tools::settings('servicios', 'document_end_date') && !empty($model->fechasalida)) ? str_replace('-', '/', $model->fechasalida) : null,
            (Tools::settings('servicios', 'document_end_hour') && !empty($model->horasalida)) ? substr($model->horasalida, 0, 5) : null,
        ]);
        if ($partesSalida) $data[] = ['key' => $this->i18n->trans('departure-date'), 'value' => implode(' ', $partesSalida)];

        $data[] = ['key' => $this->i18n->trans('customer'), 'value' => Tools::fixHtml($subject->nombre)];
        $data[] = ['key' => $tipoidfiscal, 'value' => $subject->cifnif];
        $data[] = ['key' => $this->i18n->trans('address'), 'value' => $this->combineAddress($subject->getDefaultAddress())];

        $partesContacto = array_filter([
            !empty($model->telefono1) ? $model->telefono1 : null,
            !empty($model->telefono2) ? $model->telefono2 : null,
            !empty($subject->email) ? $subject->email : null,
        ]);
        if ($partesContacto) $data[] = ['key' => $this->i18n->trans('contact'), 'value' => implode(' · ', $partesContacto)];

        if (Tools::settings('servicios', 'print_pdf_agent', false)) {
            $agent = $model->getAgent();
            $data[] = ['key' => $this->i18n->trans('agent'), 'value' => $agent->nombre];
        }

        if (Tools::settings('servicios', 'print_pdf_assigned', false)) {
            $data[] = ['key' => $this->i18n->trans('assigned'), 'value' => $model->asignado];
        }

        if ($model->fechagarantia) {
            $data[] = ['key' => $this->i18n->trans('warranty-until'), 'value' => str_replace('-', '/', $model->fechagarantia)];
        }

        return $data;
    }

    /**
     * Datos de los trabajos del servicio para su tabla, con las columnas elegidas en los ajustes.
     *
     * @param ServicioAT $model servicio.
     *
     * @return array
     */
    protected function worksData(ServicioAT &$model): array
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

            if (Tools::settings('servicios', 'print_pdf_work_dtopor', false)) {
                $data[$this->i18n->trans('percentage-discount')] = Tools::number($work->dtopor, 2) . ' %';
            }

            if (Tools::settings('servicios', 'print_pdf_work_net', false)) {
                $data[$this->i18n->trans('net')] = Tools::money(($work->precio - ($work->precio * $work->dtopor / 100)) * $work->cantidad);
            }

            if (Tools::settings('servicios', 'print_pdf_work_hours', false)) {
                $data[$this->i18n->trans('hours')] = Tools::number($work->calculateHours());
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
