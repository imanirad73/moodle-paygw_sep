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
 * Site settings for paygw_sep.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $transactionsurl = new moodle_url('/payment/gateway/sep/transactions.php');
    $settings->add(new admin_setting_heading(
        'paygw_sep_settings',
        '',
        get_string('pluginname_desc', 'paygw_sep', $transactionsurl->out())
    ));

    \core_payment\helper::add_common_gateway_settings($settings, 'paygw_sep');

    $settings->add(new admin_setting_heading(
        'paygw_sep_addresses',
        get_string('bankaddresses', 'paygw_sep'),
        get_string('bankaddresses_desc', 'paygw_sep')
    ));
    $settings->add(new \paygw_sep\local\admin_setting_httpsurl(
        'paygw_sep/paymenturl',
        get_string('paymenturl', 'paygw_sep'),
        '',
        \paygw_sep\client::DEFAULT_PAYMENT_URL
    ));
    $settings->add(new \paygw_sep\local\admin_setting_httpsurl(
        'paygw_sep/verifyurl',
        get_string('verifyurl', 'paygw_sep'),
        '',
        \paygw_sep\client::DEFAULT_VERIFY_URL
    ));
}

$ADMIN->add('paymentgateways', new admin_externalpage(
    'paygw_sep_transactions',
    new lang_string('transactions', 'paygw_sep'),
    new moodle_url('/payment/gateway/sep/transactions.php'),
    'paygw/sep:viewtransactions'
));
