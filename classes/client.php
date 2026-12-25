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
 * Client for the SEP (Saman Electronic Payment) internet payment gateway.
 *
 * SEP offers JSON services over HTTPS: a token service, and verify and reverse services for the digital
 * receipt (RefNum) of a sale. Requests are sent with Moodle's curl class, so Moodle's proxy settings apply.
 * SEP identifies the merchant by its terminal number and the registered IP address of the server.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string Default address of the token service, which is also the payment page. */
    public const DEFAULT_PAYMENT_URL = 'https://sep.shaparak.ir/OnlinePG/OnlinePG';

    /** @var string Default base address of the verify and reverse services. */
    public const DEFAULT_VERIFY_URL = 'https://sep.shaparak.ir/verifyTxnRandomSessionkey/ipg';

    /** @var string Token service operation. */
    public const OP_TOKEN = 'token';

    /** @var string Verify operation. */
    public const OP_VERIFY = 'VerifyTransaction';

    /** @var string Reverse operation. */
    public const OP_REVERSE = 'ReverseTransaction';

    /** @var string Merchant terminal number. */
    protected string $terminalid;

    /** @var string Address of the token service and payment page. */
    protected string $paymenturl;

    /** @var string Base address of the verify and reverse services. */
    protected string $verifyurl;

    /**
     * Constructor.
     *
     * @param string $terminalid Merchant terminal number
     * @param string|null $paymenturl Token service address, null for the configured or default one
     * @param string|null $verifyurl Verify service base address, null for the configured or default one
     */
    public function __construct(string $terminalid, ?string $paymenturl = null, ?string $verifyurl = null) {
        $this->terminalid = $terminalid;
        $this->paymenturl = $paymenturl ?? self::get_payment_url();
        if ($verifyurl === null) {
            $verifyurl = (string) get_config('paygw_sep', 'verifyurl');
        }
        $this->verifyurl = rtrim($verifyurl !== '' ? $verifyurl : self::DEFAULT_VERIFY_URL, '/');
    }

    /**
     * Address of the token service and of the payment page the browser is sent to.
     *
     * @return string
     */
    public static function get_payment_url(): string {
        $url = (string) get_config('paygw_sep', 'paymenturl');
        return $url !== '' ? $url : self::DEFAULT_PAYMENT_URL;
    }

    /**
     * Requests a payment token.
     *
     * @param int $amount Amount in Rial
     * @param string $resnum Unique order number
     * @param string $redirecturl Address SEP posts the result to
     * @param string $cellnumber Optional payer mobile number (9XXXXXXXXX)
     * @return array ['token' => string, 'errorcode' => string, 'paymenturl' => string]; token is empty
     *     when SEP refused the request, paymenturl is where the browser must post the token
     * @throws bank_exception When SEP cannot be reached or the answer cannot be read
     */
    public function request_token(int $amount, string $resnum, string $redirecturl, string $cellnumber = ''): array {
        $payload = [
            'action' => 'token',
            'TerminalId' => $this->terminalid,
            'Amount' => $amount,
            'ResNum' => $resnum,
            'RedirectUrl' => $redirecturl,
        ];
        if ($cellnumber !== '') {
            $payload['CellNumber'] = $cellnumber;
        }
        [$data, $headers] = $this->call(self::OP_TOKEN, $payload);

        $status = (string) ($data['status'] ?? '');
        if ($status === '1') {
            $token = trim((string) ($data['token'] ?? ''));
            if ($token === '' || !preg_match('/^[A-Za-z0-9_\-]{1,100}$/', $token)) {
                throw new bank_exception('errorbankresponse', 'paygw_sep', '', null, 'token: missing or invalid token');
            }
            $paymenturl = self::accept_payment_url(self::get_header($headers, 'X-IPG-Url')) ?? $this->paymenturl;
            return ['token' => $token, 'errorcode' => '', 'paymenturl' => $paymenturl];
        }
        if ($status === '-1') {
            $code = processor::clean_code((string) ($data['errorCode'] ?? ''));
            return ['token' => '', 'errorcode' => $code, 'paymenturl' => ''];
        }
        throw new bank_exception('errorbankresponse', 'paygw_sep', '', null, 'token: unexpected answer');
    }

    /**
     * Verifies a sale.
     *
     * @param string $refnum Digital receipt of the sale
     * @return array ['code' => string result code, 'detail' => array|null transaction detail]
     * @throws bank_exception
     */
    public function verify(string $refnum): array {
        return $this->result_call(self::OP_VERIFY, $refnum);
    }

    /**
     * Reverses a verified sale (allowed by SEP up to 50 minutes after the sale).
     *
     * @param string $refnum Digital receipt of the sale
     * @return array ['code' => string result code, 'detail' => array|null transaction detail]
     * @throws bank_exception
     */
    public function reverse(string $refnum): array {
        return $this->result_call(self::OP_REVERSE, $refnum);
    }

    /**
     * Calls verify or reverse and reads the answer.
     *
     * @param string $operation OP_VERIFY or OP_REVERSE
     * @param string $refnum Digital receipt of the sale
     * @return array ['code' => string, 'detail' => array|null]
     * @throws bank_exception
     */
    protected function result_call(string $operation, string $refnum): array {
        [$data] = $this->call($operation, [
            'RefNum' => $refnum,
            'TerminalNumber' => (int) $this->terminalid,
        ]);
        if (!array_key_exists('ResultCode', $data) || !is_numeric($data['ResultCode'])) {
            throw new bank_exception('errorbankresponse', 'paygw_sep', '', null, $operation . ': no result code');
        }
        $detail = $data['TransactionDetail'] ?? null;
        return [
            'code' => (string) (int) $data['ResultCode'],
            'detail' => is_array($detail) ? $detail : null,
        ];
    }

    /**
     * Accepts a payment page address given by SEP in a response header, if it is a SEP https address.
     *
     * @param string|null $url Address from the header
     * @return string|null The address, or null if it is missing or not acceptable
     */
    public static function accept_payment_url(?string $url): ?string {
        $url = trim((string) $url);
        if ($url === '' || clean_param($url, PARAM_URL) !== $url) {
            return null;
        }
        $parts = parse_url($url);
        if (
            !$parts || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
                || isset($parts['user']) || isset($parts['port'])
        ) {
            return null;
        }
        $host = strtolower($parts['host']);
        // Only SEP's own hosts: shaparak.ir also hosts the gateways of other payment companies.
        foreach (['sep.shaparak.ir', 'sep.ir'] as $domain) {
            if ($host === $domain || substr($host, -strlen('.' . $domain)) === '.' . $domain) {
                return $url;
            }
        }
        return null;
    }

    /**
     * Finds a response header, ignoring case.
     *
     * @param array $headers Header name => value
     * @param string $name Header name
     * @return string|null
     */
    protected static function get_header(array $headers, string $name): ?string {
        foreach ($headers as $key => $value) {
            if (is_string($key) && strcasecmp(trim($key), $name) === 0) {
                return is_array($value) ? (string) reset($value) : (string) $value;
            }
        }
        return null;
    }

    /**
     * Decodes a JSON answer of SEP.
     *
     * @param string $operation Operation name, for error messages
     * @param string $body Response body
     * @return array
     * @throws bank_exception When the body is not a JSON object
     */
    public static function decode(string $operation, string $body): array {
        // Strip a UTF-8 byte order mark, which some .NET services send.
        $body = preg_replace('/^\xEF\xBB\xBF/', '', trim($body));
        $data = json_decode($body, true);
        if (!is_array($data)) {
            throw new bank_exception('errorbankresponse', 'paygw_sep', '', null, $operation . ': invalid JSON');
        }
        return $data;
    }

    /**
     * Sends a JSON request to SEP.
     *
     * @param string $operation OP_TOKEN, OP_VERIFY or OP_REVERSE
     * @param array $payload Request data
     * @return array [array $data decoded answer, array $headers response headers]
     * @throws bank_exception
     */
    protected function call(string $operation, array $payload): array {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');

        $url = $operation === self::OP_TOKEN ? $this->paymenturl : $this->verifyurl . '/' . $operation;
        $curl = new \curl();
        $curl->setHeader([
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        // Verify and reverse are retried; keep each call short so the payer's return request finishes in time.
        $timeouts = $operation === self::OP_TOKEN
            ? ['CURLOPT_CONNECTTIMEOUT' => 10, 'CURLOPT_TIMEOUT' => 30]
            : ['CURLOPT_CONNECTTIMEOUT' => 5, 'CURLOPT_TIMEOUT' => 15];
        $body = $curl->post($url, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $timeouts);
        $info = $curl->get_info();
        if ($curl->get_errno() || !is_string($body)) {
            throw new bank_exception('errorbankconnection', 'paygw_sep', '', null, $operation . ': ' . $curl->error);
        }
        $httpcode = (int) ($info['http_code'] ?? 0);
        if ($httpcode !== 200) {
            throw new bank_exception('errorbankconnection', 'paygw_sep', '', null, $operation . ': HTTP ' . $httpcode);
        }
        $headers = $curl->getResponse();
        return [self::decode($operation, $body), is_array($headers) ? $headers : []];
    }
}
