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

use core_payment\helper;

/**
 * Runs a payment through the SEP gateway and keeps the transaction record up to date.
 *
 * Life cycle of a transaction (field status of paygw_sep_tx):
 * - new: record created, no token from SEP yet;
 * - pending: token received, the user was sent to the payment page;
 * - failed: SEP refused the request or the payment (see statuscode and verifycode);
 * - completed: SEP confirmed the sale and the order was delivered;
 * - unknown: SEP may hold the money but the order was not delivered; it must be reversed;
 * - reversed: the sale was reversed, the money goes back to the card;
 * - expired: the user never came back from the payment page.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class processor {
    /** @var string Gateway name in core_payment. */
    public const GATEWAY = 'sep';

    /** @var string Status: record created. */
    public const STATUS_NEW = 'new';
    /** @var string Status: user sent to the payment page. */
    public const STATUS_PENDING = 'pending';
    /** @var string Status: payment failed or refused. */
    public const STATUS_FAILED = 'failed';
    /** @var string Status: verified and delivered. */
    public const STATUS_COMPLETED = 'completed';
    /** @var string Status: result uncertain, must be reversed. */
    public const STATUS_UNKNOWN = 'unknown';
    /** @var string Status: reversed. */
    public const STATUS_REVERSED = 'reversed';
    /** @var string Status: the user never returned from the payment page. */
    public const STATUS_EXPIRED = 'expired';

    /** @var string[] All statuses, in display order. */
    public const STATUSES = [
        self::STATUS_NEW, self::STATUS_PENDING, self::STATUS_FAILED, self::STATUS_COMPLETED,
        self::STATUS_UNKNOWN, self::STATUS_REVERSED, self::STATUS_EXPIRED,
    ];

    /** @var string Status value of a successful return from the payment page. */
    public const RETURN_OK = '2';

    /** @var int Seconds after which a transaction without an answer from SEP expires. */
    public const EXPIRE_AFTER = HOURSECS;

    /** @var int Seconds after which managers are told about a sale that could not be reversed. */
    public const NOTIFY_UNKNOWN_AFTER = HOURSECS;

    /** @var int Seconds after which the task stops trying to resolve an uncertain sale. */
    public const STOP_RESOLVING_AFTER = DAYSECS;

    /** @var int Maximum number of payments a user can start in RATE_PERIOD seconds. */
    public const RATE_LIMIT = 10;

    /** @var int Period of RATE_LIMIT, in seconds. */
    public const RATE_PERIOD = 10 * MINSECS;

    /** @var int How many times verification is attempted before the result is treated as unknown. */
    protected const VERIFY_ATTEMPTS = 3;

    /** @var callable|null Factory returning a client for a terminal (used by tests). */
    protected $clientfactory;

    /**
     * Constructor.
     *
     * @param callable|null $clientfactory function(string $terminalid): client, null for the real client
     */
    public function __construct(?callable $clientfactory = null) {
        $this->clientfactory = $clientfactory;
    }

    /**
     * Creates a client for a terminal.
     *
     * @param string $terminalid Terminal number
     * @return client
     */
    protected function get_client(string $terminalid): client {
        if ($this->clientfactory) {
            return call_user_func($this->clientfactory, $terminalid);
        }
        return new client($terminalid);
    }

    /**
     * Computes the amount to pay for an item, surcharge included, in Rial.
     *
     * @param string $component Component
     * @param string $paymentarea Payment area
     * @param int $itemid Item id
     * @return array [\core_payment\local\entities\payable $payable, int $amount]
     * @throws \moodle_exception When the item cannot be paid with this gateway
     */
    public static function get_amount(string $component, string $paymentarea, int $itemid): array {
        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $currency = $payable->get_currency();
        if (!in_array($currency, gateway::get_supported_currencies(), true)) {
            throw new \moodle_exception('errorcurrency', 'paygw_sep', '', $currency);
        }
        $surcharge = helper::get_gateway_surcharge(self::GATEWAY);
        $amount = (int) round(helper::get_rounded_cost($payable->get_amount(), $currency, $surcharge));
        if ($amount <= 0) {
            throw new \moodle_exception('erroramount', 'paygw_sep');
        }
        return [$payable, $amount];
    }

    /**
     * Starts a payment: records the transaction and asks SEP for a payment token.
     *
     * @param string $component Component
     * @param string $paymentarea Payment area
     * @param int $itemid Item id
     * @param int $userid Paying user
     * @return \stdClass The transaction record, status pending (token received, with paymenturl) or failed
     * @throws \moodle_exception When the item cannot be paid with this gateway, or too many payments were started
     */
    public function start(string $component, string $paymentarea, int $itemid, int $userid): \stdClass {
        global $DB;

        // Throws gatewaynotfound when the gateway is not enabled for the item's account.
        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, self::GATEWAY);
        [$payable, $amount] = self::get_amount($component, $paymentarea, $itemid);
        $terminalid = trim((string) ($config['terminalid'] ?? ''));
        if (!preg_match('/^\d{1,18}$/', $terminalid)) {
            throw new \moodle_exception('gatewaynotfound', 'payment');
        }

        $now = time();
        $recent = $DB->count_records_select(
            'paygw_sep_tx',
            'userid = :userid AND timecreated > :since',
            ['userid' => $userid, 'since' => $now - self::RATE_PERIOD]
        );
        if ($recent >= self::RATE_LIMIT) {
            throw new \moodle_exception('errortoomany', 'paygw_sep');
        }

        $tx = (object) [
            'userid' => $userid,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'amount' => $amount,
            'currency' => $payable->get_currency(),
            'terminalid' => $terminalid,
            'status' => self::STATUS_NEW,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $tx->id = $DB->insert_record('paygw_sep_tx', $tx);
        $tx->resnum = self::generate_resnum($tx->id, $now);
        $DB->set_field('paygw_sep_tx', 'resnum', $tx->resnum, ['id' => $tx->id]);

        $mobile = '';
        if (!empty($config['sendmobile'])) {
            $mobile = self::normalise_mobile((string) $DB->get_field('user', 'phone2', ['id' => $userid]));
        }
        $redirecturl = (new \moodle_url('/payment/gateway/sep/callback.php'))->out(false);

        try {
            $answer = $this->get_client($terminalid)->request_token($amount, $tx->resnum, $redirecturl, $mobile);
        } catch (bank_exception $e) {
            $this->update($tx, ['status' => self::STATUS_FAILED]);
            return $tx;
        }
        if ($answer['token'] === '') {
            $this->update($tx, ['status' => self::STATUS_FAILED, 'statuscode' => $answer['errorcode']]);
            return $tx;
        }
        $this->update($tx, ['status' => self::STATUS_PENDING, 'token' => $answer['token']]);
        $tx->paymenturl = $answer['paymenturl'];
        return $tx;
    }

    /**
     * Handles the result SEP posts to the return page.
     *
     * Values posted by the browser are only used to find the transaction and are checked against it;
     * the result itself is always confirmed with SEP.
     *
     * @param array $data ResNum, RefNum, Status, State, Token, TerminalId, MID, RRN, TraceNo, SecurePan
     * @return \stdClass|null The transaction, null when the data matches no transaction
     */
    public function handle_callback(array $data): ?\stdClass {
        global $DB;

        $resnum = (string) ($data['ResNum'] ?? '');
        if ($resnum === '' || !ctype_digit($resnum)) {
            return null;
        }
        $tx = $DB->get_record('paygw_sep_tx', ['resnum' => $resnum]);
        if (!$tx || (string) $tx->token === '') {
            return null;
        }
        // The token and terminal, when SEP sends them, must be those of this payment.
        $token = (string) ($data['Token'] ?? '');
        if ($token !== '' && !hash_equals((string) $tx->token, $token)) {
            return null;
        }
        $tokenmatches = $token !== '';
        foreach (['TerminalId', 'MID'] as $name) {
            $value = (string) ($data[$name] ?? '');
            if ($value !== '' && $value !== (string) $tx->terminalid) {
                return null;
            }
        }

        $lock = $this->get_lock($tx->id);
        try {
            $tx = $DB->get_record('paygw_sep_tx', ['id' => $tx->id], '*', MUST_EXIST);
            if ($tx->status !== self::STATUS_PENDING) {
                // Already handled (repeated post, reload) or expired.
                return $tx;
            }
            $status = self::clean_code((string) ($data['Status'] ?? ''));
            if ($status === '' && strcasecmp((string) ($data['State'] ?? ''), 'OK') === 0) {
                $status = self::RETURN_OK;
            }
            $refnum = self::clean_refnum((string) ($data['RefNum'] ?? ''));
            $fields = [
                'statuscode' => $status,
                'rrn' => self::clean_number((string) ($data['RRN'] ?? '')),
                'traceno' => self::clean_number((string) ($data['TraceNo'] ?? '')),
                'cardpan' => self::clean_pan((string) ($data['SecurePan'] ?? '')),
            ];
            if ($status !== self::RETURN_OK || $refnum === null) {
                // A failure reported by the browser cannot be checked with SEP, so it only counts when the
                // payment token proves that it comes from this payment. Otherwise the payment stays open and
                // expires; anybody who knows an order number must not be able to make it fail.
                if ($tokenmatches) {
                    $fields['status'] = self::STATUS_FAILED;
                    $this->update($tx, $fields);
                }
                return $tx;
            }
            // A digital receipt can only pay for one purchase.
            $used = $DB->record_exists_select(
                'paygw_sep_tx',
                'refnum = :refnum AND id <> :id',
                ['refnum' => $refnum, 'id' => $tx->id]
            );
            if ($used) {
                return null;
            }
            // From here on SEP may hold the money. Until the order is delivered the transaction must be
            // reversible, also if this request is interrupted: the scheduled task resolves unknown transactions.
            $fields['refnum'] = $refnum;
            $fields['status'] = self::STATUS_UNKNOWN;
            $this->update($tx, $fields);

            $client = $this->get_client((string) $tx->terminalid);
            $outcome = $this->verify_sale($client, $tx);
            if ($outcome === self::STATUS_COMPLETED) {
                if (!$this->deliver($tx)) {
                    $this->reverse($client, $tx);
                }
            } else if ($outcome !== $tx->status) {
                $this->update($tx, ['status' => $outcome]);
            }
            return $tx;
        } finally {
            $lock->release();
        }
    }

    /**
     * Cleans up a transaction after the return from SEP: reverses uncertain sales and expires abandoned ones.
     * Used by the scheduled task and the transactions page.
     *
     * @param \stdClass $tx Transaction record
     * @param int|null $now Current time, null for now
     * @return \stdClass The updated transaction
     */
    public function process(\stdClass $tx, ?int $now = null): \stdClass {
        global $DB;
        $now = $now ?? time();

        $lock = $this->get_lock($tx->id);
        try {
            $tx = $DB->get_record('paygw_sep_tx', ['id' => $tx->id], '*', MUST_EXIST);
            switch ($tx->status) {
                case self::STATUS_UNKNOWN:
                    $this->resolve_unknown($this->get_client((string) $tx->terminalid), $tx, $now);
                    break;
                case self::STATUS_NEW:
                case self::STATUS_PENDING:
                    if ($tx->timecreated < $now - self::EXPIRE_AFTER) {
                        $this->update($tx, ['status' => self::STATUS_EXPIRED]);
                    }
                    break;
            }
            return $tx;
        } finally {
            $lock->release();
        }
    }

    /**
     * Verifies a sale, retrying until SEP gives a definite answer, and checks the confirmed details.
     *
     * When SEP confirms the sale but its details do not match the payment, the sale is reversed.
     *
     * @param client $client SEP client
     * @param \stdClass $tx Transaction (verifycode, affectiveamount and timeverified are updated)
     * @return string STATUS_COMPLETED (verified, to be delivered), STATUS_FAILED, STATUS_REVERSED or STATUS_UNKNOWN
     */
    protected function verify_sale(client $client, \stdClass $tx): string {
        $interrupted = false;
        for ($i = 0; $i < self::VERIFY_ATTEMPTS; $i++) {
            try {
                $answer = $client->verify((string) $tx->refnum);
            } catch (bank_exception $e) {
                $interrupted = true;
                continue;
            }
            $code = $answer['code'];
            $this->update($tx, ['verifycode' => $code]);
            // A repeated verify (2) only counts when this request may have verified the sale itself, in an
            // attempt whose answer was lost. Otherwise the receipt was verified elsewhere, for example by another
            // system using the same terminal, and must not deliver anything here.
            if ($code === '0' || ($code === '2' && $interrupted)) {
                if ($answer['detail'] === null) {
                    // Confirmed without details: the amount cannot be checked, so the scheduled task reverses
                    // the sale.
                    return self::STATUS_UNKNOWN;
                }
                $this->update($tx, [
                    'timeverified' => time(),
                    'affectiveamount' => self::clean_amount($answer['detail']['AffectiveAmount'] ?? null),
                ]);
                if (!$this->detail_matches($tx, $answer['detail'])) {
                    $this->reverse($client, $tx);
                    return $tx->status;
                }
                return self::STATUS_COMPLETED;
            }
            if ($code === '2') {
                // Verified before, but not by this payment: a payment that verified its receipt is never
                // pending again. The sale is not ours to deliver or to reverse.
                return self::STATUS_FAILED;
            }
            if ($code === '5') {
                return self::STATUS_REVERSED;
            }
            // Any other answer is definite: the sale was not verified, SEP returns the money by itself.
            return self::STATUS_FAILED;
        }
        return self::STATUS_UNKNOWN;
    }

    /**
     * Whether the sale confirmed by SEP is the one this transaction asked for.
     *
     * @param \stdClass $tx Transaction
     * @param array $detail TransactionDetail of the verify answer
     * @return bool
     */
    protected function detail_matches(\stdClass $tx, array $detail): bool {
        if (self::clean_amount($detail['OrginalAmount'] ?? null) !== (int) $tx->amount) {
            return false;
        }
        $terminal = (string) ($detail['TerminalNumber'] ?? '');
        if ($terminal !== '' && $terminal !== (string) $tx->terminalid) {
            return false;
        }
        $refnum = (string) ($detail['RefNum'] ?? '');
        return $refnum === '' || $refnum === (string) $tx->refnum;
    }

    /**
     * Records the payment in Moodle and delivers the order, all or nothing.
     *
     * @param \stdClass $tx Verified transaction (status and paymentid are updated on success)
     * @return bool Whether the order was delivered
     */
    protected function deliver(\stdClass $tx): bool {
        global $DB;

        $transaction = $DB->start_delegated_transaction();
        try {
            // The data of the user may have been deleted (privacy request) while they were paying.
            if ((int) $DB->get_field('paygw_sep_tx', 'userid', ['id' => $tx->id]) !== (int) $tx->userid || !$tx->userid) {
                throw new \moodle_exception('errordeliver', 'paygw_sep');
            }
            $paymentid = helper::save_payment(
                (int) $tx->accountid,
                $tx->component,
                $tx->paymentarea,
                (int) $tx->itemid,
                (int) $tx->userid,
                (float) $tx->amount,
                $tx->currency,
                self::GATEWAY
            );
            if (!helper::deliver_order($tx->component, $tx->paymentarea, (int) $tx->itemid, $paymentid, (int) $tx->userid)) {
                throw new \moodle_exception('errordeliver', 'paygw_sep');
            }
            $this->update($tx, ['status' => self::STATUS_COMPLETED, 'paymentid' => $paymentid], false);
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            try {
                $transaction->rollback($e);
            } catch (\Throwable $rethrown) {
                // Rollback always rethrows; the failure is handled by reversing the sale.
                debugging(
                    'paygw_sep: delivery failed for transaction ' . $tx->id . ': ' . $e->getMessage(),
                    DEBUG_DEVELOPER
                );
            }
            // Rolled back in the database: restore the in-memory copy.
            $tx->status = self::STATUS_UNKNOWN;
            $tx->paymentid = null;
            return false;
        }
        $this->trigger_event($tx, self::STATUS_UNKNOWN);
        return true;
    }

    /**
     * Reverses a verified sale that was not delivered.
     *
     * @param client $client SEP client
     * @param \stdClass $tx Transaction
     */
    protected function reverse(client $client, \stdClass $tx): void {
        try {
            $code = $client->reverse((string) $tx->refnum)['code'];
        } catch (bank_exception $e) {
            $this->update($tx, ['status' => self::STATUS_UNKNOWN]);
            return;
        }
        // 2 means the reversal was already requested.
        $status = ($code === '0' || $code === '2') ? self::STATUS_REVERSED : self::STATUS_UNKNOWN;
        $this->update($tx, ['status' => $status, 'verifycode' => $code]);
    }

    /**
     * Resolves a transaction whose result is uncertain: reverses it if SEP holds the money.
     *
     * @param client $client SEP client
     * @param \stdClass $tx Transaction in status unknown
     * @param int $now Current time
     */
    protected function resolve_unknown(client $client, \stdClass $tx, int $now): void {
        if (!empty($tx->timeverified)) {
            $this->reverse($client, $tx);
        } else {
            // SEP has no inquiry service: verifying again tells whether it holds the money.
            try {
                $code = $client->verify((string) $tx->refnum)['code'];
            } catch (bank_exception $e) {
                $code = null;
            }
            if ($code === '0' || $code === '2') {
                $this->update($tx, ['verifycode' => $code, 'timeverified' => time()]);
                $this->reverse($client, $tx);
            } else if ($code === '5') {
                $this->update($tx, ['status' => self::STATUS_REVERSED, 'verifycode' => $code]);
            } else if ($code !== null) {
                // Not verified: SEP returns unverified sales by itself.
                $this->update($tx, ['status' => self::STATUS_FAILED, 'verifycode' => $code]);
            }
        }
        if ($tx->status === self::STATUS_UNKNOWN && $tx->timecreated < $now - self::NOTIFY_UNKNOWN_AFTER) {
            $this->notify_managers($tx);
        }
    }

    /**
     * Tells the managers of transactions, once, that a transaction needs their attention.
     *
     * @param \stdClass $tx Transaction
     */
    protected function notify_managers(\stdClass $tx): void {
        if (!empty($tx->timenotified)) {
            return;
        }
        $context = \context_system::instance();
        $recipients = get_users_by_capability($context, 'paygw/sep:managetransactions', 'u.*') + get_admins();
        $url = new \moodle_url('/payment/gateway/sep/transactions.php', ['status' => $tx->status]);
        $a = (object) [
            'id' => $tx->id,
            'resnum' => $tx->resnum,
            'refnum' => $tx->refnum,
            'rrn' => $tx->rrn,
            'status' => get_string('status_' . $tx->status, 'paygw_sep'),
            'url' => $url->out(false),
        ];
        foreach ($recipients as $recipient) {
            $message = new \core\message\message();
            $message->courseid = SITEID;
            $message->component = 'paygw_sep';
            $message->name = 'transactionproblem';
            $message->userfrom = \core_user::get_noreply_user();
            $message->userto = $recipient;
            $message->subject = get_string('problem_subject', 'paygw_sep', $a);
            $message->fullmessage = get_string('problem_body', 'paygw_sep', $a);
            $message->fullmessageformat = FORMAT_PLAIN;
            $message->fullmessagehtml = '';
            $message->smallmessage = $message->subject;
            $message->notification = 1;
            $message->contexturl = $url->out(false);
            $message->contexturlname = get_string('transactions', 'paygw_sep');
            message_send($message);
        }
        $this->update($tx, ['timenotified' => time()]);
    }

    /**
     * Updates fields of a transaction in the database and in the given record.
     *
     * @param \stdClass $tx Transaction
     * @param array $fields Field => value
     * @param bool $event Whether to log a status change
     */
    protected function update(\stdClass $tx, array $fields, bool $event = true): void {
        global $DB;
        $oldstatus = $tx->status ?? null;
        $fields['timemodified'] = time();
        foreach ($fields as $name => $value) {
            $tx->$name = $value;
        }
        $DB->update_record('paygw_sep_tx', (object) (['id' => $tx->id] + $fields));
        if ($event && isset($fields['status']) && $fields['status'] !== $oldstatus) {
            $this->trigger_event($tx, (string) $oldstatus);
        }
    }

    /**
     * Logs a status change of a transaction.
     *
     * @param \stdClass $tx Transaction with its new status
     * @param string $oldstatus Previous status
     */
    protected function trigger_event(\stdClass $tx, string $oldstatus): void {
        event\transaction_status_changed::create([
            'context' => \context_system::instance(),
            'objectid' => $tx->id,
            'relateduserid' => $tx->userid,
            'other' => [
                'from' => $oldstatus,
                'to' => $tx->status,
                'rescode' => self::get_last_code($tx),
            ],
        ])->trigger();
    }

    /**
     * Gets an exclusive lock on a transaction.
     *
     * @param int $txid Transaction id
     * @return \core\lock\lock
     * @throws \moodle_exception When the lock cannot be obtained
     */
    protected function get_lock(int $txid): \core\lock\lock {
        $factory = \core\lock\lock_config::get_lock_factory('paygw_sep');
        $lock = $factory->get_lock('tx' . $txid, 30);
        if (!$lock) {
            throw new \moodle_exception('errorbusy', 'paygw_sep');
        }
        return $lock;
    }

    /**
     * Creates an order number (ResNum) that cannot be guessed and never repeats for a terminal, also after a
     * reinstall: the time, the end of the record id and random digits, 25 digits in all.
     *
     * @param int $id Transaction id
     * @param int $time Creation time
     * @return string
     */
    public static function generate_resnum(int $id, int $time): string {
        return $time . sprintf('%05d', $id % 100000) . sprintf('%010d', random_int(0, 9999999999));
    }

    /**
     * Converts a mobile number to the form used in the SEP documentation (9XXXXXXXXX).
     *
     * @param string $phone Phone number as entered by the user
     * @return string Normalised number, or '' if it is not an Iranian mobile number
     */
    public static function normalise_mobile(string $phone): string {
        $phone = strtr($phone, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        $digits = preg_replace('/\D/', '', $phone);
        if (preg_match('/^(?:0098|98|0)?(9\d{9})$/', $digits, $m)) {
            return $m[1];
        }
        return '';
    }

    /**
     * Keeps only digits and mask characters of a card number reported by SEP.
     *
     * @param string $pan Masked card number
     * @return string|null
     */
    public static function clean_pan(string $pan): ?string {
        $pan = substr(preg_replace('/[^0-9*]/', '', $pan), 0, 30);
        return $pan !== '' ? $pan : null;
    }

    /**
     * Checks a digital receipt (RefNum): letters, digits and + / = _ - only, at most 100 characters.
     *
     * @param string $refnum RefNum as posted
     * @return string|null The receipt, null if it is empty or not valid
     */
    public static function clean_refnum(string $refnum): ?string {
        $refnum = trim($refnum);
        return preg_match('#^[A-Za-z0-9+/=_\-]{1,100}$#', $refnum) ? $refnum : null;
    }

    /**
     * Keeps only the digits of a reference or tracking number, at most 30 of them.
     *
     * @param string $number Number as received
     * @return string|null
     */
    public static function clean_number(string $number): ?string {
        $number = substr(preg_replace('/\D/', '', $number), 0, 30);
        return $number !== '' ? $number : null;
    }

    /**
     * Reads an amount reported by SEP.
     *
     * @param mixed $value Amount as received
     * @return int|null
     */
    protected static function clean_amount($value): ?int {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return (int) $value;
        }
        if (is_float($value) && floor($value) == $value) {
            return (int) $value;
        }
        return null;
    }

    /**
     * Keeps a response code: an optional minus sign and at most 9 digits.
     *
     * @param string $code Response code as received
     * @return string
     */
    public static function clean_code(string $code): string {
        $code = trim($code);
        return preg_match('/^-?\d{1,9}$/', $code) ? (string) (int) $code : '';
    }

    /**
     * The last code SEP gave for a transaction (verify or reverse first).
     *
     * @param \stdClass $tx Transaction
     * @return string|null 'verify:<code>' or 'state:<code>', null if none
     */
    public static function get_last_code(\stdClass $tx): ?string {
        if ((string) ($tx->verifycode ?? '') !== '') {
            return 'verify:' . $tx->verifycode;
        }
        if ((string) ($tx->statuscode ?? '') !== '') {
            return 'state:' . $tx->statuscode;
        }
        return null;
    }

    /**
     * Human-readable text for the last answer of SEP about a transaction.
     *
     * @param \stdClass $tx Transaction
     * @return string
     */
    public static function get_result_text(\stdClass $tx): string {
        if ((string) ($tx->verifycode ?? '') !== '') {
            return self::get_code_text('verify', (string) $tx->verifycode);
        }
        return self::get_code_text('state', (string) ($tx->statuscode ?? ''));
    }

    /**
     * Human-readable text for a SEP code.
     *
     * @param string $kind 'state' (token error or return status) or 'verify' (verify or reverse result)
     * @param string $code Code
     * @return string
     */
    public static function get_code_text(string $kind, string $code): string {
        if ($code === '') {
            return get_string('rescode_none', 'paygw_sep');
        }
        $key = $kind . '_' . str_replace('-', 'm', $code);
        if (preg_match('/^-?\d+$/', $code) && get_string_manager()->string_exists($key, 'paygw_sep')) {
            return get_string($key, 'paygw_sep');
        }
        return get_string('rescode_other', 'paygw_sep', s($code));
    }
}
