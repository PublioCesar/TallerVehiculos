<?php

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Controller;

use Closure;
use FacturaScripts\Core\Tools;

/**
 * Para modificar el comportamiento o añadir pestañas o secciones a controladores de otros plugins (o del core)
 * podemos crear una extensión de ese controlador.
 *
 * https://facturascripts.com/publicaciones/extensiones-de-modelos
 */
class EditServicioAT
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
            $column = $this->tab('EditServicioAT')->columnForField('descripcion');
            if($column && $column->order) {
                $column->title = (Tools::settings('servicios', 'document_description', false)?'description_pdf':'description');
            }

            $column = $this->tab('EditServicioAT')->columnForField('material');
            if($column && $column->order) {
                $column->title = (Tools::settings('servicios', 'document_material', false)?'material_pdf':'material');
            }

            $column = $this->tab('EditServicioAT')->columnForField('solucion');
            if($column && $column->order) {
                $column->title = (Tools::settings('servicios', 'document_solution', false)?'solution_pdf':'solution');
            }

            $column = $this->tab('EditServicioAT')->columnForField('observaciones');
            if($column && $column->order) {
                $column->title = (Tools::settings('servicios', 'document_observations', false)?'observations_pdf':'observations');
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
