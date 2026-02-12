<?php
defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/moodlelib.php');
require_once($CFG->libdir . '/resourcelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/url/lib.php');

use core_customfield\handler;

function local_coursedocumenturl_process_csv($csvpath, $dryrun = true) {
    global $DB;

    $rows = [];
    $summary = [
        'wouldcreate' => 0,
        'created'     => 0,
        'skipped'     => 0,
        'notfound'    => 0,
        'error'       => 0
    ];

    if (!file_exists($csvpath)) {
        return ['rows' => $rows, 'summary' => $summary];
    }

    $fh = fopen($csvpath, 'r');
    if (!$fh) {
        return ['rows' => $rows, 'summary' => $summary];
    }

    $header = fgetcsv($fh);
    if (!$header) {
        fclose($fh);
        return ['rows' => $rows, 'summary' => $summary];
    }

    $header = array_map('trim', $header);
    $idx_courseid = array_search('course_id', $header);
    $idx_url1 = array_search('url1', $header);
    $idx_url2 = array_search('url2', $header);

    if ($idx_courseid === false) {
        fclose($fh);
        return ['rows' => $rows, 'summary' => $summary];
    }

    // Course custom field handler
    $handler = handler::get_handler('core_course', 'course');
    $fields = $handler->get_fields();
    $course_doc_field = null;

    foreach ($fields as $f) {
        if ($f->get('shortname') === 'course_doc_added') {
            $course_doc_field = $f;
            break;
        }
    }

    $validate = function($raw) {
        if (empty($raw) || !preg_match('#^https?://#', $raw)) {
            return false;
        }
        try {
            $m = new moodle_url($raw);
            return clean_param($m->out(false), PARAM_URL);
        } catch (\Throwable $e) {
            return false;
        }
    };

    while (($row = fgetcsv($fh)) !== false) {

        $courseidval = trim($row[$idx_courseid]);
        if ($courseidval === '') {
            continue;
        }

        $url1 = $idx_url1 !== false ? $validate(trim($row[$idx_url1])) : false;
        $url2 = $idx_url2 !== false ? $validate(trim($row[$idx_url2])) : false;

        // Find courses matching course_id custom field
        $sql = "
            SELECT c.*
              FROM {course} c
              JOIN {customfield_data} d ON d.instanceid = c.id
              JOIN {customfield_field} f ON f.id = d.fieldid
             WHERE f.shortname = :shortname
               AND d.value = :value
        ";

        $courses = $DB->get_records_sql($sql, [
            'shortname' => 'course_id',
            'value'     => $courseidval
        ]);

        // 🔴 NEW: explicit NOT FOUND handling
        if (!$courses) {
            $rows[] = [
                'course_id' => $courseidval,
                'shortname' => '',
                'status'    => 'NOT FOUND'
            ];
            $summary['notfound']++;
            continue;
        }

        foreach ($courses as $course) {
            try {
                $existing = $DB->get_record('customfield_data', [
                    'fieldid'    => $course_doc_field->get('id'),
                    'instanceid' => $course->id
                ]);

                if ($existing && (string)$existing->value === '1') {
                    $rows[] = [
                        'course_id' => $courseidval,
                        'shortname' => $course->shortname,
                        'status'    => 'SKIPPED'
                    ];
                    $summary['skipped']++;
                    continue;
                }

                if ($dryrun) {
                    $rows[] = [
                        'course_id' => $courseidval,
                        'shortname' => $course->shortname,
                        'status'    => 'WOULD CREATE'
                    ];
                    $summary['wouldcreate']++;
                    continue;
                }

                // Create URL activities
                if ($url1) {
                    local_coursedocumenturl_create_url(
                        $course,
                        'Course Document - Teachers',
                        $url1,
                        true
                    );
                }

                if ($url2) {
                    local_coursedocumenturl_create_url(
                        $course,
                        'Course Document - Students',
                        $url2,
                        false
                    );
                }

                // Update checkbox using Custom Field API
                $data = new stdClass();
                $data->id = $course->id;
                $data->customfield_course_doc_added = 1;
                $handler->instance_form_save($data, true);

                $rows[] = [
                    'course_id' => $courseidval,
                    'shortname' => $course->shortname,
                    'status'    => 'CREATED'
                ];
                $summary['created']++;

            } catch (\Throwable $e) {
                $rows[] = [
                    'course_id' => $courseidval,
                    'shortname' => $course->shortname,
                    'status'    => 'ERROR',
                    'message'   => $e->getMessage()
                ];
                $summary['error']++;
            }
        }
    }

    fclose($fh);

    return [
        'rows'    => $rows,
        'summary' => $summary
    ];
}

function local_coursedocumenturl_create_url($course, $name, $url, $hidefromstudents) {
    global $DB;

    $urlobj = new stdClass();
    $urlobj->course = $course->id;
    $urlobj->name = $name;
    $urlobj->externalurl = $url;
    $urlobj->display = RESOURCELIB_DISPLAY_OPEN;
    $urlobj->timemodified = time();

    $urlid = $DB->insert_record('url', $urlobj);

    $cm = new stdClass();
    $cm->course = $course->id;
    $cm->module = $DB->get_field('modules', 'id', ['name' => 'url']);
    $cm->instance = $urlid;
    $cm->section = 0;
    $cm->visible = 1;
    $cm->added = time();

    $cmid = $DB->insert_record('course_modules', $cm);
    course_add_cm_to_section($course->id, $cmid, 0);

    if ($hidefromstudents) {
        set_coursemodule_visible($cmid, 0);
    }
}

