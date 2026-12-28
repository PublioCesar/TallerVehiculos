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

namespace FacturaScripts\Plugins\TallerVehiculos;

use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Dinamic\Lib\ExportManager;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Tools;

/**
 * Los plugins pueden contener un archivo Init.php en el que se definen procesos a ejecutar
 * cada vez que carga FacturaScripts o cuando se instala o actualiza el plugin.
 *
 * https://facturascripts.com/publicaciones/el-archivo-init-php-307
 */

/**
 * Plugin TallerVehiculos
 * @author Publio César Vázquez                 <publio@aumeq.es>
 */

class Init extends InitClass
{
    public function init(): void
    {
        // se ejecuta cada vez que carga FacturaScripts (si este plugin está activado).
        $this->loadExtension(new Extension\Controller\EditCliente());
        $this->loadExtension(new Extension\Controller\EditMaquinaAT());
        $this->loadExtension(new Extension\Controller\EditServicioAT());
        $this->loadExtension(new Extension\Controller\ListAlbaranCliente());
        $this->loadExtension(new Extension\Controller\ListFacturaCliente());
        $this->loadExtension(new Extension\Controller\ListPedidoCliente());
        $this->loadExtension(new Extension\Controller\ListPresupuestoCliente());
        $this->loadExtension(new Extension\Controller\ListFabricante());
        $this->loadExtension(new Extension\Controller\ListServicioAT());
        $this->loadExtension(new Extension\Controller\NewServicioAT());
        $this->loadExtension(new Extension\Lib\ServiceToInvoice());

        // un PDF propio para los servicios, con más prioridad que el parent
        ExportManager::addOptionModel('TallerPDFServiciosExport', 'PDF', 'ServicioAT', 10);
        if (Plugins::isEnabled('PlantillasPDF')) ExportManager::addOptionModel('TallerPlantillasPDFServiciosExport', 'PDF', 'ServicioAT', 10);
    }

    public function uninstall(): void
    {
        // se ejecuta cada vez que se desinstale el plugin. Primero desinstala y luego ejecuta el uninstall.
    }

    public function update(): void
    {
        // se ejecuta cada vez que se instala o actualiza el plugin
        $this->setLoadDefault();
    }

