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

use Closure;
use FacturaScripts\Core\Lib\ExtendedController\EditController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class ViewHelper
{
    /**
     * Personaliza lineas de presupuestos, pedidos, albaranes y facturas con el objetivo
     * de incluir datos de vehículos relaccionados en cada linea, en los filtros y en las
     * opciones de ordenación disponibles
     */
    public static function setupLineaVehiculoView(
        object $controller,
        string $oldViewName,
        string $newViewName,
        string $modelName,
        string $docTable,
        string $lineTable,
        string $docLabel = 'code',
        string $tabTitle = 'lines',
        string $tabGroup = ''
    ): void {
        $setup = function () use ($oldViewName, $newViewName, $modelName, $docTable, $lineTable, $docLabel, $tabTitle, $tabGroup) {
            /** @var \FacturaScripts\Core\Lib\ExtendedController\ListController $this */

            // usamos siempre el nombre del XML único para cargar la vista
            $xmlViewName = 'ListLineaDocumentoClienteVehiculo';

            if ($this instanceof EditController) {
                $this->addListView($xmlViewName, $modelName, $tabTitle, 'fa-solid fa-cubes');
            } else {
                $this->addView($xmlViewName, $modelName, $tabTitle, 'fa-solid fa-list');
            }

            // renombramos la clave de la vista a $newViewName para evitar colisiones
            if ($xmlViewName !== $newViewName && isset($this->views[$xmlViewName])) {
                $view = $this->views[$xmlViewName];
                $view->name = $newViewName;
                unset($this->views[$xmlViewName]);
                $this->views[$newViewName] = $view;
            }

            // Obtenemos la instancia de ListView directamente
            $listView = $this->listView($newViewName);

            // cambia el título de la columna 'code' por $docLabel
            $column = $listView->columnForName('code');
            if ($column) {
                $column->title = $docLabel;
            }
            
            // campos incluidos en la barra de búsqueda
            $listView->addSearchFields([
                'serviciosat_maquinas.referencia',
                'serviciosat_maquinas.nombre',
                'serviciosat_maquinas.numserie',
                "$lineTable.referencia",
                "$lineTable.descripcion",
                "$docTable.codigo",
                "$docTable.nombrecliente",
            ]);

            // opciones de ordenación
            $listView->addOrderBy(['codigo'], $docLabel)
                ->addOrderBy(['fecha'], 'date', 2)
                ->addOrderBy(['vin'], 'vehicle-identication-number')
                ->addOrderBy(['matricula'], 'tuition')
                ->addOrderBy(['referencia'], 'reference')
                ->addOrderBy(['descripcion'], 'description')
                ->addOrderBy(['cantidad'], 'quantity')
                ->addOrderBy(['servido'], 'quantity-served')
                ->addOrderBy(['neto'], 'net');

            // filtros superiores
            $listView->addFilterPeriod('fecha', 'period', "$docTable.fecha");

            $vehicles = $this->codeModel->all('serviciosat_maquinas', 'idmaquina', 'referencia');
            $listView->addFilterSelect('idmaquina', 'vehicle', 'serviciosat_maquinas.idmaquina', $vehicles);

            $where = [Where::eq('activo', true)];
            $impuestos = $this->codeModel->all('impuestos', 'codimpuesto', 'descripcion', true, $where);
            $listView->addFilterSelect('impuesto', 'tax', "$lineTable.codimpuesto", $impuestos);

            $stockModes = [
                ['code' => '-2', 'description' => Tools::trans('book')],
                ['code' => '-1', 'description' => Tools::trans('subtract')],
                ['code' => '0', 'description' => Tools::trans('do-nothing')],
                ['code' => '1', 'description' => Tools::trans('add')],
                ['code' => '2', 'description' => Tools::trans('foresee')],
            ];
            $listView->addFilterSelect('actualizastock', 'stock', "$lineTable.actualizastock", $stockModes);

            $listView->addFilterNumber('cantidad-gt', 'quantity', 'cantidad', '>=')
                ->addFilterNumber('cantidad-lt', 'quantity', 'cantidad', '<=')
                ->addFilterNumber('servido-gt', 'quantity-served', 'servido', '>=')
                ->addFilterNumber('servido-lt', 'quantity-served', 'servido', '<=')
                ->addFilterNumber('dtopor-gt', 'discount', 'dtopor', '>=')
                ->addFilterNumber('dtopor-lt', 'discount', 'dtopor', '<=')
                ->addFilterNumber('neto-gt', 'net', 'pvptotal', '>=')
                ->addFilterNumber('neto-lt', 'net', 'pvptotal', '<=');

            $listView->addFilterCheckbox('sinreferencia', 'no-reference', "$lineTable.referencia", 'IS', null)
                ->addFilterCheckbox('recargo', 'surcharge', "$lineTable.recargo", '<>', 0)
                ->addFilterCheckbox('retencion', 'retention', "$lineTable.codretencion", 'IS NOT', null)
                ->addFilterCheckbox('suplido', 'supplied', "$lineTable.suplido", '<>', 0);

            // reemplaza la vista original en su misma posición
            if (!empty($oldViewName)) {
                ViewHelper::replaceView($this, $oldViewName, $newViewName, $tabGroup);
            }
        };

        // ejecuta el closure dentro del ámbito protegido de $controller
//        $setup->call($controller);

        // vincula tanto $this como el ámbito protegido de la clase del controlador
        $boundSetup = Closure::bind($setup, $controller, get_class($controller));
        $boundSetup();
    }

    /**
     * Sustituye una vista por otra. Preparado para EditView y ListView
     * Si la vista antigüa pertenece a un grupo o se incluye como parámetro $tabGroup,
     * la nueva vista será asignada a dicho grupo
     */
    public static function replaceView(
        object $controller,
        string $oldViewName,
        string $newViewName,
        string $tabGroup = ''
    ): void {
        $replace = function () use ($oldViewName, $newViewName, $tabGroup) {
            if (!isset($this->views[$newViewName])) {
                return;
            }
            $pos = array_search($oldViewName, array_keys($this->views), true);
            if ($pos === false) {
                return;
            }

            // Si se pasa $tabGroup o la vista original tenía grupo, se asigna a la nueva vista
            if (method_exists($this, 'setTabGroup')) {
                $group = $tabGroup ?: (method_exists($this, 'getTabGroup') ? $this->getTabGroup($oldViewName) : '');
                if (!empty($group)) {
                    $this->setTabGroup($newViewName, $group);
                }
            }

            $nuevaVista = [$newViewName => $this->views[$newViewName]];
            unset($this->views[$newViewName]);
            $this->views = array_slice($this->views, 0, $pos, true)
                + $nuevaVista
                + array_slice($this->views, $pos + 1, null, true);
        };

        $boundReplace = Closure::bind($replace, $controller, get_class($controller));
        $boundReplace();
    }
}