<?php

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Controller;

use Closure;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\CodeModel;

/**
 * Para modificar el comportamiento o añadir pestañas o secciones a controladores de otros plugins (o del core)
 * podemos crear una extensión de ese controlador.
 *
 * https://facturascripts.com/publicaciones/extensiones-de-modelos
 */
class EditCliente
{
    public function createViews(): Closure
    {
        return function() {
            // tu código aquí
            // createViews() se ejecuta una vez realizado el createViews() del controlador.
/*
            $where = [Where::eq('fabricavehiculos', true)];
            $manufacturers = CodeModel::all('fabricantes', 'codfabricante', 'nombre', true, $where);
            $this->listView('ListMaquinaAT')
                ->addFilterSelect('codfabricante', 'manufacturer', 'codfabricante', $manufacturers);
*/                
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
