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

namespace paygw_sep\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use paygw_sep\processor;

/**
 * Privacy provider for paygw_sep.
 *
 * Transactions are stored per user in the system context. Those that became a Moodle payment are also
 * exported and deleted with that payment through core_payment.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_payment\privacy\paygw_provider,
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describes the stored and transmitted personal data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('paygw_sep_tx', [
            'userid' => 'privacy:metadata:paygw_sep_tx:userid',
            'component' => 'privacy:metadata:paygw_sep_tx:item',
            'paymentarea' => 'privacy:metadata:paygw_sep_tx:item',
            'itemid' => 'privacy:metadata:paygw_sep_tx:item',
            'amount' => 'privacy:metadata:paygw_sep_tx:amount',
            'currency' => 'privacy:metadata:paygw_sep_tx:amount',
            'terminalid' => 'privacy:metadata:paygw_sep_tx:terminalid',
            'resnum' => 'privacy:metadata:paygw_sep_tx:resnum',
            'token' => 'privacy:metadata:paygw_sep_tx:token',
            'refnum' => 'privacy:metadata:paygw_sep_tx:refnum',
            'rrn' => 'privacy:metadata:paygw_sep_tx:rrn',
            'traceno' => 'privacy:metadata:paygw_sep_tx:rrn',
            'cardpan' => 'privacy:metadata:paygw_sep_tx:cardpan',
            'affectiveamount' => 'privacy:metadata:paygw_sep_tx:affectiveamount',
            'statuscode' => 'privacy:metadata:paygw_sep_tx:code',
            'verifycode' => 'privacy:metadata:paygw_sep_tx:code',
            'status' => 'privacy:metadata:paygw_sep_tx:status',
            'paymentid' => 'privacy:metadata:paygw_sep_tx:paymentid',
            'timecreated' => 'privacy:metadata:paygw_sep_tx:timecreated',
            'timemodified' => 'privacy:metadata:paygw_sep_tx:timemodified',
            'timeverified' => 'privacy:metadata:paygw_sep_tx:timeverified',
            'timenotified' => 'privacy:metadata:paygw_sep_tx:timenotified',
        ], 'privacy:metadata:paygw_sep_tx');

        $collection->add_external_location_link('sep', [
            'resnum' => 'privacy:metadata:sep:resnum',
            'amount' => 'privacy:metadata:sep:amount',
            'mobile' => 'privacy:metadata:sep:mobile',
        ], 'privacy:metadata:sep');

        return $collection;
    }

    /**
     * Contexts with data of a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :contextlevel
                   AND EXISTS (SELECT 1 FROM {paygw_sep_tx} t WHERE t.userid = :userid)";
        $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_SYSTEM, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        if (!$userlist->get_context() instanceof \context_system) {
            return;
        }
        $userlist->add_from_sql('userid', 'SELECT userid FROM {paygw_sep_tx} WHERE userid > 0', []);
    }

    /**
     * Exports the transactions of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_system) {
                continue;
            }
            $records = $DB->get_records('paygw_sep_tx', ['userid' => $contextlist->get_user()->id], 'id');
            if (!$records) {
                continue;
            }
            $data = array_values(array_map([self::class, 'transform_record'], $records));
            writer::with_context($context)->export_data(
                [get_string('gatewayname', 'paygw_sep'), get_string('transactions', 'paygw_sep')],
                (object) ['transactions' => $data]
            );
        }
    }

    /**
     * Deletes all transactions in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_system) {
            self::delete_transactions($DB->get_fieldset_select('paygw_sep_tx', 'id', 'userid > 0'));
        }
    }

    /**
     * Deletes the transactions of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_system) {
                self::delete_transactions($DB->get_fieldset_select('paygw_sep_tx', 'id', 'userid = :userid', [
                    'userid' => $contextlist->get_user()->id,
                ]));
            }
        }
    }

    /**
     * Deletes the transactions of several users.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        if (!$userlist->get_context() instanceof \context_system || !$userlist->get_userids()) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        self::delete_transactions($DB->get_fieldset_select('paygw_sep_tx', 'id', "userid $insql", $params));
    }

    /**
     * Exports the SEP details of a payment.
     *
     * @param \context $context
     * @param array $subcontext
     * @param \stdClass $payment
     */
    public static function export_payment_data(\context $context, array $subcontext, \stdClass $payment) {
        global $DB;

        $record = $DB->get_record('paygw_sep_tx', ['paymentid' => $payment->id]);
        if (!$record) {
            return;
        }
        $subcontext[] = get_string('gatewayname', 'paygw_sep');
        writer::with_context($context)->export_data($subcontext, self::transform_record($record));
    }

    /**
     * Deletes the SEP details of payments.
     *
     * @param string $paymentsql SQL selecting payment ids
     * @param array $paymentparams Parameters of $paymentsql
     */
    public static function delete_data_for_payment_sql(string $paymentsql, array $paymentparams) {
        global $DB;
        $ids = $DB->get_fieldset_select('paygw_sep_tx', 'id', "paymentid IN ({$paymentsql})", $paymentparams);
        self::delete_transactions($ids);
    }

    /**
     * Deletes transactions, or anonymises those that must still be reversed.
     *
     * Payments still to be reversed keep the data SEP needs, without the user and card. Payments the user
     * may still finish at SEP are expired, so they can no longer be delivered to anybody.
     *
     * @param array $ids Transaction ids
     */
    protected static function delete_transactions(array $ids): void {
        global $DB;
        if (!$ids) {
            return;
        }
        $open = [processor::STATUS_NEW, processor::STATUS_PENDING];
        $unfinished = [processor::STATUS_UNKNOWN];
        foreach (array_chunk($ids, 500) as $chunk) {
            [$idsql, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'tx');
            [$opensql, $openparams] = $DB->get_in_or_equal($open, SQL_PARAMS_NAMED, 'op');
            [$unfsql, $unfparams] = $DB->get_in_or_equal($unfinished, SQL_PARAMS_NAMED, 'uf');
            $DB->execute(
                "UPDATE {paygw_sep_tx} SET status = :expired, userid = 0, cardpan = NULL
                  WHERE id $idsql AND status $opensql",
                ['expired' => processor::STATUS_EXPIRED] + $params + $openparams
            );
            $DB->execute(
                "UPDATE {paygw_sep_tx} SET userid = 0, cardpan = NULL WHERE id $idsql AND status $unfsql",
                $params + $unfparams
            );
            $DB->delete_records_select('paygw_sep_tx', "id $idsql AND userid <> 0", $params);
        }
    }

    /**
     * Converts a transaction record to exported data.
     *
     * @param \stdClass $record
     * @return \stdClass
     */
    protected static function transform_record(\stdClass $record): \stdClass {
        return (object) [
            'item' => $record->component . '/' . $record->paymentarea . '/' . $record->itemid,
            'amount' => $record->amount,
            'currency' => $record->currency,
            'terminalid' => $record->terminalid,
            'token' => $record->token,
            'affectiveamount' => $record->affectiveamount,
            'resnum' => $record->resnum,
            'refnum' => $record->refnum,
            'rrn' => $record->rrn,
            'traceno' => $record->traceno,
            'statuscode' => $record->statuscode,
            'verifycode' => $record->verifycode,
            'paymentid' => $record->paymentid,
            'cardpan' => $record->cardpan,
            'status' => get_string('status_' . $record->status, 'paygw_sep'),
            'timecreated' => transform::datetime($record->timecreated),
            'timemodified' => transform::datetime($record->timemodified),
            'timeverified' => $record->timeverified ? transform::datetime($record->timeverified) : null,
        ];
    }
}
