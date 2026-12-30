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

namespace FacturaScripts\Plugins\TallerVehiculos\Helper;


use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;


/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class ViewHelper
{
    public static function setupLineaVehiculoView(
        object $controller,
        string $oldViewName,
        string $newViewName,
        string $modelName,
        string $docTable,
        string $lineTable,
        string $docLabel = 'code'
    ): void {
        $setup = function () use ($oldViewName, $newViewName, $modelName, $docTable, $lineTable, $docLabel) {
            /** @var \FacturaScripts\Core\Lib\ExtendedController\ListController $this */
            $this->addView($newViewName, $modelName, 'lines', 'fa-solid fa-list');

            // cambia el título de la columna 'code' por $docLabel
            $column = $this->views[$newViewName]->columnForName('code');
            if ($column) {
                $column->title = $docLabel;
            }
            
            // campos incluidos en la barra de búsqueda
            $this->addSearchFields($newViewName, [
                'serviciosat_maquinas.referencia',
                'serviciosat_maquinas.nombre',
                'serviciosat_maquinas.numserie',
                "$lineTable.referencia",
                "$lineTable.descripcion",
                "$docTable.codigo",
                "$docTable.nombrecliente",
            ]);

            // opciones de ordenación
            $this->addOrderBy($newViewName, ['codigo'], $docLabel);
            $this->addOrderBy($newViewName, ['fecha'], 'date', 2);
            $this->addOrderBy($newViewName, ['vin'], 'vehicle-identication-number');
            $this->addOrderBy($newViewName, ['matricula'], 'tuition');
            $this->addOrderBy($newViewName, ['referencia'], 'reference');
            $this->addOrderBy($newViewName, ['descripcion'], 'description');
            $this->addOrderBy($newViewName, ['cantidad'], 'quantity');
            $this->addOrderBy($newViewName, ['servido'], 'quantity-served');
            $this->addOrderBy($newViewName, ['neto'], 'net');

            // filtros superiores
            $this->addFilterPeriod($newViewName, 'fecha', 'period', "$docTable.fecha");

            $vehicles = $this->codeModel->all('serviciosat_maquinas', 'idmaquina', 'referencia');
            $this->addFilterSelect($newViewName, 'idmaquina', 'vehicle', 'serviciosat_maquinas.idmaquina', $vehicles);

            $where = [Where::eq('activo', true)];
            $impuestos = $this->codeModel->all('impuestos', 'codimpuesto', 'descripcion', true, $where);
            $this->addFilterSelect($newViewName, 'impuesto', 'tax', "$lineTable.codimpuesto", $impuestos);

            $stockModes = [
                ['code' => '-2', 'description' => Tools::trans('book')],
                ['code' => '-1', 'description' => Tools::trans('subtract')],
                ['code' => '0', 'description' => Tools::trans('do-nothing')],
                ['code' => '1', 'description' => Tools::trans('add')],
                ['code' => '2', 'description' => Tools::trans('foresee')],
            ];
            $this->addFilterSelect($newViewName, 'actualizastock', 'stock', "$lineTable.actualizastock", $stockModes);

            $this->addFilterNumber($newViewName, 'cantidad-gt', 'quantity', 'cantidad', '>=');
            $this->addFilterNumber($newViewName, 'cantidad-lt', 'quantity', 'cantidad', '<=');
            $this->addFilterNumber($newViewName, 'servido-gt', 'quantity-served', 'servido', '>=');
            $this->addFilterNumber($newViewName, 'servido-lt', 'quantity-served', 'servido', '<=');
            $this->addFilterNumber($newViewName, 'dtopor-gt', 'discount', 'dtopor', '>=');
            $this->addFilterNumber($newViewName, 'dtopor-lt', 'discount', 'dtopor', '<=');
            $this->addFilterNumber($newViewName, 'neto-gt', 'net', 'pvptotal', '>=');
            $this->addFilterNumber($newViewName, 'neto-lt', 'net', 'pvptotal', '<=');

            $this->addFilterCheckbox($newViewName, 'sinreferencia', 'no-reference', "$lineTable.referencia", 'IS', null);
            $this->addFilterCheckbox($newViewName, 'recargo', 'surcharge', "$lineTable.recargo", '<>', 0);
            $this->addFilterCheckbox($newViewName, 'retencion', 'retention', "$lineTable.codretencion", 'IS NOT', null);
            $this->addFilterCheckbox($newViewName, 'suplido', 'supplied', "$lineTable.suplido", '<>', 0);

            // reemplaza la vista original en su misma posición
            ViewHelper::replaceView($this, $oldViewName, $newViewName);
        };

        // Ejecuta el closure dentro del ámbito protegido de $controller
        $setup->call($controller);
    }

    public static function replaceView(object $controller, string $oldViewName, string $newViewName): void
    {
        if (!isset($controller->views[$newViewName])) {
            return;
        }

        $pos = array_search($oldViewName, array_keys($controller->views), true);
        if ($pos === false) {
            return;
        }

        $nuevaVista = [$newViewName => $controller->views[$newViewName]];
        unset($controller->views[$newViewName]);

        $controller->views = array_slice($controller->views, 0, $pos, true)
            + $nuevaVista
            + array_slice($controller->views, $pos + 1, null, true);
    }
}