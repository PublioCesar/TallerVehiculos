<?php

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Controller;

use Closure;
use FacturaScripts\Core\DbQuery;
use FacturaScripts\Core\Base\DataBase\DataBaseWhere;
use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Core\Tools;

/**
 * Para modificar el comportamiento o añadir pestañas o secciones a controladores de otros plugins (o del core)
 * podemos crear una extensión de ese controlador.
 *
 * https://facturascripts.com/publicaciones/extensiones-de-modelos
 */
class ListServicioAT
{
    public function createViews(): Closure
    {
        return function() {
            // tu código aquí
            // createViews() se ejecuta una vez realizado el createViews() del controlador.
            // obtenemos almacenes, agentes, usuarios, prioridades, tipos
            $warehouses = $this->codeModel->all('almacenes', 'codalmacen', 'nombre');
            $agents = $this->codeModel->all('agentes', 'codagente', 'nombre');
            $users = $this->codeModel->all('users', 'nick', 'nick');
            $priority = $this->codeModel->all('serviciosat_prioridades', 'id', 'nombre');
            $types = $this->codeModel->all('serviciosat_tipos', 'id', 'name');
            // obtenemos fabricantes de vehículos
            $fabricantesTrv = DbQuery::table('fabricantes')->whereTrv_fabricavehiculos('1')->orderBy('nombre', 'ASC')->get();
            $manufacturers = [];
            foreach ($fabricantesTrv as $valor) {
                $manufacturers[] = ['code' => $valor['codfabricante'], 'description' => $valor['nombre']];
            }
            // obtenemos los estados editables
            $valuesWhereEdit = [
                ['label' => Tools::lang()->trans('only-active'), 'where' => [new DataBaseWhere('editable', true)]],
                ['label' => '------', 'where' => [new DataBaseWhere('editable', true)]],
            ];
            foreach ($this->getServiceStatus() as $estado) {
                if ($estado->editable) {
                    $valuesWhereEdit[] = [
                        'label' => $estado->nombre,
                        'where' => [new DataBaseWhere('idestado', $estado->id)]
                    ];
                }
            }
            // obtenemos los estados no editables
            $valuesWhereNoEdit = [
                ['label' => Tools::lang()->trans('only-closed'), 'where' => [new DataBaseWhere('editable', false)]],
                ['label' => '------', 'where' => [new DataBaseWhere('editable', false)]],
            ];
            foreach ($this->getServiceStatus() as $estado) {
                if (false === $estado->editable) {
                    $valuesWhereNoEdit[] = [
                        'label' => $estado->nombre,
                        'where' => [new DataBaseWhere('idestado', $estado->id)]
                    ];
                }
            }

            // pestaña ListServicioAT, personalizamos filtros y rotulos del desplegable de ordenación
            $viewName = 'ListServicioAT';
            $this->addView($viewName, 'ServicioAT', 'services', 'fa-solid fa-headset')
                ->addOrderBy(['idservicio'], 'code')
                ->addOrderBy(['fecha', 'hora'], 'date', 2)
                ->addOrderBy(['trv_fechasalida'], 'expected_departure_date')
                ->addOrderBy(['neto'], 'net')
                ->addOrderBy(['trv_odometro'], 'odometer')
                ->addOrderBy(['idprioridad'], 'priority')
                ->addSearchFields(['codigo', 'descripcion', 'idservicio', 'material', 'observaciones', 'solucion', 'telefono1', 'telefono2'])
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', $warehouses)
                ->addFilterSelect('idtipo', 'type', 'idtipo', $types)
                ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
                ->addFilterAutocomplete('idmaquina', 'tuition', 'idmaquina', 'serviciosat_maquinas', 'idmaquina', 'referencia')
                ->addFilterSelectWhere('status', $valuesWhereEdit)
                ->addFilterSelect('nick', 'user', 'nick', $users)
                ->addFilterSelect('asignado', 'assigned', 'asignado', $users)
                ->addFilterSelect('codagente', 'agent', 'codagente', $agents)
                ->addFilterSelect('idprioridad', 'priority', 'idprioridad', $priority)
                ->addFilterNumber('netogt', 'net', 'neto', '>=')
                ->addFilterNumber('netolt', 'net', 'neto', '<=');
            $this->setServicesColors($viewName);

            // pestaña ListServicioAT-closed, personalizamos filtros y rotulos del desplegable de ordenación
            $viewName = 'ListServicioAT-closed';
            $this->addView($viewName, 'ServicioAT', 'closed', 'fa-solid fa-lock')
                ->addOrderBy(['idservicio'], 'code')
                ->addOrderBy(['fecha', 'hora'], 'date', 2)
                ->addOrderBy(['trv_fechasalida'], 'expected_departure_date')
                ->addOrderBy(['neto'], 'net')
                ->addOrderBy(['trv_odometro'], 'odometer')
                ->addOrderBy(['idprioridad'], 'priority')
                ->addSearchFields(['codigo', 'descripcion', 'idservicio', 'material', 'observaciones', 'solucion', 'telefono1', 'telefono2'])
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', $warehouses)
                ->addFilterSelect('idtipo', 'type', 'idtipo', $types)
                ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
                ->addFilterAutocomplete('idmaquina', 'tuition', 'idmaquina', 'serviciosat_maquinas', 'idmaquina', 'referencia')
                ->addFilterSelectWhere('status', $valuesWhereNoEdit)
                ->addFilterSelect('nick', 'user', 'nick', $users)
                ->addFilterSelect('asignado', 'assigned', 'asignado', $users)
                ->addFilterSelect('codagente', 'agent', 'codagente', $agents)
                ->addFilterSelect('idprioridad', 'priority', 'idprioridad', $priority)
                ->addFilterNumber('netogt', 'net', 'neto', '>=')
                ->addFilterNumber('netolt', 'net', 'neto', '<=');
            $this->setServicesColors($viewName);

            // pestaña ListMaquinaAT, personalizamos filtros y rotulos del desplegable de ordenación
            $viewName = 'ListMaquinaAT';
            $this->addView($viewName, 'MaquinaAT', 'machines', 'fa-solid fa-laptop-medical')
                ->addOrderBy(['idmaquina'], 'code', 2)
                ->addOrderBy(['fecha'], 'date')
                ->addOrderBy(['referencia'], 'tuition')
                ->addOrderBy(['nombre'], 'vehicle')
                ->addSearchFields(['descripcion', 'idmaquina', 'nombre', 'numserie', 'referencia'])
                ->addFilterPeriod('fecha', 'date', 'fecha')
                ->addFilterSelect('codfabricante', 'manufacturer', 'codfabricante', $manufacturers)
                ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre')
                ->addFilterSelect('codagente', 'agent', 'codagente', $agents);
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
