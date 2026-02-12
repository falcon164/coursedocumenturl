<?php
namespace local_coursedocumenturl\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir.'/formslib.php');

class upload extends \moodleform {
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'hdr', 'Bulk Upload Course Document URLs');

        // CSV filepicker (required).
        $mform->addElement('filepicker', 'csvfile', get_string('file'), null, [
            'accepted_types' => ['.csv', 'text/csv', 'application/vnd.ms-excel']
        ]);
        $mform->addRule('csvfile', null, 'required', null, 'client');

        // Dry-run toggle.
        $mform->addElement('advcheckbox', 'dryrun', 'Dry run (do not make changes)');
        $mform->setDefault('dryrun', 1);

        $this->add_action_buttons(true, 'Process CSV');
    }
}
