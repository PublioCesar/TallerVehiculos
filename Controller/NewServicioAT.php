<?php

namespace FacturaScripts\Plugins\TallerVehiculos\Controller;

use FacturaScripts\Plugins\Servicios\Controller\NewServicioAT as parentClass;

/**
 * Un controlador es básicamente una página o una opción del menú de FacturaScripts.
 *
 * https://facturascripts.com/publicaciones/los-controladores-410
 */

/**
 * Description of NewServicioAT
 * @author Carlos Garcia Gomez           <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez      <hola@danielfg.es>
 * 
 * Plugin TallerVehiculos
 * @author Publio César Vázquez          <publio@aumeq.es>
 * 
 * SÓLO incluiremos aquí los métodos que se puedan implementar mediante Closure.
 * Siempre que sea posible, desarrollar el método en ../TallerVehiculos/Extensión/Controller/NewServicioAT.php
*/

class NewServicioAT extends parentClass
{
    /**
     * Filas de la tabla de máquinas del asistente, una por máquina, con su nombre, número de serie y descripción.
     *
     * @param MaquinaAT[] $machines máquinas a pintar.
     *
     * @return string HTML de las filas.
     */
    protected function renderMachineRows(array $machines): string
   {
        $html = '';
        foreach ($machines as $machine) {
            $html .= '<tr class="clickableRow" data-idmaquina="' . $machine->idmaquina . '">'
                . '<td>' . $machine->referencia . '</td>'
                . '<td>' . $machine->nombre . '</td>'
                . '<td>' . $machine->numserie . '</td>'
                . '</tr>';
        }
        return $html;
    }
}
