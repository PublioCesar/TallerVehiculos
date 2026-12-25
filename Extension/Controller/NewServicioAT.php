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
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\Fabricante;
use FacturaScripts\Dinamic\Model\MaquinaAT;

/**
 * Para modificar el comportamiento o añadir pestañas o secciones a controladores de otros plugins (o del core)
 * podemos crear una extensión de ese controlador.
 *
 * https://facturascripts.com/publicaciones/extensiones-de-modelos
 */

/**
 * Description of NewServicioAT
 * @author Carlos Garcia Gomez      <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez     <publio@aumeq.es>
 */

class NewServicioAT
{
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

    /**
     * Filas de la tabla de fabricantes que sean fabricantes de vehículos.
     *
     * @return array datos para la respuesta JSON.
     */
    public function getFabricantesVehiculos(): Closure
    {
        return function() {
            $orderBy = ['nombre' => 'ASC'];
            $whereCustomer = [Where::column('fabricavehiculos', 1)];
            $fabricantes = Fabricante::all($whereCustomer, $orderBy);
            return $fabricantes;
        };
    }

        /**
     * complementa saveNewCustomerAction con nuevos campos.
     *
     * @return Cliente con nuevos campos rellenos desde post.
     */
    public function saveNewCustomer(): Closure
    {
        return function(Cliente $cliente) {
            // Obtenemos campos enviados por POST en el formulario
            $cliente->personafisica = $this->request->input('fiscal-mode');
            return $cliente;
        };
    }

    /**
     * complementa saveNewMachineAction con nuevos campos.
     *
     * @return MaquinaAT con nuevos campos rellenos desde post.
     */
    public function saveNewMachine(): Closure
    {
        return function(MaquinaAT $machine) {
            // Obtenemos campos enviados por POST en el formulario
            $machine->referencia = $this->request->input('reference');
            $machine->fechafabricacion = $this->request->input('fabrication-date');
            $machine->unidadodometro = $this->request->input('odometer-unit');
            return $machine;
        };
    }
}
