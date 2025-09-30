<?php
/**
 * This file is part of Servicios plugin for FacturaScripts
 * Copyright (C) 2020-2025 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\TallerVehiculos\Controller;

//use FacturaScripts\Core\Base\Controller;
//use FacturaScripts\Core\Cache;
//use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\CodeModel;
use FacturaScripts\Dinamic\Model\Fabricante;
use FacturaScripts\Dinamic\Model\MaquinaAT;
//use FacturaScripts\Dinamic\Model\RoleAccess;
//use FacturaScripts\Dinamic\Model\ServicioAT;
use FacturaScripts\Plugins\Servicios\Controller\NewServicioAT as parentClass;

/**
 * Description of NewServicioAT
 *
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez      <hola@danielfg.es>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <cdad@multired.es>
 */
//class NewServicioAT extends Controller
class NewServicioAT extends parentClass
{
    public function getFabricantesVehiculos(): array
    {
        $orderBy = ['nombre' => 'ASC'];
        $whereCustomer = [Where::column('trv_fabricavehiculos', 1)];
        $fabricantes = Fabricante::all($whereCustomer, $orderBy);
        return $fabricantes;
    }

    protected function renderCustomerMachinesAction(): array
    {
        $html = '';
        $orderBy = ['nombre' => 'ASC'];

        $customer = new Cliente();
        if (false === $customer->load($this->request->get('codcliente'))) {
            Tools::log()->error('customer-not-found');
            return [
                'renderCustomerMachines' => false,
                'html' => ''
            ];
        }

        $whereCustomer = [Where::column('codcliente', $customer->codcliente)];
        $customerMachines = MaquinaAT::all($whereCustomer, $orderBy);
        foreach ($customerMachines as $machine) {
            $html .= '<tr class="clickableRow" data-idmaquina="' . $machine->idmaquina . '">'
                . '<td>' . $machine->referencia . '</td>'
                . '<td>' . $machine->nombre . '</td>'
                . '<td>' . $machine->numserie . '</td>'
                . '</tr>';
        }

        $whereAnonymous = [Where::column('codcliente', null)];
        $anonymousMachines = MaquinaAT::all($whereAnonymous, $orderBy);
        if (false === empty($anonymousMachines)) {
            $html .= '<tr class="table-info"><td class="text-center" colspan="3">'
                . Tools::lang()->trans('anonymous-machines')
                . '</td></tr>';
        }

        $whereAnonymous = [Where::column('codcliente', null)];
        foreach (MaquinaAT::all($whereAnonymous, $orderBy) as $machine) {
            $html .= '<tr class="clickableRow" data-idmaquina="' . $machine->idmaquina . '">'
                . '<td>' . $machine->referencia . '</td>'
                . '<td>' . $machine->nombre . '</td>'
                . '<td>' . $machine->numserie . '</td>'
                . '</tr>';
        }

        if (empty($html)) {
            $html = '<tr class="table-warning"><td colspan="3">'
                . Tools::lang()->trans('no-data')
                . '</td></tr>';
        }

        return [
            'renderCustomerMachines' => true,
            'html' => $html
        ];
    }

    protected function saveNewCustomerAction(): array
    {
        if (false === $this->user->can('EditCliente', 'update')) {
            Tools::log()->warning('no-update-permission');
            return ['saveNewCustomer' => false];
        }

        // creamos el cliente
        $customer = new Cliente();
        $customer->nombre = $this->request->get('name');
        $customer->personafisica = $this->request->get('fiscal_mode');
        $customer->cifnif = $this->request->get('cifnif', '');
        $customer->email = $this->request->get('email');
        $customer->telefono1 = $this->request->get('phone1');
        $customer->telefono2 = $this->request->get('phone2');
        $customer->codserie = $this->request->get('invoice-serie');
        $customer->codpago = $this->request->get('payment-method');

        $resultExtension = $this->pipe('saveNewCustomer', $customer);
        if ($resultExtension instanceof Cliente) {
            $customer = $resultExtension;
        }

        if (false === $customer->save()) {
            Tools::log()->error('save-error');
            return ['saveNewCustomer' => false];
        }

        // modificamos la dirección
        foreach ($customer->getAddresses() as $address) {
            $address->direccion = $this->request->get('address');
            $address->codpostal = $this->request->get('zip');
            $address->ciudad = $this->request->get('city');
            $address->provincia = $this->request->get('province');
            $address->codpais = $this->request->get('country');
            $address->save();
            break;
        }

        return [
            'saveNewCustomer' => true,
            'codcliente' => $customer->codcliente,
        ];
    }

    protected function saveNewMachineAction(): array
    {
        if (false === $this->user->can('EditMaquinaAT', 'update')) {
            Tools::log()->warning('no-update-permission');
            return ['saveNewMachine' => false];
        }

        $machine = new MaquinaAT();
        $machine->codcliente = $this->request->get('codcliente');
        $machine->nombre = $this->request->get('name');
        $machine->numserie = $this->request->get('serial_number');
        $machine->referencia = $this->request->get('reference');
        $machine->codfabricante = $this->request->get('manufacturer');
        if (empty($machine->codfabricante)) {
            $machine->codfabricante = null;
        }
        $machine->trv_fechafabricacion = $this->request->get('fabrication_date');
        $machine->trv_unidadodometro = $this->request->get('odometer_unit');
        $machine->descripcion = $this->request->get('description');


        $resultExtension = $this->pipe('saveNewMachine', $machine);
        if ($resultExtension instanceof MaquinaAT) {
            $machine = $resultExtension;
        }

        if (false === $machine->save()) {
            Tools::log()->error('save-error');
            return ['saveNewMachine' => false];
        }

        return [
            'saveNewMachine' => true,
            'idmaquina' => $machine->idmaquina,
        ];
    }        
}
