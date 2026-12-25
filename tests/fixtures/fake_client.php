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
 * SEP client that answers from a script instead of calling SEP.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class fake_client extends client {
    /** @var array Operation => list of answers, used in order: decoded JSON array, [array, headers] or \Throwable. */
    public array $responses = [];

    /** @var array List of [operation, payload] of every call. */
    public array $calls = [];

    /**
     * Constructor.
     *
     * @param string $terminalid Terminal number
     */
    public function __construct(string $terminalid = '1234567') {
        parent::__construct($terminalid, 'https://sep.invalid/OnlinePG/OnlinePG', 'https://sep.invalid/verify');
    }

    /**
     * Returns the next scripted answer of an operation.
     *
     * @param string $operation Operation
     * @param array $payload Request data
     * @return array [array $data, array $headers]
     */
    protected function call(string $operation, array $payload): array {
        $this->calls[] = [$operation, $payload];
        if (empty($this->responses[$operation])) {
            throw new \coding_exception('Unexpected call to ' . $operation);
        }
        $answer = array_shift($this->responses[$operation]);
        if ($answer instanceof \Throwable) {
            throw $answer;
        }
        if (isset($answer['headers'])) {
            return [$answer['data'], $answer['headers']];
        }
        return [$answer, []];
    }

    /**
     * Names of the operations called, in order.
     *
     * @return string[]
     */
    public function get_called_methods(): array {
        return array_column($this->calls, 0);
    }

    /**
     * A verify or reverse answer.
     *
     * @param int $code Result code
     * @param int|null $amount Original amount in the transaction detail, null for no detail
     * @param string $refnum Digital receipt in the detail
     * @param int $terminal Terminal number in the detail
     * @return array
     */
    public static function result(
        int $code,
        ?int $amount = 250000,
        string $refnum = 'GmshtyjwKSsfep3pACMYisR1YsCFXdev8bpK9k365g',
        int $terminal = 1234567
    ): array {
        $detail = null;
        if ($amount !== null) {
            $detail = [
                'RRN' => '14226761817',
                'RefNum' => $refnum,
                'MaskedPan' => '621986****8080',
                'HashedPan' => 'b96a14400c3a59249e87c300ecc06e5920327e70220213b5bbb7d7b2410f7e0d',
                'TerminalNumber' => $terminal,
                'OrginalAmount' => $amount,
                'AffectiveAmount' => $amount,
                'StraceDate' => '2026-12-25 18:11:06',
                'StraceNo' => '100428',
            ];
        }
        return [
            'TransactionDetail' => $detail,
            'ResultCode' => $code,
            'ResultDescription' => 'text',
            'Success' => $code === 0,
        ];
    }
}
