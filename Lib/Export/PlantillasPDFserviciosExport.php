<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\Servicios\Lib\Export\PlantillasPDFServiciosExport.php,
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
use FacturaScripts\Dinamic\Model\Pais;
use FacturaScripts\Plugins\Servicios\Lib\Export\PlantillasPDFserviciosExport as parentClass;

/**
 * Description of PlantillasPDFserviciosExport
 * 
 * @author Daniel Fernández Giménez <hola@danielfg.es>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class PlantillasPDFserviciosExport extends parentClass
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
//        $this->template->showHeaderTitle = ('ServicioAT' != $model->modelClassName());
        $this->template->initMpdf();
        $this->template->initHtml();

        $this->titleData($model);
        $this->serviceData($model, $columns);
        if ((bool)Tools::settings('servicios', 'print_pdf_machine_info', false) && $model->GetMachines()) $this->machineData($model);
        if ($model->descripcion) $this->descriptionData($model);
        if ((bool)Tools::settings('servicios', 'print_pdf_material', false) && $model->material) $this->materialData($model);
        if ((bool)Tools::settings('servicios', 'print_pdf_solution', false) && $model->solucion) $this->solutionData($model);
        if ((bool)Tools::settings('servicios', 'print_pdf_observations', false) && $model->observaciones) $this->observationData($model);
        if ((bool)Tools::settings('servicios', 'print_pdf_works', false) && $model->getTrabajos()) $this->workData($model);
        if ((bool)Tools::settings('servicios', 'print_pdf_signature_box', false)) $this->printSignatureBox();
        if ((bool)Tools::settings('servicios', 'print_pdf_text_blocks', false)) $this->printTextBlocks();

        $this->footerData($model);
        return false;
    }

    /**
     * @param ServicioAT $model
     */
    protected function titleData(ServicioAT $model): void
    {
        $titulo = Tools::settings('servicios', 'title', false) ? Tools::settings('servicios', 'title', '') : Tools::trans('service') . ':';
        $titulo .= ' ' . $model->codigo;

        $this->template->writeHTML(nl2br('<div class="seccondary-box title">' . $titulo . '</div>'));
    }

    /**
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
                $model->odometro . ' '. $machine->unidadodometro,
            ];
        }

        $this->addTablePage($headers, $rows, [], '');
    }

    /**
     * @param ServicioAT $model
     * @param array $columns
     */
    protected function serviceData(ServicioAT $model, array $columns): void
    {
        $subject = $model->getSubject();

        $dataModel['fecha'] = [
            'title' => Tools::trans('date_entry'),
            'value' => $model->fecha . ' ' . $model->hora,
        ];

        if (!empty($model->fechasalida)){
            $dataModel['salida'] = [
                'title' => Tools::trans('expected-departure-date'), 
                'value' => Tools::fixHtml($model->fechasalida)
            ];
        } 

        $dataModel['empresa'] = [
            'title' => Tools::trans('customer'),
            'value' => $subject->nombre,
        ];

        $tipoidfiscal = empty($subject->tipoidfiscal) ? Tools::trans('cifnif') : $subject->tipoidfiscal;
        $dataModel[$tipoidfiscal] = [
            'title' => $tipoidfiscal,
            'value' => $subject->cifnif,
        ];

        $direccion = $this->combineAddress($model);
        $dataModel['address'] = [
            'title' => Tools::trans('address'),
            'value' => $direccion,
        ];

        $contacto = empty($subject->telefono1) ? '' : $subject->telefono1;
        $contacto .= empty($subject->telefono2) ? '' : ' - ' . $subject->telefono2;
        $contacto .= empty($subject->email) ? '' : ' ' . $subject->email;
        $dataModel['contact'] = [
            'title' => Tools::trans('contact'),
            'value' => $contacto,
        ];

        if (Tools::settings('servicios', 'print_pdf_agent', false)) {
            $dataModel['agent'] = [
                'title' => Tools::trans('agent'),
                'value' => $model->getAgent()->nombre,
            ];
        }

        if (Tools::settings('servicios', 'print_pdf_assigned', false)) {
            $dataModel['assigned'] = [
                'title' => Tools::trans('assigned'),
                'value' => $model->asignado,
            ];
        }

        $this->template->addDualColumnTable($dataModel);
    }

   /**
     * Imprime cuadro de firmas.
     */
    protected function printSignatureBox(): void
    {
        $titulo = '';
        $datos = [];
        $titulosColumnas = ['', ''];

        $colOptiones = array('texto' => ['justification' => 'left', 'width' => 450], 'firma' => ['heigth' => 100,'justification' => 'center']);
        $opciones = ['width' => 534, 'showHeadings' => 0, 'shaded' => 0, 'cols' => $colOptiones];

        if (Tools::settings('servicios', 'signature_box_title', '')) {
            $titulo = Tools::fixHtml('<div class="text-center">' .Tools::settings('servicios', 'signature_box_title', '') . '</div>');
        }

        if (Tools::settings('servicios', 'signature_box_text_1', '')) {
            $datos[] = [
                Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_1', '')),
                Tools::fixHtml('<div class="end-text"><br>' . Tools::trans('client-signature') . '<br><br><br></div>'),
            ];
        }

        if (Tools::settings('servicios', 'signature_box_text_2', '')) {
            $datos[] = [
                Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_2', '')),
                Tools::fixHtml('<div class="end-text"><br>' . Tools::trans('client-signature') . '<br><br><br></div>'),
            ];
        }

        if (Tools::settings('servicios', 'signature_box_text_3', '')) {
            $datos[] = [
                Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_3', '')),
                Tools::fixHtml('<div class="end-text"><br>' . Tools::trans('client-signature') . '<br><br><br></div>'),
//                Tools::fixHtml('<div class="end-text">' . Tools::trans('client-signature') . '</div>'),
            ];
        }

        if (Tools::settings('servicios', 'signature_box_text_4', '')) {
            $datos[] = [
                Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_4', '')),
                Tools::fixHtml('<div class="end-text"><br>' . Tools::trans('client-signature') . '<br><br><br></div>'),
            ];
        }

        if (Tools::settings('servicios', 'signature_box_text_5', '')) {
            $datos[] = [
                Tools::fixHtml(Tools::settings('servicios', 'signature_box_text_5', '')),
                Tools::fixHtml('<div class="end-text"><br>' . Tools::trans('client-signature') . '<br><br><br></div>'),
            ];
        }

        $this->addTablePage($titulosColumnas, $datos, [], $titulo);
    }

   /**
     * Imprime bloques de texto.
     */
    protected function printTextBlocks(): void
    {
        if (Tools::settings('servicios', 'block_title_1', '')) {
            $this->template->writeHTML('<strong>' . Tools::settings('servicios', 'block_title_1', '') . '</strong>');
        }
 
        if (Tools::settings('servicios', 'block_text_1', '')) {
            $this->template->writeHTML('<div>' . Tools::settings('servicios', 'block_text_1', '') . '</div>');
        }

        if (Tools::settings('servicios', 'block_title_2', '') || Tools::settings('servicios', 'block_text_2', '')) $this->template->writeHTML('<br>');

        if (Tools::settings('servicios', 'block_title_2', '')) {
            $this->template->writeHTML('<strong>' . Tools::settings('servicios', 'block_title_2', '') . '</strong>');
        }
 
        if (Tools::settings('servicios', 'block_text_2', '')) {
            $this->template->writeHTML('<div>' . Tools::settings('servicios', 'block_text_2', '') . '</div>');
        }

        if (Tools::settings('servicios', 'block_title_3', '') || Tools::settings('servicios', 'block_text_3', '')) $this->template->writeHTML('<br>');

        if (Tools::settings('servicios', 'block_title_3', '')) {
            $this->template->writeHTML('<strong>' . Tools::settings('servicios', 'block_title_3', '') . '</strong>');
        }
 
        if (Tools::settings('servicios', 'block_text_3', '')) {
            $this->template->writeHTML('<div>' . Tools::settings('servicios', 'block_text_3', '') . '</div>');
        }

        if (Tools::settings('servicios', 'block_title_4', '') || Tools::settings('servicios', 'block_text_4', '')) $this->template->writeHTML('<br>');

        if (Tools::settings('servicios', 'block_title_4', '')) {
            $this->template->writeHTML('<strong>' . Tools::settings('servicios', 'block_title_4', '') . '</strong>');
        }
 
        if (Tools::settings('servicios', 'block_text_4', '')) {
            $this->template->writeHTML('<div>' . Tools::settings('servicios', 'block_text_4', '') . '</div>');
        }

        if (Tools::settings('servicios', 'block_title_5', '') || Tools::settings('servicios', 'block_text_5', '')) $this->template->writeHTML('<br>');

        if (Tools::settings('servicios', 'block_title_5', '')) {
            $this->template->writeHTML('<strong>' . Tools::settings('servicios', 'block_title_5', '') . '</strong>');
        }
 
        if (Tools::settings('servicios', 'block_text_5', '')) {
            $this->template->writeHTML('<div>' . Tools::settings('servicios', 'block_text_5', '') . '</div>');
        }
    }

    /**
     * @param ServicioAT $model
     *
     * @return string
     */
    protected function combineAddress(ServicioAT $model): string
    {
        $defaultAddress = $model->getSubject()->getDefaultAddress();
        $country = new Pais();
        $pais = $country->load($defaultAddress->codpais) ? Tools::fixHtml($country->nombre) : '';
        $completeAddress = Tools::fixHtml($defaultAddress->direccion);
        $completeAddress .= empty($defaultAddress->apartado) ? '' : ', ' . Tools::trans('box') . ' ' . $defaultAddress->apartado;
        $completeAddress .= empty($defaultAddress->codpostal) ? '' : "<br>" . $defaultAddress->codpostal;
        $completeAddress .= empty($defaultAddress->ciudad) ? '' : ', ' . Tools::fixHtml($defaultAddress->ciudad);
        $completeAddress .= empty($defaultAddress->provincia) ? '' : ' (' . Tools::fixHtml($defaultAddress->provincia) . ')';
        $completeAddress .= empty($defaultAddress->codpais) ? '' : ', ' . Tools::fixHtml($pais);
        return $completeAddress;
    }
}