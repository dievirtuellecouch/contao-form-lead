<?php

use Contao\CoreBundle\DataContainer\PaletteManipulator;

$GLOBALS['TL_DCA']['tl_form']['fields']['addLead'] = [
    'exclude' => true,
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

// Bis 5.7.0: Auswahl einer Notification-Center-Benachrichtigung. Wird nur noch für die
// Migration nach addLead benötigt (siehe LeadNotificationToAddLeadMigration).
$GLOBALS['TL_DCA']['tl_form']['fields']['leadNotification'] = [
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0, 'notnull' => true],
];

PaletteManipulator::create()
    ->addField('addLead', 'nc_notification')
    ->applyToPalette('default', 'tl_form')
;
