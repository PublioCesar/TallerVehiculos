<?php
/**
 * Esta es una modificación de Facturascripts\Plugins\Servicios\Controller\EditServicioAT.php,
 * para adaptarlo a las necesidades del plugin TallerVehiculos.
 * 
 * This file is part of TallerVehiculos plugin for FacturaScripts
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

namespace FacturaScripts\Plugins\TallerVehiculos\Extension\Controller;

use Closure;
use FacturaScripts\Core\Tools;

/**
 * Description of EditServicioAT
 * 
 * @author Carlos García Gómez           <carlos@facturascripts.com>
 * 
 * Plugin TallerVehiculos
 * 
 * @author Publio César Vázquez          <publio@aumeq.es>
 */

class EditServicioAT
{
    public function loadData(): Closure
    {
        return function($viewName, $view) {
            //añade iconos de advertencia en los campos textarea que serán visibles en los documentos y/o pdf
            $column = $this->tab('EditServicioAT')->columnForField('descripcion');
            if($column && $column->order) {
                $column->title = 'description';
                $column->title .= ((bool)Tools::settings('servicios', 'document_description', false)?'-doc':'');
                $column->title .= '-pdf';
            }
            
            $column = $this->tab('EditServicioAT')->columnForField('material');
            if($column && $column->order) {
                $column->title = 'material';
                $column->title .= ((bool)Tools::settings('servicios', 'document_material', false)?'-doc':'');
                $column->title .= ((bool)Tools::settings('servicios', 'print_pdf_material', false)?'-pdf':'');
            }

            $column = $this->tab('EditServicioAT')->columnForField('solucion');
            if($column && $column->order) {
                $column->title = 'solution';
                $column->title .= ((bool)Tools::settings('servicios', 'document_solution', false)?'-doc':'');
                $column->title .= ((bool)Tools::settings('servicios', 'print_pdf_solution', false)?'-pdf':'');
            }

            $column = $this->tab('EditServicioAT')->columnForField('observaciones');
            if($column && $column->order) {
                $column->title = 'observations';
                $column->title .= ((bool)Tools::settings('servicios', 'document_observations', false)?'-doc':'');
                $column->title .= ((bool)Tools::settings('servicios', 'print_pdf_observations', false)?'-pdf':'');
            }
        };
    }
}
