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
 * Tests for the gateway class.
 *
 * @package    paygw_sep
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_sep\gateway
 */
final class gateway_test extends \advanced_testcase {
    public function test_supported_currencies(): void {
        $this->assertSame(['IRR'], gateway::get_supported_currencies());
    }

    /**
     * Form data and the expected error fields.
     *
     * @return array
     */
    public static function validation_provider(): array {
        $valid = ['enabled' => 1, 'terminalid' => '1234567', 'sendmobile' => 0];
        return [
            'complete' => [$valid, []],
            'disabled and empty' => [['enabled' => 0], []],
            'enabled without terminal' => [['terminalid' => ''] + $valid, ['enabled']],
            'non-numeric terminal' => [['terminalid' => '12a4'] + $valid, ['terminalid']],
            'too long terminal' => [['terminalid' => str_repeat('1', 19)] + $valid, ['terminalid']],
        ];
    }

    /**
     * Test validation of the account settings.
     *
     * @dataProvider validation_provider
     * @param array $data Form data
     * @param array $expected Fields with an error
     */
    public function test_validate_gateway_form(array $data, array $expected): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_payment');
        $account = $generator->create_payment_account(['gateways' => 'sep']);
        $persistent = $account->get_gateways(false)['sep'];
        $form = new \core_payment\form\account_gateway(null, ['persistent' => $persistent]);

        $errors = [];
        gateway::validate_gateway_form($form, (object) $data, [], $errors);
        $this->assertSame($expected, array_keys($errors));
    }
}
