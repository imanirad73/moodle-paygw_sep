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

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/fake_client.php');

/**
 * Tests for the payment processor.
 *
 * @package    paygw_sep
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_sep\processor
 */
final class processor_test extends \advanced_testcase {
    /** @var string Digital receipt used in the tests. */
    protected const REFNUM = 'GmshtyjwKSsfep3pACMYisR1YsCFXdev8bpK9k365g';

    /** @var fake_client Scripted SEP. */
    protected fake_client $bank;

    /** @var processor Processor using the scripted SEP. */
    protected processor $processor;

    /** @var \stdClass Course with a fee enrolment. */
    protected \stdClass $course;

    /** @var int Fee enrolment instance id. */
    protected int $instanceid;

    /** @var \stdClass Paying user. */
    protected \stdClass $user;

    /**
     * Creates a course sold for 250,000 IRR through a payment account with SEP.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        // Delivery runs in a delegated transaction that must really roll back when it fails.
        $this->preventResetByRollback();

        \core\plugininfo\paygw::enable_plugin('sep', 1);
        set_config('enrol_plugins_enabled', 'manual,fee');

        /** @var \core_payment_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $generator->create_payment_account(['gateways' => 'sep']);
        $gateway = $account->get_gateways()['sep'];
        $gateway->set('config', json_encode(['terminalid' => '1234567', 'sendmobile' => 0]));
        $gateway->save();

        $this->course = $this->getDataGenerator()->create_course();
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        $this->instanceid = enrol_get_plugin('fee')->add_instance($this->course, [
            'customint1' => $account->get('id'),
            'cost' => 250000,
            'currency' => 'IRR',
            'roleid' => $studentrole,
        ]);
        $this->user = $this->getDataGenerator()->create_user(['phone2' => '0912 345 6789']);

        $this->bank = new fake_client();
        $this->processor = new processor(fn() => $this->bank);
    }

    /**
     * Starts a payment that SEP accepts.
     *
     * @return \stdClass Transaction
     */
    protected function start_payment(): \stdClass {
        $this->bank->responses[client::OP_TOKEN] = [['status' => 1, 'token' => '2c3c1fefac5a48geb9f9be7e445dd9b2']];
        return $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);
    }

    /**
     * Data SEP posts to the return page for a transaction.
     *
     * @param \stdClass $tx Transaction
     * @param string $status Status code
     * @return array
     */
    protected function callback_data(\stdClass $tx, string $status = '2'): array {
        return [
            'ResNum' => (string) $tx->resnum,
            'RefNum' => $status === '2' ? self::REFNUM : '',
            'Token' => (string) $tx->token,
            'State' => $status === '2' ? 'OK' : 'CanceledByUser',
            'Status' => $status,
            'TerminalId' => '1234567',
            'MID' => '1234567',
            'RRN' => '14226761817',
            'TraceNo' => '100428',
            'SecurePan' => '621986******8080',
        ];
    }

    /**
     * Whether the user is enrolled in the course.
     *
     * @return bool
     */
    protected function is_enrolled(): bool {
        return is_enrolled(\context_course::instance($this->course->id), $this->user);
    }

    /**
     * Runs the scheduled task with the scripted SEP.
     */
    protected function run_task(): void {
        $task = new task\process_transactions();
        $task->set_processor($this->processor);
        $task->execute();
    }

    public function test_start_requests_token(): void {
        $tx = $this->start_payment();

        $this->assertSame(processor::STATUS_PENDING, $tx->status);
        $this->assertSame('2c3c1fefac5a48geb9f9be7e445dd9b2', $tx->token);
        $this->assertSame('https://sep.invalid/OnlinePG/OnlinePG', $tx->paymenturl);
        $this->assertEquals(250000, $tx->amount);
        $this->assertSame('IRR', $tx->currency);
        $this->assertSame('1234567', $tx->terminalid);
        $this->assertMatchesRegularExpression('/^\d{25}$/', $tx->resnum);
        $this->assertGreaterThanOrEqual(time() - 60, (int) substr($tx->resnum, 0, 10));

        [$operation, $payload] = $this->bank->calls[0];
        $this->assertSame(client::OP_TOKEN, $operation);
        $this->assertSame('token', $payload['action']);
        $this->assertSame('1234567', $payload['TerminalId']);
        $this->assertSame(250000, $payload['Amount']);
        $this->assertSame($tx->resnum, $payload['ResNum']);
        $this->assertStringEndsWith('/payment/gateway/sep/callback.php', $payload['RedirectUrl']);
        $this->assertArrayNotHasKey('CellNumber', $payload);
    }

    public function test_start_adds_surcharge_and_mobile(): void {
        global $DB;
        set_config('surcharge', 10, 'paygw_sep');
        $gatewayrecord = $DB->get_record('payment_gateways', ['gateway' => 'sep']);
        $config = json_decode($gatewayrecord->config, true);
        $config['sendmobile'] = 1;
        $DB->set_field('payment_gateways', 'config', json_encode($config), ['id' => $gatewayrecord->id]);

        $tx = $this->start_payment();

        $this->assertEquals(275000, $tx->amount);
        $this->assertSame('9123456789', $this->bank->calls[0][1]['CellNumber']);
    }

    public function test_start_uses_payment_page_given_by_sep(): void {
        $this->bank->responses[client::OP_TOKEN] = [[
            'data' => ['status' => 1, 'token' => 'abc123'],
            'headers' => ['x-ipg-url' => 'https://neo.sep.shaparak.ir/OnlinePG/OnlinePG'],
        ]];
        $tx = $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);
        $this->assertSame('https://neo.sep.shaparak.ir/OnlinePG/OnlinePG', $tx->paymenturl);

        $this->bank->responses[client::OP_TOKEN] = [[
            'data' => ['status' => 1, 'token' => 'abc124'],
            'headers' => ['X-IPG-Url' => 'https://evil.example.com/OnlinePG'],
        ]];
        $tx = $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);
        $this->assertSame('https://sep.invalid/OnlinePG/OnlinePG', $tx->paymenturl);
    }

    public function test_start_refused_by_sep(): void {
        $this->bank->responses[client::OP_TOKEN] = [['status' => -1, 'errorCode' => '8', 'errorDesc' => 'IP']];
        $tx = $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);

        $this->assertSame(processor::STATUS_FAILED, $tx->status);
        $this->assertSame('8', $tx->statuscode);
        $this->assertSame(get_string('state_8', 'paygw_sep'), processor::get_result_text($tx));
    }

    public function test_start_sep_unreachable(): void {
        $this->bank->responses[client::OP_TOKEN] = [new bank_exception('errorbankconnection', 'paygw_sep')];
        $tx = $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);

        $this->assertSame(processor::STATUS_FAILED, $tx->status);
    }

    public function test_start_rejects_other_currency(): void {
        global $DB;
        $DB->set_field('enrol', 'currency', 'EUR', ['id' => $this->instanceid]);

        $this->expectException(\moodle_exception::class);
        $this->processor->start('enrol_fee', 'fee', $this->instanceid, (int) $this->user->id);
    }

    public function test_start_is_rate_limited(): void {
        for ($i = 0; $i < processor::RATE_LIMIT; $i++) {
            $this->start_payment();
        }
        $this->expectException(\moodle_exception::class);
        $this->start_payment();
    }

    public function test_callback_success_delivers(): void {
        global $DB;
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_COMPLETED, $result->status);
        $this->assertSame([client::OP_TOKEN, client::OP_VERIFY], $this->bank->get_called_methods());
        $this->assertSame(['RefNum' => self::REFNUM, 'TerminalNumber' => 1234567], $this->bank->calls[1][1]);
        $this->assertTrue($this->is_enrolled());
        $payment = $DB->get_record('payments', ['id' => $result->paymentid], '*', MUST_EXIST);
        $this->assertEquals(250000, $payment->amount);
        $this->assertSame('sep', $payment->gateway);
        $this->assertEquals($this->user->id, $payment->userid);
        $stored = $DB->get_record('paygw_sep_tx', ['id' => $tx->id]);
        $this->assertSame(processor::STATUS_COMPLETED, $stored->status);
        $this->assertSame(self::REFNUM, $stored->refnum);
        $this->assertSame('14226761817', $stored->rrn);
        $this->assertSame('100428', $stored->traceno);
        $this->assertSame('621986******8080', $stored->cardpan);
        $this->assertEquals(250000, $stored->affectiveamount);
        $this->assertSame('0', $stored->verifycode);
        $this->assertNotEmpty($stored->timeverified);
    }

    public function test_callback_without_token_and_status_uses_state(): void {
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $data = $this->callback_data($tx);
        unset($data['Token'], $data['Status']);

        $result = $this->processor->handle_callback($data);

        $this->assertSame(processor::STATUS_COMPLETED, $result->status);
    }

    public function test_callback_is_idempotent(): void {
        global $DB;
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $data = $this->callback_data($tx);

        $this->processor->handle_callback($data);
        $again = $this->processor->handle_callback($data);

        $this->assertSame(processor::STATUS_COMPLETED, $again->status);
        $this->assertCount(2, $this->bank->calls);
        $this->assertSame(1, $DB->count_records('payments'));
    }

    public function test_callback_not_matching_is_ignored(): void {
        global $DB;
        $tx = $this->start_payment();

        $data = $this->callback_data($tx);
        $data['Token'] = 'othertoken';
        $this->assertNull($this->processor->handle_callback($data));
        $data = $this->callback_data($tx);
        $data['TerminalId'] = '7654321';
        $this->assertNull($this->processor->handle_callback($data));
        $data = $this->callback_data($tx);
        $data['ResNum'] = '1';
        $this->assertNull($this->processor->handle_callback($data));
        $this->assertNull($this->processor->handle_callback([]));

        $this->assertSame([client::OP_TOKEN], $this->bank->get_called_methods());
        $this->assertSame(processor::STATUS_PENDING, $DB->get_field('paygw_sep_tx', 'status', ['id' => $tx->id]));
    }

    public function test_receipt_cannot_pay_twice(): void {
        global $DB;
        $first = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $this->processor->handle_callback($this->callback_data($first));

        // The same digital receipt is posted for another payment of the same user.
        $second = $this->start_payment();
        $this->assertNull($this->processor->handle_callback($this->callback_data($second)));

        $this->assertSame([client::OP_TOKEN, client::OP_VERIFY, client::OP_TOKEN], $this->bank->get_called_methods());
        $this->assertSame(processor::STATUS_PENDING, $DB->get_field('paygw_sep_tx', 'status', ['id' => $second->id]));
        $this->assertSame(1, $DB->count_records('payments'));
    }

    public function test_callback_cancelled_by_user(): void {
        $tx = $this->start_payment();

        $result = $this->processor->handle_callback($this->callback_data($tx, '1'));

        $this->assertSame(processor::STATUS_FAILED, $result->status);
        $this->assertSame('1', $result->statuscode);
        $this->assertSame(get_string('state_1', 'paygw_sep'), processor::get_result_text($result));
        $this->assertSame([client::OP_TOKEN], $this->bank->get_called_methods());
        $this->assertFalse($this->is_enrolled());
    }

    public function test_failure_without_token_is_ignored(): void {
        global $DB;
        $tx = $this->start_payment();

        // Anybody can post a failure for a known order number; without the token it changes nothing.
        $result = $this->processor->handle_callback(['ResNum' => $tx->resnum, 'Status' => '1']);
        $this->assertSame(processor::STATUS_PENDING, $result->status);
        $data = $this->callback_data($tx);
        unset($data['Token']);
        $data['RefNum'] = 'bad"receipt';
        $this->processor->handle_callback($data);

        $this->assertSame(processor::STATUS_PENDING, $DB->get_field('paygw_sep_tx', 'status', ['id' => $tx->id]));
        $this->assertSame([client::OP_TOKEN], $this->bank->get_called_methods());
    }

    public function test_order_numbers_cannot_be_guessed(): void {
        $first = $this->start_payment();
        $second = $this->start_payment();
        $this->assertNotSame(substr($first->resnum, 15), substr($second->resnum, 15));
        $this->assertNotSame($first->resnum, $second->resnum);
    }

    public function test_receipt_verified_elsewhere_is_not_delivered(): void {
        global $DB;
        $tx = $this->start_payment();
        // SEP says the receipt was already verified, with details matching this payment.
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(2)];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_FAILED, $result->status);
        $this->assertSame([client::OP_TOKEN, client::OP_VERIFY], $this->bank->get_called_methods());
        $this->assertFalse($this->is_enrolled());
        $this->assertSame(0, $DB->count_records('payments'));
    }

    public function test_repeated_verify_after_lost_answer_is_delivered(): void {
        $tx = $this->start_payment();
        $timeout = new bank_exception('errorbankconnection', 'paygw_sep');
        $this->bank->responses[client::OP_VERIFY] = [$timeout, fake_client::result(2)];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_COMPLETED, $result->status);
        $this->assertTrue($this->is_enrolled());
    }

    public function test_callback_ok_without_receipt_fails(): void {
        $tx = $this->start_payment();
        $data = $this->callback_data($tx);
        $data['RefNum'] = '';

        $result = $this->processor->handle_callback($data);

        $this->assertSame(processor::STATUS_FAILED, $result->status);
        $this->assertSame([client::OP_TOKEN], $this->bank->get_called_methods());
    }

    public function test_callback_verify_retried(): void {
        $tx = $this->start_payment();
        $timeout = new bank_exception('errorbankconnection', 'paygw_sep');
        $this->bank->responses[client::OP_VERIFY] = [$timeout, $timeout, fake_client::result(0)];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_COMPLETED, $result->status);
        $this->assertTrue($this->is_enrolled());
    }

    public function test_callback_verify_refused(): void {
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(-6, null)];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_FAILED, $result->status);
        $this->assertSame('-6', $result->verifycode);
        $this->assertSame(get_string('verify_m6', 'paygw_sep'), processor::get_result_text($result));
        $this->assertFalse($this->is_enrolled());
    }

    public function test_callback_already_reversed(): void {
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(5, null)];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_REVERSED, $result->status);
        $this->assertFalse($this->is_enrolled());
    }

    public function test_wrong_amount_is_reversed(): void {
        global $DB;
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0, 1000)];
        $this->bank->responses[client::OP_REVERSE] = [fake_client::result(0)];

        $result = $this->processor->handle_callback($this->callback_data($tx));

        $this->assertSame(processor::STATUS_REVERSED, $result->status);
        $this->assertSame([client::OP_TOKEN, client::OP_VERIFY, client::OP_REVERSE], $this->bank->get_called_methods());
        $this->assertFalse($this->is_enrolled());
        $this->assertSame(0, $DB->count_records('payments'));
    }

    public function test_wrong_terminal_or_receipt_in_detail_is_reversed(): void {
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0, 250000, self::REFNUM, 999)];
        $this->bank->responses[client::OP_REVERSE] = [fake_client::result(0)];
        $this->assertSame(processor::STATUS_REVERSED, $this->processor->handle_callback($this->callback_data($tx))->status);

        $tx = $this->start_payment();
        $data = $this->callback_data($tx);
        $data['RefNum'] = 'OtherReceipt123';
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $this->bank->responses[client::OP_REVERSE] = [fake_client::result(0)];
        $this->assertSame(processor::STATUS_REVERSED, $this->processor->handle_callback($data)->status);
        $this->assertFalse($this->is_enrolled());
    }

    public function test_payment_of_deleted_user_data_is_reversed(): void {
        global $DB;
        $tx = $this->start_payment();
        // A privacy request anonymised the transaction while the user was at SEP.
        $DB->set_field('paygw_sep_tx', 'userid', 0, ['id' => $tx->id]);
        $DB->set_field('paygw_sep_tx', 'status', processor::STATUS_PENDING, ['id' => $tx->id]);
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $this->bank->responses[client::OP_REVERSE] = [fake_client::result(0)];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertDebuggingCalled();

        $this->assertSame(processor::STATUS_REVERSED, $result->status);
        $this->assertSame(0, $DB->count_records('payments'));
    }

    public function test_delivery_failure_reverses_payment(): void {
        global $DB;
        $tx = $this->start_payment();
        // The enrolment method disappears while the user is at SEP.
        $DB->delete_records('enrol', ['id' => $this->instanceid]);
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $this->bank->responses[client::OP_REVERSE] = [fake_client::result(0)];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertDebuggingCalled();

        $this->assertSame(processor::STATUS_REVERSED, $result->status);
        $this->assertSame([client::OP_TOKEN, client::OP_VERIFY, client::OP_REVERSE], $this->bank->get_called_methods());
        $this->assertSame(['RefNum' => self::REFNUM, 'TerminalNumber' => 1234567], $this->bank->calls[2][1]);
        $this->assertSame(0, $DB->count_records('payments'));
        $this->assertNull($DB->get_field('paygw_sep_tx', 'paymentid', ['id' => $tx->id]));
    }

    public function test_unknown_result_is_reversed_by_task(): void {
        global $DB;
        $tx = $this->start_payment();
        $timeout = new bank_exception('errorbankconnection', 'paygw_sep');
        $this->bank->responses[client::OP_VERIFY] = [$timeout, $timeout, $timeout, fake_client::result(2, null)];
        $this->bank->responses[client::OP_REVERSE] = [fake_client::result(0)];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $this->assertFalse($this->is_enrolled());

        $this->expectOutputRegex('/unknown -> reversed/');
        $this->run_task();
        $this->assertSame(processor::STATUS_REVERSED, $DB->get_field('paygw_sep_tx', 'status', ['id' => $tx->id]));
        $this->assertNotEmpty($DB->get_field('paygw_sep_tx', 'timeverified', ['id' => $tx->id]));
    }

    public function test_verified_without_detail_is_reversed_by_task(): void {
        $tx = $this->start_payment();
        $timeout = new bank_exception('errorbankconnection', 'paygw_sep');
        $this->bank->responses[client::OP_VERIFY] = [$timeout, fake_client::result(2, null), fake_client::result(2, null)];
        $this->bank->responses[client::OP_REVERSE] = [fake_client::result(2, null)];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);

        $result = $this->processor->process($result);
        $this->assertSame(processor::STATUS_REVERSED, $result->status);
        $this->assertFalse($this->is_enrolled());
    }

    public function test_unknown_not_verified_becomes_failed(): void {
        global $DB;
        $tx = $this->start_payment();
        // The request died after SEP reported the payment but before verification.
        $DB->update_record('paygw_sep_tx', (object) ['id' => $tx->id, 'status' => processor::STATUS_UNKNOWN,
            'refnum' => self::REFNUM]);
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(-2, null)];

        $result = $this->processor->process($tx);

        $this->assertSame(processor::STATUS_FAILED, $result->status);
        $this->assertSame([client::OP_TOKEN, client::OP_VERIFY], $this->bank->get_called_methods());
    }

    public function test_unknown_already_reversed(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->update_record('paygw_sep_tx', (object) ['id' => $tx->id, 'status' => processor::STATUS_UNKNOWN,
            'refnum' => self::REFNUM]);
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(5, null)];

        $this->assertSame(processor::STATUS_REVERSED, $this->processor->process($tx)->status);
    }

    public function test_failed_reversal_is_retried_and_reported(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->delete_records('enrol', ['id' => $this->instanceid]);
        $timeout = new bank_exception('errorbankconnection', 'paygw_sep');
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $this->bank->responses[client::OP_REVERSE] = [$timeout, fake_client::result(-106, null), fake_client::result(-106, null)];

        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertDebuggingCalled();
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $this->assertNotEmpty($result->timeverified);

        $sink = $this->redirectMessages();
        $result = $this->processor->process($result, time() + processor::NOTIFY_UNKNOWN_AFTER + 1);
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame('transactionproblem', $messages[0]->eventtype);
        $this->assertStringContainsString((string) $tx->resnum, $messages[0]->fullmessage);
        $this->assertStringContainsString(self::REFNUM, $messages[0]->fullmessage);

        // Managers are told once; the reversal is still retried.
        $sink->clear();
        $result = $this->processor->process($result, time() + 2 * processor::NOTIFY_UNKNOWN_AFTER);
        $this->assertSame(processor::STATUS_UNKNOWN, $result->status);
        $this->assertSame(0, $sink->count());
        $this->assertSame(
            [client::OP_TOKEN, client::OP_VERIFY, client::OP_REVERSE, client::OP_REVERSE, client::OP_REVERSE],
            $this->bank->get_called_methods()
        );
    }

    public function test_task_stops_resolving_old_sales(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->update_record('paygw_sep_tx', (object) ['id' => $tx->id, 'status' => processor::STATUS_UNKNOWN,
            'refnum' => self::REFNUM, 'timecreated' => time() - processor::STOP_RESOLVING_AFTER - 1]);

        $this->run_task();

        $this->assertSame([client::OP_TOKEN], $this->bank->get_called_methods());
    }

    public function test_abandoned_payment_expires(): void {
        global $DB;
        $tx = $this->start_payment();
        $DB->set_field('paygw_sep_tx', 'timecreated', time() - processor::EXPIRE_AFTER - 1, ['id' => $tx->id]);
        $fresh = $this->start_payment();

        $this->expectOutputRegex('/pending -> expired/');
        $this->run_task();

        $this->assertSame(processor::STATUS_EXPIRED, $DB->get_field('paygw_sep_tx', 'status', ['id' => $tx->id]));
        $this->assertSame(processor::STATUS_PENDING, $DB->get_field('paygw_sep_tx', 'status', ['id' => $fresh->id]));

        // A late answer from SEP for the expired payment is not processed.
        $result = $this->processor->handle_callback($this->callback_data($tx));
        $this->assertSame(processor::STATUS_EXPIRED, $result->status);
    }

    public function test_status_changes_are_logged(): void {
        $sink = $this->redirectEvents();
        $tx = $this->start_payment();
        $this->bank->responses[client::OP_VERIFY] = [fake_client::result(0)];
        $this->processor->handle_callback($this->callback_data($tx));

        $changes = [];
        foreach ($sink->get_events() as $event) {
            if ($event instanceof event\transaction_status_changed) {
                $this->assertEquals($this->user->id, $event->relateduserid);
                $changes[] = $event->other['from'] . '>' . $event->other['to'];
            }
        }
        $this->assertSame(['new>pending', 'pending>unknown', 'unknown>completed'], $changes);
    }

    /**
     * Mobile numbers and their normalised form.
     *
     * @return array
     */
    public static function mobile_provider(): array {
        return [
            ['09123456789', '9123456789'],
            ['+98 912 345 6789', '9123456789'],
            ['00989123456789', '9123456789'],
            ['9123456789', '9123456789'],
            ['۰۹۱۲۳۴۵۶۷۸۹', '9123456789'],
            ['02112345678', ''],
            ['+1 202 555 0100', ''],
            ['', ''],
        ];
    }

    /**
     * Test mobile number normalisation.
     *
     * @dataProvider mobile_provider
     * @param string $phone Input
     * @param string $expected Normalised number
     */
    public function test_normalise_mobile(string $phone, string $expected): void {
        $this->assertSame($expected, processor::normalise_mobile($phone));
    }

    public function test_code_texts(): void {
        $this->assertSame(get_string('state_1', 'paygw_sep'), processor::get_code_text('state', '1'));
        $this->assertSame(get_string('verify_m106', 'paygw_sep'), processor::get_code_text('verify', '-106'));
        $this->assertSame(get_string('rescode_none', 'paygw_sep'), processor::get_code_text('state', ''));
        $this->assertSame(get_string('rescode_other', 'paygw_sep', '7777'), processor::get_code_text('verify', '7777'));
    }

    public function test_cleaning(): void {
        $this->assertSame('621986******8080', processor::clean_pan('621986******8080<script>'));
        $this->assertNull(processor::clean_pan(''));
        $this->assertSame(self::REFNUM, processor::clean_refnum(' ' . self::REFNUM . ' '));
        $this->assertSame('jJnBmy/IojtTemplUH5ke9ULCGtDtb', processor::clean_refnum('jJnBmy/IojtTemplUH5ke9ULCGtDtb'));
        $this->assertNull(processor::clean_refnum('abc"><script>'));
        $this->assertNull(processor::clean_refnum(''));
        $this->assertSame('-106', processor::clean_code(' -106 '));
        $this->assertSame('', processor::clean_code('1; DROP'));
        $this->assertSame('100428', processor::clean_number('1004-28'));
        $this->assertNull(processor::clean_number('abc'));
    }
}
