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

namespace paygw_sep;

/**
 * SEP (Saman Electronic Payment) payment gateway.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gateway extends \core_payment\gateway {
    /**
     * SEP only accepts payments in Iranian Rial.
     *
     * @return string[]
     */
    public static function get_supported_currencies(): array {
        return ['IRR'];
    }

    /**
     * Adds the merchant settings to the payment account gateway form.
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('text', 'terminalid', get_string('terminalid', 'paygw_sep'));
        $mform->setType('terminalid', PARAM_ALPHANUM);
        $mform->addHelpButton('terminalid', 'terminalid', 'paygw_sep');

        $mform->addElement('advcheckbox', 'sendmobile', get_string('sendmobile', 'paygw_sep'));
        $mform->addHelpButton('sendmobile', 'sendmobile', 'paygw_sep');

        $callbackurl = (new \moodle_url('/payment/gateway/sep/callback.php'))->out(false);
        $mform->addElement(
            'static',
            'callbackinfo',
            get_string('callbackurl', 'paygw_sep'),
            \html_writer::tag('code', s($callbackurl)) . '<br>' . get_string('callbackurl_desc', 'paygw_sep')
        );
    }

    /**
     * Checks the merchant settings before the gateway can be enabled.
     *
     * @param \core_payment\form\account_gateway $form
     * @param \stdClass $data
     * @param array $files
     * @param array $errors form errors (passed by reference)
     */
    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        $terminalid = trim((string) ($data->terminalid ?? ''));
        if ($terminalid !== '' && !preg_match('/^\d{1,18}$/', $terminalid)) {
            $errors['terminalid'] = get_string('errorterminalid', 'paygw_sep');
        }
        if (!empty($data->enabled) && $terminalid === '') {
            $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
        }
    }
}
