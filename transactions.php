<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Lists SEP transactions for administrators and finance staff.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core_payment\helper;
use paygw_sep\processor;

require_once(__DIR__ . '/../../../config.php');

$status = optional_param('status', '', PARAM_ALPHA);
$page = optional_param('page', 0, PARAM_INT);
$perpage = 50;
if ($status !== '' && !in_array($status, processor::STATUSES, true)) {
    $status = '';
}

$context = context_system::instance();
$url = new moodle_url('/payment/gateway/sep/transactions.php', $status !== '' ? ['status' => $status] : []);
if (has_capability('moodle/site:config', $context)) {
    require_once($CFG->libdir . '/adminlib.php');
    admin_externalpage_setup('paygw_sep_transactions', '', $status !== '' ? ['status' => $status] : []);
} else {
    $PAGE->set_url($url);
    $PAGE->set_context($context);
    require_login(null, false);
    require_capability('paygw/sep:viewtransactions', $context);
    $PAGE->set_pagelayout('admin');
}
$PAGE->set_title(get_string('transactions', 'paygw_sep'));
$PAGE->set_heading(get_string('transactions', 'paygw_sep'));

$canmanage = has_capability('paygw/sep:managetransactions', $context);
$processid = optional_param('process', 0, PARAM_INT);
if ($processid && $canmanage && confirm_sesskey()) {
    $tx = $DB->get_record('paygw_sep_tx', ['id' => $processid], '*', MUST_EXIST);
    $before = $tx->status;
    $tx = (new processor())->process($tx);
    redirect($url, get_string('processdone', 'paygw_sep', (object) [
        'id' => $tx->id,
        'before' => get_string('status_' . $before, 'paygw_sep'),
        'after' => get_string('status_' . $tx->status, 'paygw_sep'),
    ]), null, \core\output\notification::NOTIFY_INFO);
}

$where = '';
$params = [];
if ($status !== '') {
    $where = 'WHERE t.status = :status';
    $params['status'] = $status;
}
$userfields = \core_user\fields::for_name()->get_sql('u', true, '', 'useridfield');
$total = $DB->count_records_sql("SELECT COUNT(1) FROM {paygw_sep_tx} t $where", $params);
$records = $DB->get_records_sql(
    "SELECT t.*{$userfields->selects}
       FROM {paygw_sep_tx} t
  LEFT JOIN {user} u ON u.id = t.userid {$userfields->joins}
     $where
   ORDER BY t.id DESC",
    $params + $userfields->params,
    $page * $perpage,
    $perpage
);

echo $OUTPUT->header();

$options = ['' => get_string('allstatuses', 'paygw_sep')];
foreach (processor::STATUSES as $value) {
    $options[$value] = get_string('status_' . $value, 'paygw_sep');
}
$select = new single_select(new moodle_url('/payment/gateway/sep/transactions.php'), 'status', $options, $status, null);
$select->set_label(get_string('status', 'paygw_sep'));
echo $OUTPUT->render($select);

if (!$records) {
    echo $OUTPUT->notification(get_string('notransactions', 'paygw_sep'), \core\output\notification::NOTIFY_INFO, false);
    echo $OUTPUT->footer();
    die();
}

$table = new html_table();
$table->attributes['class'] = 'generaltable table-sm';
$table->head = [
    get_string('date'),
    get_string('user'),
    get_string('amount', 'paygw_sep'),
    get_string('item', 'paygw_sep'),
    get_string('resnum', 'paygw_sep'),
    get_string('rrn', 'paygw_sep'),
    get_string('traceno', 'paygw_sep'),
    get_string('cardpan', 'paygw_sep'),
    get_string('status', 'paygw_sep'),
    get_string('bankresponse', 'paygw_sep'),
    '',
];
$componentnames = [];
foreach ($records as $record) {
    if (!isset($componentnames[$record->component])) {
        $componentnames[$record->component] = get_string_manager()->string_exists('pluginname', $record->component)
            ? get_string('pluginname', $record->component) : $record->component;
    }
}
$actionable = [processor::STATUS_UNKNOWN, processor::STATUS_NEW, processor::STATUS_PENDING];
foreach ($records as $record) {
    $action = '';
    if ($canmanage && in_array($record->status, $actionable, true)) {
        $action = $OUTPUT->single_button(
            new moodle_url($url, ['process' => $record->id, 'page' => $page]),
            get_string('processnow', 'paygw_sep'),
            'post',
            ['type' => single_button::BUTTON_SECONDARY]
        );
    }
    $code = processor::get_last_code($record);
    $bankresponse = $code === null ? '' : s(substr($code, strpos($code, ':') + 1)) . ' – ' . processor::get_result_text($record);
    $user = get_string('deleteduser', 'paygw_sep');
    if ($record->userid) {
        $user = html_writer::link(new moodle_url('/user/profile.php', ['id' => $record->userid]), s(fullname($record)));
    }
    $refnum = '';
    if ((string) $record->refnum !== '') {
        $refnum = html_writer::div(get_string('refnum', 'paygw_sep') . ': ' .
            html_writer::tag('span', s($record->refnum), ['dir' => 'ltr', 'class' => 'text-break']), 'small text-muted');
    }
    $table->data[] = [
        userdate($record->timecreated, get_string('strftimedatetimeshort', 'core_langconfig')),
        $user,
        helper::get_cost_as_string((float) $record->amount, $record->currency),
        s($componentnames[$record->component]) .
            html_writer::div(s($record->paymentarea . ' / ' . $record->itemid), 'small text-muted'),
        html_writer::tag('span', s($record->resnum), ['dir' => 'ltr']) . $refnum,
        html_writer::tag('span', s($record->rrn), ['dir' => 'ltr']),
        html_writer::tag('span', s($record->traceno), ['dir' => 'ltr']),
        html_writer::tag('span', s($record->cardpan), ['dir' => 'ltr']),
        get_string('status_' . $record->status, 'paygw_sep'),
        $bankresponse,
        $action,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->paging_bar($total, $page, $perpage, $url);
echo $OUTPUT->footer();
