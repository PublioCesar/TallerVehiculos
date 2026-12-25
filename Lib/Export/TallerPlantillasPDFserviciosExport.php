<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2024-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

use FacturaScripts\Plugins\Servicios\Lib\Export\PlantillasPDFserviciosExport as parentClass;
//use FacturaScripts\Dinamic\Lib\Export\PlantillasPDFserviciosExport as parentClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Pais;
use FacturaScripts\Dinamic\Model\ServicioAT;

/**
 * Description of PlantillasPDFserviciosExport
 * @author Daniel Fernández Giménez     <contacto@danielfg.es>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez         <publio@aumeq.es>
 */

class TallerPlantillasPDFserviciosExport extends parentClass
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
        $this->setFileName($title);
        if (isset($model->idempresa)) {
            $this->template->setEmpresa($model->idempresa);
        }
//        $this->template->setHeaderTitle($title);
        $this->template->setHeaderTitle('',true); //eliminamos el título en la primera linea

        $this->template->initMpdf();
        $this->template->initHtml();

        $this->titleData($model);
        $this->serviceData($model, $columns);
        $this->machineData($model);
        $this->descriptionData($model);        
        $this->materialData($model);
        $this->solutionData($model);        
        $this->observationData($model);
        $this->workData($model);
        $this->printSignatureBox($model);
        $this->printTextBlocks($model);

        if ((bool)Tools::settings('servicios', 'print_pdf_text_blocks', false) 
            & !empty(Tools::settings('servicios', 'print_pdf_footer_text', ''))) {
            $this->template->writeHTML('<br>');
        }

        $this->footerData($model);
        return false;
    }
    
    /**
     * @param ServicioAT $model
     */
    protected function titleData(ServicioAT $model): void
    {
        $titulo = Tools::settings('servicios', 'title', false) ?: Tools::trans('service') . ':';
        $titulo .= ' ' . $model->codigo;
        $this->template->writeHTML(nl2br('<div class="seccondary-box title">' . $titulo . '</div>'));
    }

    /**
     * Añade la tabla con los datos generales del servicio, excluyendo los campos desactivados en la configuración.
     *
     * @param ServicioAT $model
     * @param array $columns
     */
    protected function serviceData(ServicioAT $model, array $columns): void
    {
        // claves y orden en que se desean visualizar
        $claves = array_fill_keys(['fechaentrada', 'fechasalida', 'codcliente', 'cifnif', 'direccion'
            , 'contacto', 'codagente', 'asignado', 'fechagarantia'], null);

        $subject = $model->getSubject();
        $datos = $this->getModelColumnsData($model, $columns);
        $dataModel = array_replace($claves, array_intersect_key($datos, $claves));

        $partesEntrada = array_filter([
            (Tools::settings('servicios', 'document_start_date') && !empty($model->fecha)) ? str_replace('-', '/', $model->fecha) : null,
            (Tools::settings('servicios', 'document_start_hour') && !empty($model->hora)) ? substr($model->hora, 0, 5) : null,
        ]);

        if ($partesEntrada){
            $dataModel['fechaentrada'] = [
                'title' => Tools::trans('entry-date'),
                'value' => implode(' ', $partesEntrada),
            ];
        }else{
            unset($dataModel['fechaentrada']);
        }

        $partesSalida = array_filter([
            (Tools::settings('servicios', 'document_end_date') && !empty($model->fechasalida)) ? str_replace('-', '/', $model->fechasalida) : null,
            (Tools::settings('servicios', 'document_end_hour') && !empty($model->horasalida)) ? substr($model->horasalida, 0, 5) : null,
        ]);

        if ($partesSalida){
            $dataModel['fechasalida'] = [
                'title' => Tools::trans('departure-date'),
                'value' => implode(' ', $partesSalida),
            ];
        }else{
            unset($dataModel['fechasalida']);
        }

        $tipoidfiscal = empty($subject->tipoidfiscal) ? Tools::trans('cifnif') : $subject->tipoidfiscal;
        $dataModel['cifnif'] = [
            'title' => $tipoidfiscal,
            'value' => $subject->cifnif,
        ];

        $partesDireccionLinea1 = array_filter([
            !empty($subject->getDefaultAddress()->direccion) ? $subject->getDefaultAddress()->direccion : null,
            !empty($subject->getDefaultAddress()->apartado) ? $subject->getDefaultAddress()->apartado : null,
        ]);
        $direccion = implode(', ', $partesDireccionLinea1);

        $partesDireccionCiudad = array_filter([
            !empty($subject->getDefaultAddress()->ciudad) ? $subject->getDefaultAddress()->ciudad : null,
            !empty($subject->getDefaultAddress()->provincia) ? '(' . $subject->getDefaultAddress()->provincia . ')' : null,
        ]);
        $ciudad = implode(' ', $partesDireccionCiudad);

        $partesDireccionLinea2 = array_filter([
            !empty($subject->getDefaultAddress()->codpostal) ? $subject->getDefaultAddress()->codpostal : null,
            !empty($ciudad) ? $ciudad : null,
            !empty($subject->getDefaultAddress()->codpais) ? $subject->getDefaultAddress()->codpais : null,
            !empty($subject->getDefaultAddress()->codpais) ? Pais::findWhereEq('codpais', $subject->getDefaultAddress()->codpais)->nombre : null,
        ]);
        $direccion .= (empty($direccion) ? '' : '<br/>') . implode(', ', $partesDireccionLinea2);

        $dataModel['direccion'] = [
            'title' => Tools::trans('address'),
            'value' => $direccion,
        ];

        $partesContacto = array_filter([
            !empty($model->telefono1) ? $model->telefono1 : null,
            !empty($model->telefono2) ? $model->telefono2 : null,
            !empty($subject->email) ? $subject->email : null,
        ]);
        if ($partesContacto){
            $dataModel['contacto'] = [
                'title' => Tools::trans('contact'),
                'value' => implode(' · ', $partesContacto),
            ];
        }else{
            unset($dataModel['contacto']);
        }

        if (false === (bool)Tools::settings('servicios', 'print_pdf_agent', false)) {
            unset($dataModel['codagente']);
        }

        if (false === (bool)Tools::settings('servicios', 'print_pdf_assigned', false)) {
            unset($dataModel['asignado']);
        }

        if (empty($model->fechagarantia)) {
            unset($dataModel['fechagarantia']);
        }

        $this->template->addDualColumnTable($dataModel);
    }

    /**
     * Añade la tabla con la información de las máquinas del servicio, si la opción está activada.
     *
     * @param ServicioAT $model
     */
    protected function machineData(ServicioAT $model): void
    {
        $machines = $model->getMachines();
        if (empty($machines) || false === (bool)Tools::settings('servicios', 'print_pdf_machine_info', false)) {
            return;
        }

        $headers = [
            Tools::trans('vehicle'),
            Tools::trans('vehicle-identication-number'),
            Tools::trans('tuition'),
            Tools::trans('odometer'),
        ];

        $rows = [];
        foreach ($machines as $machine) {
            $rows[] = [
                $machine->nombre,
                $machine->numserie,
                $machine->referencia,
                $model->odometro . ' ' . $machine->unidadodometro,
            ];
        }

//        $this->addTablePage($headers, $rows, [], Tools::trans('machines'));
        $this->addTablePage($headers, $rows, []);
/*
            $html = '<table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">';
            $html .= '<tr>';
            foreach ($headers as $header) {
                $html .= '<td style="border: none; padding: 2px;"><strong>' . $header . '</td>';
            }
            $html .= '</tr><tr>';
            foreach ($rows as $machine) {
                $html .= '<td>' . $machine[0] . '</td>';
                $html .= '<td>' . $machine[1] . '</td>';
                $html .= '<td>' . $machine[2] . '</td>';
                $html .= '<td>' . $machine[3] . '</td>';
            }
            $html .= '</tr></table>';
            $this->template->writeHTML($html);
*/
    }


    /**
     * Añade la tabla con los trabajos del servicio, si la opción está activada.
     *
     * @param ServicioAT $model
     */
    protected function workData(ServicioAT $model): void
    {
        if (false === (bool)Tools::settings('servicios', 'print_pdf_works', false)) {
            return;
        }

        // sin trabajos no pintamos la tabla, que saldría solo con la cabecera
        $works = $model->getTrabajos();
        if (empty($works)) {
            return;
        }

        // titulo, valor, visible
        // en 'value' añadimos la función anónima que será llamada en el foreach
        $campos = [
            [
                'title'   => Tools::trans('from-date'),
                'value'   => fn($work) => $work->fechainicio,
                'visible' => true,
            ],
            [
                'title'   => Tools::trans('from-hour'),
                'value'   => fn($work) => $work->horainicio,
                'visible' => true,
            ],
            [
                'title'   => Tools::trans('until-date'),
                'value'   => fn($work) => $work->fechafin,
                'visible' => true,
            ],
            [
                'title'   => Tools::trans('until-hour'),
                'value'   => fn($work) => $work->horafin,
                'visible' => true,
            ],
            [
                'title'   => Tools::trans('obvervations'),
                'value'   => fn($work) => nl2br((string) $work->observaciones),
                'visible' => true,
            ],
            [
                'title'   => Tools::trans('reference'),
                'value'   => fn($work) => $work->referencia,
                'visible' => Tools::settings('servicios', 'print_pdf_work_reference', false),
            ],
            [
                'title'   => Tools::trans('description'),
                'value'   => fn($work) => $work->descripcion,
                'visible' => Tools::settings('servicios', 'print_pdf_work_description', false),
            ],
            [
                'title'   => Tools::trans('quantity'),
                'value'   => fn($work) => $work->cantidad,
                'visible' => Tools::settings('servicios', 'print_pdf_work_quantity', false),
            ],
            [
                'title'   => Tools::trans('price'),
                'value'   => fn($work) => Tools::money($work->precio),
                'visible' => Tools::settings('servicios', 'print_pdf_work_price', false),
            ],
            [
                'title'   => Tools::trans('percentage-discount'),
                'value'   => fn($work) => Tools::number($work->dtopor, 2) . ' %',
                'visible' => Tools::settings('servicios', 'print_pdf_work_dtopor', false),
            ],
            [
                'title'   => Tools::trans('net'),
                'value'   => fn($work) => Tools::money(($work->precio - ($work->precio * $work->dtopor / 100)) * $work->cantidad),
                'visible' => Tools::settings('servicios', 'print_pdf_work_net', false),
            ],
            [
                'title'   => Tools::trans('hours'),
                'value'   => fn($work) => $work->calculateHours(),
                'visible' => Tools::settings('servicios', 'print_pdf_work_hours', false),
            ],
        ];

        // filtramos y dejamos solo las columnas visibles
        $columnasVisibles = array_filter(
            $campos,
            fn(array $campo): bool => (bool) ($campo['visible'] ?? false)
        );

        $headers = array_column($columnasVisibles, 'title');

        $rows = [];
        foreach ($works as $work) {
            $dataWork = [];
            foreach ($columnasVisibles as $campo) {
                $dataWork[] = ($campo['value'])($work); //llamada a la función anónima
            }
            $rows[] = $dataWork;
        }

        $this->addTablePage($headers, $rows, [], Tools::trans('works'));
    }

    /**
     * Imprime cuadro de firmas configurados en ajustes respetando el estilo de la plantilla activa.
     */
    protected function printSignatureBox(): void
    {
        if (false === (bool)Tools::settings('servicios', 'print_pdf_signature_box', false)) {
            return;
        }

        $datos = [];
    //    $firma = Tools::fixHtml('<div class="end-text" style="text-align: center; color: #777777;"><br>' . Tools::trans('client-signature') . '<br><br><br></div>');
        $firma = Tools::fixHtml(
            '<table style="border: none; border-collapse: collapse;">'
            . '<tr><td style="width: 90px; height: 15mm; vertical-align: middle; text-align: center; color: #b3b3b3;">'
            . str_replace(' ', '<br>', Tools::trans('client-signature'))
            . '</td></tr></table>'
        );

        for ($i = 1; $i <= 5; $i++) {
            $texto = (string) Tools::settings('servicios', 'signature_box_text_' . $i, '');
            if ($texto !== '') {
                $datos[] = [
                    Tools::fixHtml($texto),
                    $firma,
                ];
            }
        }

        if (empty($datos)) {
            return;
        }

        $titulo = (string) Tools::settings('servicios', 'signature_box_title', '');
        $tituloHtml = $titulo !== ''
            ? Tools::fixHtml('<div class="text-center">' . $titulo . '</div>')
            : '';

        $this->addTablePage(['', ''], $datos, [], $tituloHtml);
    }

    /**
     * imprime bloques de texto configurados en los ajustes
     */
    protected function printTextBlocks(): void
    {
        if (false === (bool)Tools::settings('servicios', 'print_pdf_text_blocks', false)) {
            return;
        }

        $html = '';

        for ($i = 1; $i <= 5; $i++) {
            $titulo = trim((string) Tools::settings('servicios', 'block_title_' . $i, ''));
            $texto  = trim((string) Tools::settings('servicios', 'block_text_' . $i, ''));

            if ($titulo === '' && $texto === '') {
                continue;
            }

            // Añade separación solo si ya se ha pintado algún bloque anterior
            if ($html !== '') {
                $html .= '<br>';
            }

            if ($titulo !== '') {
                $html .= '<div><strong>' . Tools::fixHtml($titulo) . '</strong></div>';
            }

            if ($texto !== '') {
                $html .= '<div>' . nl2br(Tools::fixHtml($texto)) . '</div>';
            }
        }

        if ($html !== '') {
            $this->template->writeHTML($html);
        }
    }
}