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
 * Tests for the SEP client.
 *
 * @package    paygw_sep
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_sep\client
 */
final class client_test extends \advanced_testcase {
    public function test_decode(): void {
        $body = "\xEF\xBB\xBF{\"status\":1,\"token\":\"abc\"}";
        $this->assertSame(['status' => 1, 'token' => 'abc'], client::decode('token', $body));

        $this->expectException(bank_exception::class);
        client::decode('token', '<html>Service unavailable</html>');
    }

    /**
     * Payment page addresses in the X-IPG-Url header and whether they are accepted.
     *
     * @return array
     */
    public static function payment_url_provider(): array {
        return [
            ['https://sep.shaparak.ir/OnlinePG/OnlinePG', true],
            ['https://neo.sep.ir/OnlinePG/OnlinePG', true],
            ['https://shaparak.ir/pay', false],
            ['https://pec.shaparak.ir/pay', false],
            ['https://neo.sep.shaparak.ir/OnlinePG', true],
            ['http://sep.shaparak.ir/OnlinePG/OnlinePG', false],
            ['https://sep.shaparak.ir.evil.com/OnlinePG', false],
            ['https://evilshaparak.ir/OnlinePG', false],
            ['https://user@sep.shaparak.ir/OnlinePG', false],
            ['https://sep.shaparak.ir:8443/OnlinePG', false],
            ['javascript:alert(1)', false],
            ['', false],
            [null, false],
        ];
    }

    /**
     * Test which payment page addresses given by SEP are accepted.
     *
     * @dataProvider payment_url_provider
     * @param string|null $url Header value
     * @param bool $accepted Whether it is accepted
     */
    public function test_accept_payment_url(?string $url, bool $accepted): void {
        $this->assertSame($accepted ? $url : null, client::accept_payment_url($url));
    }

    public function test_default_addresses(): void {
        $this->resetAfterTest();
        $this->assertSame(client::DEFAULT_PAYMENT_URL, client::get_payment_url());
        set_config('paymenturl', 'https://pay.example.ir/OnlinePG', 'paygw_sep');
        $this->assertSame('https://pay.example.ir/OnlinePG', client::get_payment_url());
    }

    public function test_request_token_answers(): void {
        $client = new fake_client();
        $client->responses[client::OP_TOKEN] = [
            ['status' => 1, 'token' => '2c3c1fefac5a48geb9f9be7e445dd9b2'],
            ['status' => -1, 'errorCode' => '5', 'errorDesc' => 'Invalid parameters'],
            ['status' => 1, 'token' => 'bad token"'],
        ];

        $answer = $client->request_token(12000, '1001', 'https://moodle.example/callback.php', '9120000000');
        $this->assertSame('2c3c1fefac5a48geb9f9be7e445dd9b2', $answer['token']);
        $this->assertSame('https://sep.invalid/OnlinePG/OnlinePG', $answer['paymenturl']);
        $this->assertSame('9120000000', $client->calls[0][1]['CellNumber']);

        $answer = $client->request_token(12000, '1002', 'https://moodle.example/callback.php');
        $this->assertSame('', $answer['token']);
        $this->assertSame('5', $answer['errorcode']);

        $this->expectException(bank_exception::class);
        $client->request_token(12000, '1003', 'https://moodle.example/callback.php');
    }

    public function test_verify_answers(): void {
        $client = new fake_client();
        $client->responses[client::OP_VERIFY] = [
            fake_client::result(0),
            ['TransactionDetail' => null, 'PurchaseInfo' => null, 'ResultCode' => -106, 'Success' => false],
            ['Message' => 'An error has occurred.'],
        ];

        $answer = $client->verify('ref');
        $this->assertSame('0', $answer['code']);
        $this->assertSame(250000, $answer['detail']['OrginalAmount']);

        $answer = $client->verify('ref');
        $this->assertSame('-106', $answer['code']);
        $this->assertNull($answer['detail']);

        $this->expectException(bank_exception::class);
        $client->verify('ref');
    }
}
