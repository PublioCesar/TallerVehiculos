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

namespace FacturaScripts\Plugins\TallerVehiculos\Lib;

use FacturaScripts\Plugins\Servicios\Lib\ServiceToInvoice as parentClass;
//use FacturaScripts\Dinamic\Lib\ServiceToInvoice as parentClass;
use FacturaScripts\Core\Model\Base\SalesDocument;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\ServicioAT;


/**
 * Un controlador es básicamente una página o una opción del menú de FacturaScripts.
 *
 * https://facturascripts.com/publicaciones/los-controladores-410
 */

/**
 * Description of ServiceToInvoice
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <publio@aumeq.es>
 * 
 * SÓLO incluiremos aquí los métodos que no se puedan implementar mediante Closure.
 * Siempre que sea posible, desarrollar el método en ../TallerVehiculos/Extensión/Lib/ServiceToInvoice.php
*/

class ServiceToInvoice extends parentClass
{
    /**
     * Añade al documento la línea de cabecera del servicio (cantidad 0) con los datos que activen los ajustes «document_*». Solo se guarda si se añadió algún dato.
     *
     * @param SalesDocument $doc     documento.
     * @param ServicioAT    $service servicio.
     *
     * @return bool
     */
    protected static function addLineService(SalesDocument &$doc, ServicioAT $service): bool
    {
        $saveLine = false;

        $newLine = $doc->getNewLine();
        $newLine->cantidad = 0;
        $newLine->descripcion = Tools::trans('service') . ': ' . $service->codigo;
        $newLine->codimpuesto = null;
        $newLine->iva = 0;

        if (Tools::settings('servicios', 'document_machine')) {
            foreach ($service->getMachines() as $machine) {
                $newLine->descripcion .= "\n"
                    . Tools::trans('machine') . ': ' . $machine->nombre;

                if ($machine->numserie) {
                    $newLine->descripcion .= ' (' . $machine->numserie . ')';
                }

                $saveLine = true;
            }
        }

        if (Tools::settings('servicios', 'document_start_date')) {
            $startDate = $service->fecha;
            foreach ($service->getTrabajos() as $work) {
                if (strtotime($work->fechainicio) < strtotime($startDate)) {
                    $startDate = $work->fechainicio;
                }
            }

            $newLine->descripcion .= "\n"
                . Tools::trans('start-date') . ': ' . $startDate;

            $saveLine = true;
        }

        if (Tools::settings('servicios', 'document_end_date')) {
            $endDate = $service->fecha;
            foreach ($service->getTrabajos() as $work) {
                if (strtotime($work->fechafin) > strtotime($endDate)) {
                    $endDate = $work->fechafin;
                }
            }

            $newLine->descripcion .= "\n"
                . Tools::trans('end-date') . ': ' . $endDate;

            $saveLine = true;
        }

        if (Tools::settings('servicios', 'document_description') && $service->descripcion) {
            $newLine->descripcion .= "\n\n"
                . Tools::trans('description') . "\n" . $service->descripcion;

            $saveLine = true;
        }

        if (Tools::settings('servicios', 'document_material') && $service->material) {
            $newLine->descripcion .= "\n\n"
                . Tools::trans('material')
                . "\n" . $service->material;

            $saveLine = true;
        }

        if (Tools::settings('servicios', 'document_solution') && $service->solucion) {
            $newLine->descripcion .= "\n\n"
                . Tools::trans('solution')
                . "\n" . $service->solucion;

            $saveLine = true;
        }

        if (Tools::settings('servicios', 'document_observations') && $service->observaciones) {
            $newLine->descripcion .= "\n\n"
                . Tools::trans('observations')
                . "\n" . $service->observaciones;

            $saveLine = true;
        }

        $pipe = new self();
        $pipeLine = $pipe->pipe('lineService', $service, $newLine);
        if ($pipeLine) {
            $newLine = $pipeLine;
            $saveLine = isset($newLine->descripcion);
        }

        if ($saveLine && false === $newLine->save()) {
            return false;
        }

        return true;
    }
}
