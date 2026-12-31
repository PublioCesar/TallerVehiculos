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
use FacturaScripts\Dinamic\Model\CodeModel;
use FacturaScripts\Plugins\TallerVehiculos\Helper\ViewHelper;

/**
 * Para modificar el comportamiento o añadir pestañas o secciones a controladores de otros plugins (o del core)
 * podemos crear una extensión de ese controlador.
 *
 * https://facturascripts.com/publicaciones/extensiones-de-modelos
 */

/**
 * Description of EditCliente
 * @author       Carlos García Gómez           <carlos@facturascripts.com>
 * @author       Jose Antonio Cuello Principal <yopli2000@gmail.com>
 * @author       Fco. Antonio Moreno Pérez     <famphuelva@gmail.com>
 * @collaborator Daniel Fernández Giménez      <contacto@danielfg.es>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class EditCliente
{
    public function createViews(): Closure
    {
        return function() {
            // tu código aquí
            // createViews() se ejecuta una vez realizado el createViews() del controlador.
            ViewHelper::setupLineaVehiculoView(
                $this,                                  //controlador
                'ListLineaFacturaCliente',              //nombre de la vista actual (XMLview)
                'ListLineaDocumentoClienteVehiculo',    //nombre de la nueva vista (XMLview)
                'Join\LineaFacturaClienteVehiculo',     //nombre del modelo
                'facturascli',                          //tabla del documento
                'lineasfacturascli',                    //tabla de las lines
                'invoice',                              //etiqueta del documento
                'products',                             //título de la pestaña
                'sales'                                 //nombre del grupo
            );

            $this->tab('ListLineaDocumentoClienteVehiculo')->disableColumn('customer');               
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
            switch ($viewName) {
                case 'ListLineaDocumentoClienteVehiculo':
                    // pestaña Productos, al sustituir ListLineaFacturaCliente por ListLineaDocumentoClienteVehiculo
                    // tenemos que cargar los datos en la nueva pestaña
                    $codcliente = $this->getViewModelValue($this->getMainViewName(), 'codcliente');
                    $where = [Where::eq('facturascli.codcliente', $codcliente)];
                    $view->loadData('', $where);                  
                    break;
                case 'ListMaquinaAT':   
                    // pestaña ListMaquinaAT, personalizamos filtros y rotulos del desplegable de ordenación
                    foreach ($this->views[$viewName]->orderOptions as &$option) {
                        // cambiar el título de 'referencia' (que actualmente dice "Referencia") por tuition
                        if ($option['fields'] === ['referencia']) {
                            $option['label'] = Tools::lang()->trans('tuition'); //matricula
                        }
                    }
                    unset($option);

                    // si existe el filtro fabricantes, lo modificamos (suele llamarse
                    // 'codfabricante' en ListMaquinaAT o 'manufacturer' en EditMaquinaAT)
                   if (isset($this->tab($viewName)->filters['codfabricante'])) {
                        $where = [Where::eq('fabricavehiculos', true)];
                        $this->tab($viewName)->filters['codfabricante']->values = 
                            CodeModel::all('fabricantes', 'codfabricante', 'nombre', true, $where);
                    }    
                    break;
            }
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
