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
 * English strings for paygw_sep.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allstatuses'] = 'All statuses';
$string['amount'] = 'Amount';
$string['bankaddresses'] = 'SEP addresses';
$string['bankaddresses_desc'] = 'Addresses of the SEP payment page and web services. Keep the default values unless SEP gives you different addresses.';
$string['bankresponse'] = 'SEP response';
$string['callbackurl'] = 'Return address';
$string['callbackurl_desc'] = 'SEP sends the payer back to this address. The IP address of this Moodle server must be registered with SEP for your terminal, otherwise no payment can be started.';
$string['cardpan'] = 'Card';
$string['deleteduser'] = 'Deleted user data';
$string['erroramount'] = 'The amount to pay must be greater than zero.';
$string['errorbankconnection'] = 'SEP could not be reached. Please try again in a few minutes.';
$string['errorbankresponse'] = 'SEP sent an answer that could not be read.';
$string['errorbusy'] = 'This payment is being processed. Please wait a moment and reload the page.';
$string['errorcallback'] = 'The payment information sent by SEP does not match any payment on this site.';
$string['errorcurrency'] = 'SEP only accepts payments in Iranian Rial (IRR), not in {$a}.';
$string['errordeliver'] = 'The payment was received but the purchase could not be completed.';
$string['errorhttpsurl'] = 'Enter an address that starts with https://, or leave the field empty to use the default address.';
$string['errorpayrequest'] = 'The payment could not be started. SEP response: {$a}';
$string['errorterminalid'] = 'The terminal ID must contain digits only.';
$string['errortoomany'] = 'You have started too many payments in a short time. Please wait a few minutes and try again.';
$string['eventtransactionstatuschanged'] = 'SEP transaction status changed';
$string['gatewaydescription'] = 'Pay with any Shetab bank card through the SEP (Saman Electronic Payment) gateway.';
$string['gatewayname'] = 'SEP (Saman)';
$string['gotobank'] = 'Go to the SEP payment page';
$string['item'] = 'Item';
$string['messageprovider:transactionproblem'] = 'SEP payments that need attention';
$string['notransactions'] = 'There are no transactions.';
$string['paymentresult'] = 'Payment result';
$string['paymentsuccessful'] = 'Your payment was successful. Reference number: {$a}';
$string['paymenturl'] = 'Payment page and token service';
$string['pluginname'] = 'SEP (Saman Electronic Payment)';
$string['pluginname_desc'] = 'The SEP (Saman Electronic Payment) plugin lets users pay in Iranian Rial with any Shetab bank card. Enter the terminal ID in the payment account settings. See also the <a href="{$a}">list of transactions</a>.';
$string['privacy:metadata:sep'] = 'To process a payment, data is sent to the SEP (Saman Electronic Payment) gateway. The payer enters the card details on the SEP payment page.';
$string['privacy:metadata:sep:amount'] = 'The amount to pay.';
$string['privacy:metadata:sep:mobile'] = 'The payer\'s mobile number, only if this is enabled in the payment account.';
$string['privacy:metadata:sep:resnum'] = 'The order number of the payment.';
$string['privacy:metadata:paygw_sep_tx'] = 'Payments made through SEP.';
$string['privacy:metadata:paygw_sep_tx:affectiveamount'] = 'The amount taken from the card, as reported by SEP.';
$string['privacy:metadata:paygw_sep_tx:amount'] = 'The amount of the payment.';
$string['privacy:metadata:paygw_sep_tx:cardpan'] = 'The masked card number reported by SEP.';
$string['privacy:metadata:paygw_sep_tx:code'] = 'The last response codes of SEP.';
$string['privacy:metadata:paygw_sep_tx:item'] = 'What was paid for (component, payment area and item).';
$string['privacy:metadata:paygw_sep_tx:paymentid'] = 'The Moodle payment record created for this payment.';
$string['privacy:metadata:paygw_sep_tx:refnum'] = 'The digital receipt of the payment issued by SEP.';
$string['privacy:metadata:paygw_sep_tx:resnum'] = 'The order number sent to SEP.';
$string['privacy:metadata:paygw_sep_tx:rrn'] = 'The reference and tracking numbers of the payment.';
$string['privacy:metadata:paygw_sep_tx:status'] = 'The state of the payment.';
$string['privacy:metadata:paygw_sep_tx:terminalid'] = 'The merchant terminal the payment was made to.';
$string['privacy:metadata:paygw_sep_tx:timecreated'] = 'The time the payment was started.';
$string['privacy:metadata:paygw_sep_tx:timemodified'] = 'The time the payment record was last changed.';
$string['privacy:metadata:paygw_sep_tx:timenotified'] = 'The time managers were told that the payment needs attention.';
$string['privacy:metadata:paygw_sep_tx:timeverified'] = 'The time SEP confirmed the payment.';
$string['privacy:metadata:paygw_sep_tx:token'] = 'The payment token returned by SEP.';
$string['privacy:metadata:paygw_sep_tx:userid'] = 'The user who made the payment.';
$string['problem_body'] = 'The SEP payment {$a->id} (order number {$a->resnum}, reference number {$a->rrn}, digital receipt {$a->refnum}) could not be completed automatically and is in the status "{$a->status}". SEP accepts reversals only within 50 minutes of the payment. If the payment was not reversed, contact SEP with these numbers or refund the payer manually.