    private function setLoadDefault(): void
    {
        // configuración predeterminada
        $servicios = [
//            'patron' => 'SER{ANYO}-{NUM}',
//            'longnumero' => '10',
            'workstatus' => '3',
            'new_service_without_machine' => '',
//            'disablestockmanagement' => '',
//            'print_pdf_footer_text' => '',
            'print_pdf_machine_info' => '1',
            'print_pdf_observations' => '1',
            'print_pdf_description' => '1',
            'print_pdf_material' => '',
            'print_pdf_solution' => '',
//            'print_pdf_agent' => '',
//            'print_pdf_assigned' => '',
//            'print_pdf_works' => '',
//            'print_pdf_work_reference' => '',
            'print_pdf_work_description' => '1',
            'print_pdf_work_quantity' => '1',
//            'print_pdf_work_price' => '',
//            'print_ticket_footer_text' => '',
            'print_ticket_machine_info' => '1',
            'print_ticket_observations' => '1',
            'print_ticket_description' => '1',
            'print_ticket_material' => '',
            'print_ticket_solution' => '',
//            'print_ticket_agent' => '',
//            'print_ticket_assigned' => '',
//            'print_ticket_works' => '',
//            'print_ticket_work_reference' => '',
            'print_ticket_work_description' => '1',
            'print_ticket_work_quantity' => '1',
//            'print_ticket_work_price' => '',
//            'document_description' => '',
//            'document_material' => '',
//            'document_solution' => '',
            'document_observations' => '1',
            'document_start_date' => '1',
            'document_end_date' => '1',
            'document_machine' => '1'
        ];
        $taller = [
            'title' => 'Resguardo de depósito:',
            'print_pdf_work_dtopor' => '',
            'print_pdf_work_net' => '', 
            'print_pdf_signature_box' => '1',
            'print_pdf_text_blocks' => '1',
            'document_title' => 'Número de depósito:',
            'document_start_hour' => '1',
            'document_end_hour' => '1',
            'service_vehicle_observations' => '',
            'signature_box_title' => '&lt;b&gt;RENUNCIA A LA ELABORACIÓN DE PRESUPUESTO PREVIO&lt;/b&gt;',
            'signature_box_text_1' => '&lt;b&gt;El cliente tiene derecho a la elaboración de un presupuesto previo. Mediante la presente firma el usuario renuncia a la elaboración de presupuesto previo y autoriza a realizar los trabajos necesarios para la reparación del vehículo y/o servicios solicitados conforme a lo reflejado en este resguardo de depósito.&lt;/b&gt;',
            'signature_box_text_2' => 'Autorizo la realización del presupuesto para las reparaciones descritas, en las condiciones que marca la Ley, así como las pruebas y/o desplazamientos necesarios con el vehículo para la correcta diagnosis y prueba del mismo. Quedo informado/a de que la elaboración del presupuesto es gratuito, salvo que seguidamente no realice la reparación en este taller, en cuyo caso abonaré la cantidad de 100.00 euros más impuestos en concepto de gastos de confección del presupuesto.',
            'signature_box_text_3' => 'Renuncio a retirar las piezas, elementos y conjuntos sustituidos en el vehículo, con motivo de la reparación del mismo.',
            'signature_box_text_4' => 'Autorizo a utilizar piezas de repuesto, conjuntos o equipos reconstruidos en el caso que el trabajo lo requiera.',
            'signature_box_text_5' => '&lt;b&gt;El cliente autoriza a estacionar el vehículo en la vía pública incluso fuera del horario de trabajo, descargando de toda responsabilidad al taller sobre la custodia del mismo, que la asume el cliente así como cualquier percance que le pudiese suceder en dichas circunstancias.&lt;/b&gt;',
            'block_title_1' => '',
            'block_text_1' => 'Las reparaciones o instalaciones efectuadas en este taller cuentan con una garantía de tres meses o 2000 kilómetros recorridos. En caso de vehículos industriales, la garantía será de quince días o 2000 kilómetros recorridos. En caso de que las piezas incorporadas al vehículo cuenten con un plazo de garantía superior, para las mismas regirá este plazo.',
            'block_title_2' => 'Condiciones ante actuaciones diagnosticadas por el cliente',
            'block_text_2' => 'Cuando el cliente solicita una actuación indicando el trabajo a realizar, está proporcionando el diagnóstico sobre el problema inicial y la solución técnica que desea que se adopte, por tanto, este taller sólo asume la responsabilidad de la realización correcta del trabajo solicitado no pudiendo hacerse responsable de que el trabajo solicitado por el cliente corrija los síntomas de avería iniciales.',
            'block_title_3' => 'Condiciones ante actuaciones con material suministrado por el cliente',
            'block_text_3' => 'Cuando el cliente suministra el material a instalar o sustituir, asume las responsabilidades derivadas sobre la calidad y correcto estado del mismo, así como los costes derivados de la posibilidad de que el vehículo, una vez desmontado, quede parado debido a que el material no sea el correcto o esté defectuoso.\r\nEste taller sólo asume la responsabilidad de la realización correcta del trabajo solicitado, no pudiendo hacerse responsable de los daños y/o trabajos adicionales derivados del material suministrado por el cliente.\r\nEn el caso de quedar el vehículo inmovilizado en el taller por defecto o incompatibilidad del material suministrado por el cliente, el taller se lo comunicará para que suministre el material correcto para poder continuar con la reparación. Una vez pasada la primera noche desde dicha comunicación al cliente, este abonará la cantidad de 45,00 euros más impuestos en concepto de \'gastos de estancia con ocupación del puesto de trabajo\' diarios hasta que entregue el material correcto.',
            'block_title_4' => 'Condiciones comunes',
            'block_text_4' => '• La empresa no se hace responsable de los objetos depositados en el interior del vehículo y/o cualquier otra cosa que el seguro de la misma o del vehículo no garantice. • Este taller se reserva ejercer el derecho de retención del vehículo reparado, hasta que se efectúe el pago total de su reparación. Todo ello en virtud de lo dispuesto en el Artículo 1600 del Código Civil: \'El que ha ejecutado una obra en cosa mueble tiene el derecho de retenerla en prenda hasta que se pague\' • El cliente acepta que en caso de no abonar la totalidad de la factura por la elaboración del presupuesto y/o la reparación del mismo, el vehículo se quedará en depósito en el taller hasta la totalidad del pago, si este no se realiza antes de tres días hábiles desde la finalización de los trabajos o ausencia de trabajos pendientes, se cobrarán gastos de estancia a partir del cuarto día al precio de 45,00 euros más impuestos por cada día. Cuando lo adeudado llegue al 80% del valor de mercado y/o el vehículo lleve 90 días en depósito la empresa podrá tomar posesión del mismo como pago, siendo este texto el único aviso.',
            'block_title_5' => '',
            'block_text_5' => ''
        ];
        // 'breakreferences' => '1',

        foreach ($servicios as $key => $value) {
            Tools::settingsSet('servicios', $key, $value);
        }
        foreach ($taller as $key => $value) {
            Tools::settings('servicios', $key, $value);
        }
        Tools::settingsSave();
    }
}
