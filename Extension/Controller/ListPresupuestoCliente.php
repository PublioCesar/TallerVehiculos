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

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Controller;

use Closure;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Plugins\TallerVehiculos\Helper\ViewHelper;

/**
 * Description of ListPresupuestoCliente
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * @author Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * @author Cristo M. Estévez Hernández   <cristom.estevez@gmail.com>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class ListPresupuestoCliente
{
    public function createViews(): Closure
    {
        return function () {
            // añadimos la nueva vista con los datos del vehículo
            $viewName = 'ListLineaPresupuestoClienteVehiculo';
            $this->addView($viewName, 
                'Join\LineaPresupuestoClienteVehiculo', 
                'lines', 
                'fa-solid fa-list'
            );

            // campos incluidos en la barra de búsqueda
            $this->addSearchFields($viewName, [
                'serviciosat_maquinas.referencia',
                'serviciosat_maquinas.nombre',
                'serviciosat_maquinas.numserie',
                'lineaspresupuestoscli.referencia',
                'lineaspresupuestoscli.descripcion',
                'presupuestoscli.codigo',
                'presupuestoscli.nombrecliente',
            ]);

            // opciones de ordenación
            $this->addOrderBy($viewName, ['presupuesto'], 'estimation');
            $this->addOrderBy($viewName, ['fecha'], 'date', 2);
            $this->addOrderBy($viewName, ['vin'], 'vehicle-identication-number');
            $this->addOrderBy($viewName, ['matricula'], 'tuition');
            $this->addOrderBy($viewName, ['referencia'], 'reference');
            $this->addOrderBy($viewName, ['descripcion'], 'description');
            $this->addOrderBy($viewName, ['cantidad'], 'quantity');
            $this->addOrderBy($viewName, ['servido'], 'quantity-served');
            $this->addOrderBy($viewName, ['neto'], 'net');

            // filtros superiores
            $this->addFilterPeriod($viewName, 'fecha', 'period', 'presupuestoscli.fecha');

            $vehicles = $this->codeModel->all('serviciosat_maquinas', 'idmaquina', 'referencia');
            $this->addFilterSelect($viewName, 'idmaquina', 'vehicle', 'serviciosat_maquinas.idmaquina', $vehicles);

            $where = [Where::eq('activo', true)];
            $impuestos = $this->codeModel->all('impuestos', 'codimpuesto', 'descripcion', true, $where);
            $this->addFilterSelect($viewName, 'impuesto', 'tax', 'lineaspresupuestoscli.codimpuesto', $impuestos);

            $stockModes = [
                ['code' => '-2', 'description' => Tools::trans('book')],
                ['code' => '-1', 'description' => Tools::trans('subtract')],
                ['code' => '0',  'description' => Tools::trans('do-nothing')],
                ['code' => '1',  'description' => Tools::trans('add')],
                ['code' => '2',  'description' => Tools::trans('foresee')],
            ];
            $this->addFilterSelect($viewName, 'actualizastock', 'stock', 'lineaspresupuestoscli.actualizastock', $stockModes);

            $this->addFilterNumber($viewName, 'cantidad-gt', 'quantity', 'cantidad', '>=');
            $this->addFilterNumber($viewName, 'cantidad-lt', 'quantity', 'cantidad', '<=');
            $this->addFilterNumber($viewName, 'servido-gt', 'quantity-served', 'servido', '>=');
            $this->addFilterNumber($viewName, 'servido-lt', 'quantity-served', 'servido', '<=');
            $this->addFilterNumber($viewName, 'dtopor-gt', 'discount', 'dtopor', '>=');
            $this->addFilterNumber($viewName, 'dtopor-lt', 'discount', 'dtopor', '<=');
            $this->addFilterNumber($viewName, 'neto-gt', 'net', 'pvptotal', '>=');
            $this->addFilterNumber($viewName, 'neto-lt', 'net', 'pvptotal', '<=');

            $this->addFilterCheckbox($viewName, 'sinreferencia', 'no-reference', 'lineaspresupuestoscli.referencia', 'IS', null);
            $this->addFilterCheckbox($viewName, 'recargo', 'surcharge', 'lineaspresupuestoscli.recargo', '<>', 0);
            $this->addFilterCheckbox($viewName, 'retencion', 'retention', 'lineaspresupuestoscli.codretencion', 'IS NOT', null);
            $this->addFilterCheckbox($viewName, 'suplido', 'supplied', 'lineaspresupuestoscli.suplido', '<>', 0);

            // reemplaza la vista original en su misma posición
            ViewHelper::replaceView($this, 'ListLineaPresupuestoCliente', $viewName);
        };
    }
}
