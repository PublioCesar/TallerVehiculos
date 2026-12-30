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

namespace FacturaScripts\Plugins\TallerVehiculos\Model\Join;

use FacturaScripts\Dinamic\Model\PresupuestoCliente;

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class LineaPresupuestoClienteVehiculo extends AbstractLineaDocumentoVehiculo
{
    public function __construct(array $data = [])
    {
        parent::__construct($data);
        $this->setMasterModel(new PresupuestoCliente());
    }

    protected function getLineTable(): string { return 'lineaspresupuestoscli'; }
    protected function getDocTable(): string { return 'presupuestoscli'; }
    protected function getDocPrimaryKey(): string { return 'idpresupuesto'; }
}
