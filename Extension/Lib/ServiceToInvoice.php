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

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Lib;

use Closure;
use FacturaScripts\Core\Tools;

/**
 * Para modificar el comportamiento o añadir pestañas o secciones a controladores de otros plugins (o del core)
 * podemos crear una extensión de ese controlador.
 *
 * https://facturascripts.com/publicaciones/extensiones-de-modelos
 */

/**
 * Description of ServiceToInvoice
 * @author       Carlos García Gómez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class ServiceToInvoice
{
    public function deliveryNote(): Closure
    {
        return function ($service, $newAlbaran) {
            // datos del servicio y vehículo en las observaciones del documento
            if (Tools::settings('servicios', 'service_vehicle_observations')){
                $newAlbaran->observaciones = $this->infoServiceMachine($service);
            }

            if (Tools::settings('servicios', 'document_observations') && $service->observaciones) {
                if ($newAlbaran->observaciones) $newAlbaran->observaciones .= "\n";
                $newAlbaran->observaciones .= $service->observaciones;
            }
            return $newAlbaran;
        };
    }

    public function estimation(): Closure
    {
        return function ($service, $newEstimation) {
            // datos del servicio y vehículo en las observaciones del documento
            if (Tools::settings('servicios', 'service_vehicle_observations')){
                $newEstimation->observaciones = $this->infoServiceMachine($service);
            }

            if (Tools::settings('servicios', 'document_observations') && $service->observaciones) {
                if ($newEstimation->observaciones) $newEstimation->observaciones .= "\n";
                $newEstimation->observaciones .= $service->observaciones;
            }
            return $newEstimation;
        };
    }

    public function invoice(): Closure
    {
        return function ($service, $newInvoice) {
            // datos del servicio y vehículo en las observaciones del documento
            if (Tools::settings('servicios', 'service_vehicle_observations')){
                $newInvoice->observaciones = $this->infoServiceMachine($service);
                $saveLine = true;
            }
            
            if (Tools::settings('servicios', 'document_observations') && $service->observaciones) {
                if ($newInvoice->observaciones) $newInvoice->observaciones .= "\n";
                $newInvoice->observaciones .= $service->observaciones;
            }
            return $newInvoice;
        };
    }


    protected function infoServiceMachine(): Closure
    {
        return function ($service, bool $expandir = false) {
            $observaciones = (Tools::settings('servicios', 'document_title') ?: Tools::trans('service') . ':')
                . ' '
                . $service->codigo;

            $partesEntrada = array_filter([
                (Tools::settings('servicios', 'document_start_date') && !empty($service->fecha)) ? str_replace('-', '/', $service->fecha) : null,
                (Tools::settings('servicios', 'document_start_hour') && !empty($service->hora)) ? substr($service->hora, 0, 5) : null,
            ]);
            $textoEntrada = $partesEntrada ? ($expandir ? ("\n" . '· ' . Tools::trans('entry-date') . ':') : (Tools::trans('check-in'))) . ' '. implode(' ', $partesEntrada) : null;

            $partesSalida = array_filter([
                (Tools::settings('servicios', 'document_end_date') && !empty($service->fechasalida)) ? str_replace('-', '/', $service->fechasalida) : null,
                (Tools::settings('servicios', 'document_end_hour') && !empty($service->horasalida)) ? substr($service->horasalida, 0, 5) : null,
            ]);
            $textoSalida = $partesSalida ? ($expandir ? ("\n" . '· ' . Tools::trans('departure-date') . ':') : (Tools::trans('check-out'))) . ' '. implode(' ', $partesSalida) : null;

            if ($expandir){
                $textoFechas = $textoEntrada . $textoSalida;
                $observaciones .= ($textoFechas !== '' ? $textoFechas : '');
            }else{
                $textoFechas = implode(' - ', array_filter([$textoEntrada, $textoSalida]));
                $observaciones .= ($textoFechas !== '' ? ' (' . $textoFechas . ')' : '');
            }

            if (Tools::settings('servicios', 'document_machine')) {
                foreach ($service->getMachines() as $machine) {
                    $observaciones .= ($observaciones !== '' ? "\n" : '')
                        . Tools::trans('vehicle')
                        . ': ';
//                        . ': ' . $machine->referencia       //matrícula
//                        . ' ' . $machine->nombre;

                    if ($expandir){
//                        $observaciones .= ' - ' . $service->odometro
//                            . ' ' . $machine->unidadodometro
//                            . "\n" . '· ' . Tools::trans('vehicle-identication-number') . ': ' . $machine->numserie; //vin
                        $observaciones .= $machine->nombre
                            . ' - ' . $service->odometro
                            . ' ' . $machine->unidadodometro
                            . "\n" . '· ' . $machine->referencia . ' (' . $machine->numserie . ')'; //matrícula (vin)

                    }else{ 
//                        $observaciones .= ' ' . $machine->numserie  //vin
//                            . ' - ' . $service->odometro
//                            . ' ' . $machine->unidadodometro;
                        $observaciones .= ($machine->referencia ? $machine->referencia . ' ' : '')    //matrícula
                            . $machine->nombre
                            . ($machine->numserie ? ' ' . $machine->numserie: '')    //vin
                            . ' - ' . $service->odometro
                            . ' ' . $machine->unidadodometro;
                    }
                }
            }
            return $observaciones;
        };
    }


    protected function lineService(): Closure
    {
        return function ($service, $newLine) {
            $newLine->descripcion = null;
            // ocultamos en esta linea los datos a cero (cantidad, precios, descuentos)
            $newLine->mostrar_cantidad = false;
            $newLine->mostrar_precio = false;

            // datos del servicio y vehículo en el cuerpo del documento
            if (!Tools::settings('servicios', 'service_vehicle_observations')){
                $newLine->descripcion = $this->infoServiceMachine($service, true);
            }

            if (Tools::settings('servicios', 'document_description') && $service->descripcion) {
                $newLine->descripcion .= "\n\n"
                    . Tools::trans('description') . "\n" . $service->descripcion;
            }

            if (Tools::settings('servicios', 'document_material') && $service->material) {
                $newLine->descripcion .= "\n\n"
                    . Tools::trans('material')
                    . "\n" . $service->material;
            }

            if (Tools::settings('servicios', 'document_solution') && $service->solucion) {
                $newLine->descripcion .= "\n\n"
                    . Tools::trans('solution')
                    . "\n" . $service->solucion;
            }
            return $newLine;
        };
    }
/*
    protected function lineWork(): Closure
    {
        return function ($doc, $work, $newLine) {
            if ($work->dtopor) {
                $newLine->dtopor = $work->dtopor;
            }
            return $newLine;
        };
    }
*/
    public function createViews(): Closure
    {
        return function() {
            // tu código aquí
            // createViews() se ejecuta una vez realizado el createViews() del controlador.
        };
    }

    public function execAfterAction(): Closure
    {
        return function($action) {
            // tu código aquí
            // execAfterAction() se ejecuta tras el execAfterAction() del controlador.
        };
    }

    public function execPreviousAction(): Closure
    {
        return function($action) {
            // tu código aquí
            // execPreviousAction() se ejecuta después del execPreviousAction() del controlador.
            // Si devolvemos false detenemos la ejecución del controlador.
        };
    }

    public function loadData(): Closure
    {
        return function($viewName, $view) {
            // tu código aquí
            // loadData() se ejecuta tras el loadData() del controlador. Recibe los parámetros $viewName y $view.
        };
    }

    public function selectAction(): Closure
    {
        return function($data, $required) {
            // tu código aquí
            // selectAction() se ejecuta antes de cargar datos en el widget select.
        };
    }
}
