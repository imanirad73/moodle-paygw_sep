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

namespace paygw_sep\local;

/**
 * Admin setting for a bank address: empty (use the default) or an https URL.
 *
 * Payment tokens and receipts travel in every request, so plain http is refused.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_setting_httpsurl extends \admin_setting_configtext {
    /**
     * Constructor.
     *
     * @param string $name Setting name
     * @param string $visiblename Label
     * @param string $description Description
     * @param string $defaultsetting Default address
     */
    public function __construct($name, $visiblename, $description, $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_URL, 60);
    }

    /**
     * Stores the address without surrounding spaces.
     *
     * @param string $data Submitted value
     * @return string Empty string or an error message
     */
    public function write_setting($data) {
        return parent::write_setting(trim((string) $data));
    }

    /**
     * Accepts an empty value or an https address.
     *
     * @param string $data Submitted value
     * @return true|string True or an error message
     */
    public function validate($data) {
        $data = trim((string) $data);
        if ($data === '') {
            return true;
        }
        if (clean_param($data, PARAM_URL) !== $data || stripos($data, 'https://') !== 0) {
            return get_string('errorhttpsurl', 'paygw_sep');
        }
        return true;
    }
}
