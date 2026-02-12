<?php
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Add a menu item under "Plugins" that opens our index.php page.
    $ADMIN->add(
        'localplugins',
        new admin_externalpage(
            'local_coursedocumenturl',
            get_string('menu', 'local_coursedocumenturl'),
            new moodle_url('/local/coursedocumenturl/index.php'),
            'local/coursedocumenturl:upload'
        )
    );
}