Transactions: {$a->url}';
$string['problem_subject'] = 'SEP payment {$a->id} needs attention';
$string['processdone'] = 'Transaction {$a->id} checked: {$a->before} → {$a->after}.';
$string['processnow'] = 'Check now';
$string['redirecting'] = 'You are being sent to the SEP payment page.';
$string['refnum'] = 'Digital receipt';
$string['rescode_none'] = 'No answer from SEP';
$string['rescode_other'] = 'Code {$a}';
$string['resnum'] = 'Order number';
$string['result_failed'] = 'The payment was not completed: {$a}. If money was taken from your card, SEP returns it automatically.';
$string['result_reversed'] = 'The payment could not be completed and was cancelled. The money will be returned to your card.';
$string['result_unknown'] = 'The result of the payment could not be confirmed with SEP. If money was taken from your card, it will be returned automatically. Please check your account or contact the site administrator before paying again.';
$string['rrn'] = 'Reference number';
$string['sendmobile'] = 'Send the mobile number to SEP';
$string['sendmobile_help'] = 'If enabled, the mobile phone number in the user\'s profile is sent to the payment page, so SEP can offer the cards the payer saved with that number. Only Iranian mobile numbers are sent.';
$string['sep:managetransactions'] = 'Check and complete SEP transactions';
$string['sep:viewtransactions'] = 'View SEP transactions';
$string['state_1'] = 'The payment was cancelled by the user';
$string['state_10'] = 'Payment token not found';
$string['state_11'] = 'This terminal only accepts token-based payments';
$string['state_12'] = 'Terminal not found';
$string['state_2'] = 'Payment successful';
$string['state_21'] = 'The multi-account settlement rules were not met';
$string['state_3'] = 'The payment failed';
$string['state_4'] = 'The user did not answer in time';
$string['state_5'] = 'Invalid parameters';
$string['state_8'] = 'Invalid merchant server address (the IP address of this server is not registered with SEP)';
$string['status'] = 'Status';
$string['status_completed'] = 'Completed';
$string['status_expired'] = 'Expired';
$string['status_failed'] = 'Failed';
$string['status_new'] = 'New';
$string['status_pending'] = 'Waiting for payment';
$string['status_reversed'] = 'Reversed';
$string['status_unknown'] = 'To be reversed';
$string['taskprocesstransactions'] = 'Complete SEP transactions';
$string['terminalid'] = 'Terminal ID';
$string['terminalid_help'] = 'The terminal number (MID) given by SEP.';
$string['traceno'] = 'Tracking number';
$string['transactions'] = 'SEP transactions';
$string['verify_0'] = 'Successful';
$string['verify_2'] = 'Repeated request';
$string['verify_5'] = 'The transaction was reversed';
$string['verify_m104'] = 'The terminal is disabled';
$string['verify_m105'] = 'The terminal does not exist';
$string['verify_m106'] = 'The IP address of this server is not allowed';
$string['verify_m2'] = 'Transaction not found';
$string['verify_m6'] = 'More than half an hour has passed since the transaction';
$string['verifyurl'] = 'Verify and reverse services';
