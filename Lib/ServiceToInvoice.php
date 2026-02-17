<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\Servicios\Lib\ServiceToInvoice.php,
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

namespace FacturaScripts\Plugins\TallerVehiculos\Lib;

use DateTimeImmutable;
use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\AlbaranCliente;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\FacturaCliente;
use FacturaScripts\Dinamic\Model\PresupuestoCliente;
use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Dinamic\Model\TrabajoAT;
use FacturaScripts\Dinamic\Model\MaquinaAT;
use FacturaScripts\Plugins\Servicios\Lib\ServiceToInvoice as parentClass;

/**
 * Description of ServiceToInvoice
 * 
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class ServiceToInvoice extends parentClass
{
    /**
     * Presupuesto
     * @param ServicioAT &$service
     *
     * @return bool
     */
    public static function deliveryNote(ServicioAT &$service): bool
    {
        $customer = new Cliente();
        if (false === $customer->load($service->codcliente)) {
            return false;
        }

        // start transaction
        $db = new DataBase();
        $db->beginTransaction();

        $newAlbaran = new AlbaranCliente();
        $newAlbaran->setSubject($customer);
        $newAlbaran->codagente = $service->codagente ?? $newAlbaran->codagente;
        $newAlbaran->codalmacen = $service->codalmacen;
        $newAlbaran->idempresa = $service->idempresa;
        $newAlbaran->idservicio = $service->idservicio;
        $newAlbaran->nick = $service->nick;

        // datos del servicio y vehículo en las observaciones del documento
        if (Tools::settings('servicios', 'service_vehicle_observations')){
            $newAlbaran->observaciones .= Tools::fixHtml((Tools::settings('servicios', 'document_title') ? Tools::settings('servicios', 'document_title') : Tools::lang()->trans('service').':')
                . ' ' . $service->codigo
            );

            if (Tools::settings('servicios', 'document_start_date') || Tools::settings('servicios', 'document_end_date')) $fechas = static::periodo($service);

            if (Tools::settings('servicios', 'document_start_date')) {
                $newAlbaran->observaciones .= ' ' . Tools::fixHtml('('
                    . str_replace('-', '/', $fechas['startDate'])
                    . (Tools::settings('servicios', 'document_start_hour') && $fechas['startHour'] ? ' ' . substr($fechas['startHour'], 0, 5) : '')
                    . (Tools::settings('servicios', 'document_end_date') && $fechas['endDate'] && ($fechas['startDate'] <> $fechas['endDate'] || $fechas['endHour']) ? '' : ')')
                );
                
            }

            if (Tools::settings('servicios', 'document_end_date') && $fechas['endDate'] && ($fechas['startDate'] <> $fechas['endDate'] || $fechas['endHour'])) {
                $newAlbaran->observaciones .= ' ' . Tools::fixHtml('- '
                    . ($fechas['startDate'] === $fechas['endDate'] ? '' : str_replace('-', '/', '' . $fechas['endDate']))
                    . (Tools::settings('servicios', 'document_end_hour') && $fechas['endHour'] ? ' ' . substr($fechas['endHour'], 0, 5) : '')
                    . ')'
                );
            }

            $machine = new MaquinaAT();
            if ($machine->load($service->idmaquina)){
                $newAlbaran->observaciones .= "\n";
                $newAlbaran->observaciones .= Tools::fixHtml(Tools::lang()->trans('vehicle') . ': ' 
                . $machine->referencia 
                . ' ' . $machine->nombre
                . ' ' . $machine->numserie
                . ' - ' . $service->odometro
                . ' ' . $machine->unidadodometro
                );
            }
        }

        if(Tools::settings('servicios', 'document_observations', false) && $service->observaciones){
            if (Tools::settings('servicios', 'service_vehicle_observations')) $newAlbaran->observaciones .= "\n";
            $newAlbaran->observaciones .= Tools::fixHtml($service->observaciones);
        }

        if ($service->hasColumn('idproyecto') &&
            $newAlbaran->hasColumn('idproyecto') &&
            $service->idproyecto) {
            $newAlbaran->idproyecto = $service->idproyecto;
        }

        $pipe = new self();
        $pipeAlbaran = $pipe->pipe('deliveryNote', $service, $newAlbaran);
        if ($pipeAlbaran) {
            $newAlbaran = $pipeAlbaran;
        }

        if (false === $newAlbaran->save()) {
            $db->rollback();
            return false;
        }

        if (false === static::addLineService($newAlbaran, $service)) {
            $db->rollback();
            return false;
        }

        $found = false;
        foreach ($service->getTrabajos() as $work) {
            if ($work->estado !== TrabajoAT::STATUS_MAKE_DELIVERY_NOTE) {
                continue;
            }

            $found = true;
            if (false === static::addLineWork($newAlbaran, $work, TrabajoAT::STATUS_DELIVERY_NOTE)) {
                $db->rollback();
                return false;
            }
        }

        if (false === $found) {
            Tools::log()->warning('no-works-to-delivery-note');
            $db->rollback();
            return false;
        }

        return static::recalculate($newAlbaran, $db);
    }

    /**
     * Albarán
     * @param ServicioAT &$service
     *
     * @return bool
     */
    public static function estimation(ServicioAT &$service): bool
    {
        $customer = new Cliente();
        if (false === $customer->load($service->codcliente)) {
            return false;
        }

        // start transaction
        $db = new DataBase();
        $db->beginTransaction();

        $newEstimation = new PresupuestoCliente();
        $newEstimation->setSubject($customer);
        $newEstimation->codagente = $service->codagente ?? $newEstimation->codagente;
        $newEstimation->codalmacen = $service->codalmacen;
        $newEstimation->idempresa = $service->idempresa;
        $newEstimation->idservicio = $service->idservicio;
        $newEstimation->nick = $service->nick;

        // datos del servicio y vehículo en las observaciones del documento
        if (Tools::settings('servicios', 'service_vehicle_observations')){
            $newEstimation->observaciones .= Tools::fixHtml((Tools::settings('servicios', 'document_title') ? Tools::settings('servicios', 'document_title') : Tools::lang()->trans('service').':')
                . ' ' . $service->codigo
            );

            if (Tools::settings('servicios', 'document_start_date') || Tools::settings('servicios', 'document_end_date')) $fechas = static::periodo($service);

            if (Tools::settings('servicios', 'document_start_date')) {
                $newEstimation->observaciones .= ' ' . Tools::fixHtml('('
                    . str_replace('-', '/', $fechas['startDate'])
                    . (Tools::settings('servicios', 'document_start_hour') && $fechas['startHour'] ? ' ' . substr($fechas['startHour'], 0, 5) : '')
                    . (Tools::settings('servicios', 'document_end_date') && $fechas['endDate'] && ($fechas['startDate'] <> $fechas['endDate'] || $fechas['endHour']) ? '' : ')')
                );
                
            }

            if (Tools::settings('servicios', 'document_end_date') && $fechas['endDate'] && ($fechas['startDate'] <> $fechas['endDate'] || $fechas['endHour'])) {
                $newEstimation->observaciones .= ' ' . Tools::fixHtml('- '
                    . ($fechas['startDate'] === $fechas['endDate'] ? '' : str_replace('-', '/', '' . $fechas['endDate']))
                    . (Tools::settings('servicios', 'document_end_hour') && $fechas['endHour'] ? ' ' . substr($fechas['endHour'], 0, 5) : '')
                    . ')'
                );
            }

            $machine = new MaquinaAT();
            if ($machine->load($service->idmaquina)){
                $newEstimation->observaciones .= "\n";
                $newEstimation->observaciones .= Tools::fixHtml(Tools::lang()->trans('vehicle') . ': ' 
                . $machine->referencia 
                . ' ' . $machine->nombre
                . ' ' . $machine->numserie
                . ' - ' . $service->odometro
                . ' ' . $machine->unidadodometro
                );
            }
        }

        if(Tools::settings('servicios', 'document_observations', false) && $service->observaciones){
            if (Tools::settings('servicios', 'service_vehicle_observations')) $newEstimation->observaciones .= "\n";
            $newEstimation->observaciones .= Tools::fixHtml($service->observaciones);
        }

        if ($service->hasColumn('idproyecto') &&
            $newEstimation->hasColumn('idproyecto') &&
            $service->idproyecto) {
            $newEstimation->idproyecto = $service->idproyecto;
        }

        $pipe = new self();
        $pipeEstimation = $pipe->pipe('estimation', $service, $newEstimation);
        if ($pipeEstimation) {
            $newEstimation = $pipeEstimation;
        }

        if (false === $newEstimation->save()) {
            $db->rollback();
            return false;
        }

        if (false === static::addLineService($newEstimation, $service)) {
            $db->rollback();
            return false;
        }

        $found = false;
        foreach ($service->getTrabajos() as $work) {
            if ($work->estado !== TrabajoAT::STATUS_MAKE_ESTIMATION) {
                continue;
            }

            $found = true;
            if (false === static::addLineWork($newEstimation, $work, TrabajoAT::STATUS_ESTIMATION)) {
                $db->rollback();
                return false;
            }
        }

        if (false === $found) {
            Tools::log()->warning('no-works-to-estimation');
            $db->rollback();
            return false;
        }

        return static::recalculate($newEstimation, $db);
    }

    /**
     * Factura
     * @param ServicioAT &$service
     *
     * @return bool
     */
    public static function invoice(ServicioAT &$service): bool
    {
        $customer = new Cliente();
        if (false === $customer->load($service->codcliente)) {
            return false;
        }

        // start transaction
        $db = new DataBase();
        $db->beginTransaction();

        $newInvoice = new FacturaCliente();
        $newInvoice->setSubject($customer);
        $newInvoice->codagente = $service->codagente ?? $newInvoice->codagente;
        $newInvoice->codalmacen = $service->codalmacen;
        $newInvoice->idempresa = $service->idempresa;
        $newInvoice->idservicio = $service->idservicio;
        $newInvoice->nick = $service->nick;

        // datos del servicio y vehículo en las observaciones del documento
        if (Tools::settings('servicios', 'service_vehicle_observations')){
            $newInvoice->observaciones .= Tools::fixHtml((Tools::settings('servicios', 'document_title') ? Tools::settings('servicios', 'document_title') : Tools::lang()->trans('service').':')
                . ' ' . $service->codigo
            );

            if (Tools::settings('servicios', 'document_start_date') || Tools::settings('servicios', 'document_end_date')) $fechas = static::periodo($service);

            if (Tools::settings('servicios', 'document_start_date')) {
                $newInvoice->observaciones .= ' ' . Tools::fixHtml('('
                    . str_replace('-', '/', $fechas['startDate'])
                    . (Tools::settings('servicios', 'document_start_hour') && $fechas['startHour'] ? ' ' . substr($fechas['startHour'], 0, 5) : '')
                    . (Tools::settings('servicios', 'document_end_date') && $fechas['endDate'] && ($fechas['startDate'] <> $fechas['endDate'] || $fechas['endHour']) ? '' : ')')
                );
                
            }

            if (Tools::settings('servicios', 'document_end_date') && $fechas['endDate'] && ($fechas['startDate'] <> $fechas['endDate'] || $fechas['endHour'])) {
                $newInvoice->observaciones .= ' ' . Tools::fixHtml('- '
                    . ($fechas['startDate'] === $fechas['endDate'] ? '' : str_replace('-', '/', '' . $fechas['endDate']))
                    . (Tools::settings('servicios', 'document_end_hour') && $fechas['endHour'] ? ' ' . substr($fechas['endHour'], 0, 5) : '')
                    . ')'
                );
            }

            $machine = new MaquinaAT();
            if ($machine->load($service->idmaquina)){
                $newInvoice->observaciones .= "\n";
                $newInvoice->observaciones .= Tools::fixHtml(Tools::lang()->trans('vehicle') . ': ' 
                . $machine->referencia 
                . ' ' . $machine->nombre
                . ' ' . $machine->numserie
                . ' - ' . $service->odometro
                . ' ' . $machine->unidadodometro
                );
            }
        }

        if(Tools::settings('servicios', 'document_observations', false) && $service->observaciones){
            if (Tools::settings('servicios', 'service_vehicle_observations')) $newInvoice->observaciones .= "\n";
            $newInvoice->observaciones .= Tools::fixHtml($service->observaciones);
        }

        if ($service->hasColumn('idproyecto') &&
            $newInvoice->hasColumn('idproyecto') &&
            $service->idproyecto) {
            $newInvoice->idproyecto = $service->idproyecto;
        }

        $pipe = new self();
        $pipeInvoice = $pipe->pipe('invoice', $service, $newInvoice);
        if ($pipeInvoice) {
            $newInvoice = $pipeInvoice;
        }

        if (false === $newInvoice->save()) {
            $db->rollback();
            return false;
        }

        if (false === static::addLineService($newInvoice, $service)) {
            $db->rollback();
            return false;
        }

        $found = false;
        foreach ($service->getTrabajos() as $work) {
            if ($work->estado !== TrabajoAT::STATUS_MAKE_INVOICE) {
                continue;
            }

            $found = true;
            if (false === static::addLineWork($newInvoice, $work, TrabajoAT::STATUS_INVOICED)) {
                $db->rollback();
                return false;
            }
        }

        if (false === $found) {
            Tools::log()->warning('no-works-to-invoice');
            $db->rollback();
            return false;
        }

        return static::recalculate($newInvoice, $db);
    }

    /**
     * @param SalesDocument &$doc
     * @param ServicioAT $service
     *
     * @return bool
     */
    protected static function addLineService(SalesDocument &$doc, ServicioAT $service): bool
    {
        $saveLine = false;

        $newLine = $doc->getNewLine();
        $newLine->cantidad = 0;
        $newLine->codimpuesto = null;
        $newLine->iva = 0;
        $newLine->mostrar_cantidad = 0;
        $newLine->mostrar_precio = 0;
        $newLine->descripcion = '';

        // datos del servicio y vehículo en el cuerpo del documento
        if (!Tools::settings('servicios', 'service_vehicle_observations')){
            $newLine->descripcion .= (Tools::settings('servicios', 'document_title') ? Tools::settings('servicios', 'document_title') : Tools::lang()->trans('service').':') . ' ' . $service->codigo;

            if (Tools::settings('servicios', 'document_start_date') || Tools::settings('servicios', 'document_end_date')) $fechas = static::periodo($service);

            if (Tools::settings('servicios', 'document_start_date')) {
                $newLine->descripcion .= "\n· "
                    . Tools::lang()->trans('start-date') . ': ' . str_replace('-', '/', $fechas['startDate'])
                    . (Tools::settings('servicios', 'document_start_hour') && $fechas['startHour'] ? ' ' . $fechas['startHour'] : ''
                );

                $saveLine = true;
            }

            if (Tools::settings('servicios', 'document_end_date') && $fechas['endDate'] && ($fechas['startDate'] <> $fechas['endDate'] || $fechas['endHour'])) {
                $newLine->descripcion .= "\n· "
                    . Tools::lang()->trans('end-date') . ': ' . str_replace('-', '/', $fechas['endDate'])
                    . (Tools::settings('servicios', 'document_end_hour') && $fechas['endHour'] ? ' ' . $fechas['endHour'] : ''
                );

                $saveLine = true;
            }

            if (Tools::settings('servicios', 'document_machine')) {
//                $newLine->descripcion .= "\n";
                foreach ($service->getMachines() as $machine) {
                    $newLine->descripcion .= "\n"
                        . Tools::fixHtml(Tools::lang()->trans('vehicle')
                            .': ' . $machine->referencia 
                            . ' ' . $machine->nombre
                            . ' - ' . $service->odometro
                            . ' ' . $machine->unidadodometro
                        );
                    if ($machine->numserie){    
                        $newLine->descripcion .= "\n"
                            . '· '
                            . Tools::fixHtml(Tools::lang()->trans('vehicle-identication-number')
                                . ': '
                                . $machine->numserie
                            );
                    }
                    $saveLine = true;
                }
            }
        }

        if (Tools::settings('servicios', 'document_description') && $service->descripcion) {
//            $newLine->descripcion .= "\n\n"
            $newLine->descripcion .= "\n"
                . Tools::lang()->trans('description')
//                . "\n· " . $service->descripcion;
                . "\n· " . str_replace("\n", "\n· ", $service->descripcion);
            $saveLine = true;
        }

        if (Tools::settings('servicios', 'document_material') && $service->material) {
//            $newLine->descripcion .= "\n\n"
            $newLine->descripcion .= "\n"
                . Tools::lang()->trans('material')
                . "\n· " . str_replace("\n", "\n· ", $service->material);
            $saveLine = true;
        }

        if (Tools::settings('servicios', 'document_solution') && $service->solucion) {
//            $newLine->descripcion .= "\n\n"
            $newLine->descripcion .= "\n"
                . Tools::lang()->trans('solution')
                . "\n· " . str_replace("\n", "\n· ", $service->solucion);
            $saveLine = true;
        }

        $pipe = new self();
        $pipeLine = $pipe->pipe('lineService', $service, $newLine);
        if ($pipeLine) {
            $newLine = $pipeLine;
        }

        if ($saveLine && false === $newLine->save()) {
            return false;
        }

        return true;
    }

    /**
     * @param SalesDocument &$doc
     * @param TrabajoAT &$work
     * @param int $estado
     *
     * @return bool
     */
    protected static function addLineWork(SalesDocument &$doc, TrabajoAT &$work, int $estado): bool
    {
        $newLine = empty($work->referencia) ? $doc->getNewLine() : $doc->getNewProductLine($work->referencia);
        $newLine->cantidad = $work->cantidad;
        $newLine->idTrabajo = $work->idTrabajo;
        if ($work->precio) {
            $newLine->pvpunitario = $work->precio;
        }

        //añadimos el descuento
        if ($work->dtopor) {
            $newLine->dtopor = $work->dtopor;
        }

        if ($work->descripcion) {
            $newLine->descripcion = $work->descripcion;
        }

        $work->estado = $estado;

        $pipe = new self();
        $pipeLine = $pipe->pipe('lineWork', $doc, $work, $newLine);
        if ($pipeLine) {
            $newLine = $pipeLine;
        }

        if (false === $work->save() || false === $newLine->save()) {
            return false;
        }

        return true;
    }

    /**
     * @param ServicioAT &$service
     *
     * @return array
     */
    protected static function periodo(ServicioAT &$service): array
    {
        $startDate = $service->fecha;
        $startHour = $service->hora;
        $endDate = $service->fechasalida;
        $endHour = '';
        foreach ($service->getTrabajos() as $work) {
            if ($work->fechainicio){
                $serviceDate = DateTimeImmutable::createFromFormat('d-m-Y H:i:s', $service->fecha . ' ' . $service->hora);
                $workDate = DateTimeImmutable::createFromFormat('d-m-Y H:i:s', $work->fechainicio . ' ' . $work->horainicio);
                if ($workDate < $serviceDate){
                    $startDate = $work->fechainicio;
                    $startHour = $work->horainicio;
                }
            }
            if ($work->fechafin){
                $serviceDate = ($service->fechasalida ? DateTimeImmutable::createFromFormat('d-m-Y', $service->fechasalida) : DateTimeImmutable::createFromFormat('d-m-Y H:i:s', $service->fecha . ' ' . $service->hora));
                $workDate = ($work->horafin ? DateTimeImmutable::createFromFormat('d-m-Y H:i:s', $work->fechafin . ' ' . $work->horafin) : DateTimeImmutable::createFromFormat('d-m-Y', $work->fechafin));
                if ($workDate > $serviceDate){
                    $endDate = $work->fechafin;
                    $endHour = $work->horafin;
                }
            }

        }
        return [
            'startDate' => $startDate,
            'startHour' => $startHour,
            'endDate' => $endDate,
            'endHour' => $endHour
        ];
    }
}
