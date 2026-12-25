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
 * Return address of the SEP payment page.
 *
 * SEP sends the user's browser here with a cross-site POST, so neither the session nor a sesskey can
 * be relied on. The posted values are only used to find the transaction and must match it; the result
 * is then confirmed server-to-server with SEP before anything is delivered.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_MOODLE_COOKIES', true);

require_once(__DIR__ . '/../../../config.php');

// Verification may be retried a few times; leave it the time to finish rather than stop half-way.
core_php_time_limit::raise(120);

$PAGE->set_url(new moodle_url('/payment/gateway/sep/callback.php'));
$PAGE->set_context(context_system::instance());

$data = [
    'ResNum' => optional_param('ResNum', '', PARAM_ALPHANUM),
    'RefNum' => optional_param('RefNum', '', PARAM_RAW_TRIMMED),
    'Token' => optional_param('Token', '', PARAM_ALPHANUMEXT),
    'State' => optional_param('State', '', PARAM_ALPHA),
    'Status' => optional_param('Status', '', PARAM_RAW_TRIMMED),
    'TerminalId' => optional_param('TerminalId', '', PARAM_ALPHANUM),
    'MID' => optional_param('MID', '', PARAM_ALPHANUM),
    'RRN' => optional_param('RRN', '', PARAM_ALPHANUM),
    'TraceNo' => optional_param('TraceNo', '', PARAM_ALPHANUM),
    'SecurePan' => optional_param('SecurePan', '', PARAM_RAW_TRIMMED),
];

$tx = (new \paygw_sep\processor())->handle_callback($data);
if (!$tx) {
    throw new moodle_exception('errorcallback', 'paygw_sep');
}
redirect(new moodle_url('/payment/gateway/sep/result.php', ['id' => $tx->id]));
