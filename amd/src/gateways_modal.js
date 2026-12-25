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
 * Starts a SEP payment from the core payment modal.
 *
 * The SEP payment page must open in the top window, so the browser posts to pay.php, which
 * prepares the payment on the server and forwards the user to SEP. The session key is posted rather
 * than put in the address, so it does not end up in logs or the browser history.
 *
 * @module     paygw_sep/gateways_modal
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Config from 'core/config';

/**
 * Process the payment.
 *
 * @param {string} component Name of the component that the itemId belongs to
 * @param {string} paymentArea The area of the component that the itemId belongs to
 * @param {number} itemId An internal identifier that is used by the component
 * @returns {Promise} Never resolves: the page is left for SEP
 */
export const process = (component, paymentArea, itemId) => {
    const form = document.createElement('form');
    form.method = 'post';
    form.action = Config.wwwroot + '/payment/gateway/sep/pay.php';
    const values = {
        component: component,
        paymentarea: paymentArea,
        itemid: itemId,
        sesskey: Config.sesskey,
    };
    Object.entries(values).forEach(([name, value]) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    });
    document.body.appendChild(form);
    form.submit();
    return new Promise(() => null);
};
