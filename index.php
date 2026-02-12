<?php
require('../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once(__DIR__ . '/process.php');

admin_externalpage_setup('local_coursedocumenturl');

$mform = new \local_coursedocumenturl\form\upload();

echo $OUTPUT->header();
echo $OUTPUT->heading('Course Document URL – Bulk Upload');

if ($mform->is_cancelled()) {
    redirect(new moodle_url('/admin'));
}

if ($data = $mform->get_data()) {

    $csvcontent = $mform->get_file_content('csvfile');
    $dryrun = !empty($data->dryrun);

    $tmpfile = make_temp_directory('coursedocumenturl') . '/upload.csv';
    file_put_contents($tmpfile, $csvcontent);

    $result = local_coursedocumenturl_process_csv($tmpfile, $dryrun);

    $rows = $result['rows'];
    $summary = $result['summary'];

    // Build summary text
    $summaryparts = [];

    if ($dryrun) {
        $summaryparts[] = "{$summary['wouldcreate']} would be created";
    } else {
        $summaryparts[] = "{$summary['created']} created";
    }

    $summaryparts[] = "{$summary['skipped']} skipped";

    if (!empty($summary['notfound'])) {
        $summaryparts[] = "{$summary['notfound']} not found";
    }

    if (!empty($summary['error'])) {
        $summaryparts[] = "{$summary['error']} errors";
    }

    echo $OUTPUT->notification(implode(', ', $summaryparts), 'info');

    // Detailed report
    echo html_writer::start_tag('ul');
    foreach ($rows as $r) {
        $label = "course_id {$r['course_id']}";
        if (!empty($r['shortname'])) {
            $label .= " | {$r['shortname']}";
        }
        $line = "{$label} : {$r['status']}";
        if (!empty($r['message'])) {
            $line .= " – {$r['message']}";
        }
        echo html_writer::tag('li', s($line));
    }
    echo html_writer::end_tag('ul');

    	// CSV download preparation
    	// Create temp CSV file
	$tempdir = make_temp_directory('coursedocumenturl');
	$filename = 'report_' . time() . '_' . random_string(8) . '.csv';
	$filepath = $tempdir . '/' . $filename;

	$fh = fopen($filepath, 'w');
	fputcsv($fh, ['course_id', 'course_shortname', 'status', 'message']);

	foreach ($rows as $r) {
    	fputcsv($fh, [
        $r['course_id'],
        $r['shortname'],
        $r['status'],
        $r['message'] ?? ''
    	]);
	}
	fclose($fh);

	$downloadurl = new moodle_url(
    	'/local/coursedocumenturl/download.php',
    	[
        'file'    => $filename,
        'sesskey' => sesskey()
    	]
	);

	echo html_writer::div(
    	html_writer::link($downloadurl, 'Download report as CSV'),
    	'mt-3'
	);
}

$mform->display();
echo $OUTPUT->footer();

