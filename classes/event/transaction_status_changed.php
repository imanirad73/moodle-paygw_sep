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

namespace paygw_sep\event;

/**
 * The status of a SEP transaction changed.
 *
 * @property-read array $other {
 *      - string from: previous status
 *      - string to: new status
 *      - string|null rescode: last code of SEP, prefixed with state: or verify:
 * }
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class transaction_status_changed extends \core\event\base {
    /**
     * Initialise the event data.
     */
    protected function init() {
        $this->data['objecttable'] = 'paygw_sep_tx';
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventtransactionstatuschanged', 'paygw_sep');
    }

    /**
     * Description of the event.
     *
     * @return string
     */
    public function get_description() {
        $rescode = $this->other['rescode'] ?? '';
        return "The status of the SEP transaction with id '{$this->objectid}' of the user with id " .
            "'{$this->relateduserid}' changed from '{$this->other['from']}' to '{$this->other['to']}'" .
            ($rescode !== '' ? " (SEP response '{$rescode}')." : '.');
    }

    /**
     * Link to the transactions page.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/payment/gateway/sep/transactions.php');
    }

    /**
     * Validates the event data.
     *
     * @throws \coding_exception
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid)) {
            throw new \coding_exception('The \'relateduserid\' must be set.');
        }
        if (!isset($this->other['from']) || !isset($this->other['to'])) {
            throw new \coding_exception('The \'from\' and \'to\' values must be set in other.');
        }
    }

    /**
     * Mapping of the object id for backup and restore (transactions are not backed up).
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'paygw_sep_tx', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of other values for backup and restore.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
