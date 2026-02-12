<?php
require('../../config.php');

require_login();
require_sesskey();
require_capability('moodle/site:config', context_system::instance());

$filename = required_param('file', PARAM_FILE);

$tempdir = make_temp_directory('coursedocumenturl');
$filepath = $tempdir . '/' . $filename;

if (!file_exists($filepath)) {
    throw new moodle_exception('filenotfound');
}

$downloadname = 'course_document_bulk_upload_report_' . date('Ymd_His') . '.csv';

// Send headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $downloadname . '"');
header('Content-Length: ' . filesize($filepath));

// Stream file
readfile($filepath);

// Optional: cleanup (safe to keep if you want re-downloads)
@unlink($filepath);

exit;

