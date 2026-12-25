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
 * Persian strings for paygw_sep.
 *
 * @package    paygw_sep
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['allstatuses'] = 'همه وضعیت‌ها';
$string['amount'] = 'مبلغ';
$string['bankaddresses'] = 'نشانی‌های سپ';
$string['bankaddresses_desc'] = 'نشانی‌های صفحه پرداخت و وب‌سرویس‌های سپ. تا زمانی که سپ نشانی دیگری اعلام نکرده است، مقادیر پیش‌فرض را تغییر ندهید.';
$string['bankresponse'] = 'پاسخ سپ';
$string['callbackurl'] = 'نشانی بازگشت';
$string['callbackurl_desc'] = 'سپ پرداخت‌کننده را به این نشانی برمی‌گرداند. نشانی IP این سرور Moodle باید برای ترمینال شما نزد سپ ثبت شده باشد، وگرنه هیچ پرداختی آغاز نمی‌شود.';
$string['cardpan'] = 'کارت';
$string['deleteduser'] = 'اطلاعات کاربر حذف‌شده';
$string['erroramount'] = 'مبلغ پرداخت باید بیشتر از صفر باشد.';
$string['errorbankconnection'] = 'ارتباط با سپ برقرار نشد. لطفاً چند دقیقه دیگر دوباره تلاش کنید.';
$string['errorbankresponse'] = 'سپ پاسخی فرستاد که قابل خواندن نبود.';
$string['errorbusy'] = 'این پرداخت در حال پردازش است. لطفاً کمی صبر کنید و صفحه را دوباره بارگذاری کنید.';
$string['errorcallback'] = 'اطلاعات پرداختی که سپ فرستاده است با هیچ پرداختی در این سایت مطابقت ندارد.';
$string['errorcurrency'] = 'سپ فقط پرداخت به ریال ایران (IRR) را می‌پذیرد، نه {$a}.';
$string['errordeliver'] = 'پرداخت دریافت شد اما خرید کامل نشد.';
$string['errorhttpsurl'] = 'نشانی‌ای وارد کنید که با https:// شروع شود، یا برای استفاده از نشانی پیش‌فرض، این بخش را خالی بگذارید.';
$string['errorpayrequest'] = 'پرداخت آغاز نشد. پاسخ سپ: {$a}';
$string['errorterminalid'] = 'شماره ترمینال فقط باید شامل رقم باشد.';
$string['errortoomany'] = 'در مدت کوتاهی پرداخت‌های زیادی را شروع کرده‌اید. لطفاً چند دقیقه صبر کنید و دوباره تلاش کنید.';
$string['eventtransactionstatuschanged'] = 'تغییر وضعیت تراکنش سپ';
$string['gatewaydescription'] = 'پرداخت با همه کارت‌های عضو شبکه شتاب از طریق درگاه پرداخت اینترنتی سپ (پرداخت الکترونیک سامان).';
$string['gatewayname'] = 'سپ (سامان)';
$string['gotobank'] = 'رفتن به صفحه پرداخت سپ';
$string['item'] = 'مورد';
$string['messageprovider:transactionproblem'] = 'پرداخت‌های سپ که نیاز به بررسی دارند';
$string['notransactions'] = 'هیچ تراکنشی وجود ندارد.';
$string['paymentresult'] = 'نتیجه پرداخت';
$string['paymentsuccessful'] = 'پرداخت شما با موفقیت انجام شد. شماره مرجع: {$a}';
$string['paymenturl'] = 'صفحه پرداخت و سرویس دریافت توکن';
$string['pluginname'] = 'سپ (پرداخت الکترونیک سامان)';
$string['pluginname_desc'] = 'افزونه سپ (پرداخت الکترونیک سامان) امکان پرداخت به ریال با همه کارت‌های عضو شبکه شتاب را فراهم می‌کند. شماره ترمینال را در تنظیمات حساب پرداخت وارد کنید. <a href="{$a}">فهرست تراکنش‌ها</a> را نیز ببینید.';
$string['privacy:metadata:sep'] = 'برای انجام پرداخت، اطلاعاتی به درگاه پرداخت سپ (پرداخت الکترونیک سامان) فرستاده می‌شود. پرداخت‌کننده اطلاعات کارت را در صفحه پرداخت سپ وارد می‌کند.';
$string['privacy:metadata:sep:amount'] = 'مبلغ پرداخت.';
$string['privacy:metadata:sep:mobile'] = 'شماره همراه پرداخت‌کننده، فقط در صورتی که در حساب پرداخت فعال شده باشد.';
$string['privacy:metadata:sep:resnum'] = 'شماره سفارش پرداخت.';
$string['privacy:metadata:paygw_sep_tx'] = 'پرداخت‌های انجام‌شده از طریق سپ.';
$string['privacy:metadata:paygw_sep_tx:affectiveamount'] = 'مبلغ کسرشده از کارت، طبق گزارش سپ.';
$string['privacy:metadata:paygw_sep_tx:amount'] = 'مبلغ پرداخت.';
$string['privacy:metadata:paygw_sep_tx:cardpan'] = 'شماره کارت پوشیده‌ای که سپ گزارش کرده است.';
$string['privacy:metadata:paygw_sep_tx:code'] = 'آخرین کدهای پاسخ سپ.';
$string['privacy:metadata:paygw_sep_tx:item'] = 'آنچه پرداخت برای آن انجام شد (مؤلفه، بخش پرداخت و مورد).';
$string['privacy:metadata:paygw_sep_tx:paymentid'] = 'رکورد پرداخت Moodle که برای این پرداخت ساخته شد.';
$string['privacy:metadata:paygw_sep_tx:refnum'] = 'رسید دیجیتالی پرداخت که سپ صادر کرده است.';
$string['privacy:metadata:paygw_sep_tx:resnum'] = 'شماره سفارشی که به سپ فرستاده شد.';
$string['privacy:metadata:paygw_sep_tx:rrn'] = 'شماره مرجع و شماره پیگیری پرداخت.';
$string['privacy:metadata:paygw_sep_tx:status'] = 'وضعیت پرداخت.';
$string['privacy:metadata:paygw_sep_tx:terminalid'] = 'ترمینال پذیرنده‌ای که پرداخت به آن انجام شد.';
$string['privacy:metadata:paygw_sep_tx:timecreated'] = 'زمان آغاز پرداخت.';
$string['privacy:metadata:paygw_sep_tx:timemodified'] = 'زمان آخرین تغییر رکورد پرداخت.';
$string['privacy:metadata:paygw_sep_tx:timenotified'] = 'زمانی که به مدیران اطلاع داده شد پرداخت نیاز به بررسی دارد.';
$string['privacy:metadata:paygw_sep_tx:timeverified'] = 'زمان تأیید پرداخت توسط سپ.';
$string['privacy:metadata:paygw_sep_tx:token'] = 'توکن پرداختی که سپ برگرداند.';
$string['privacy:metadata:paygw_sep_tx:userid'] = 'کاربری که پرداخت را انجام داد.';
$string['problem_body'] = 'پرداخت {$a->id} سپ (شماره سفارش {$a->resnum}، شماره مرجع {$a->rrn}، رسید دیجیتالی {$a->refnum}) به‌طور خودکار کامل نشد و در وضعیت «{$a->status}» است. سپ درخواست برگشت را فقط تا ۵۰ دقیقه پس از پرداخت می‌پذیرد. اگر پرداخت برگشت داده نشده است، با این شماره‌ها با سپ تماس بگیرید یا مبلغ را به‌صورت دستی به پرداخت‌کننده برگردانید.

تراکنش‌ها: {$a->url}';
$string['problem_subject'] = 'پرداخت {$a->id} سپ نیاز به بررسی دارد';
$string['processdone'] = 'تراکنش {$a->id} بررسی شد: {$a->before} ← {$a->after}.';
$string['processnow'] = 'بررسی اکنون';
$string['redirecting'] = 'در حال انتقال به صفحه پرداخت سپ هستید.';
$string['refnum'] = 'رسید دیجیتالی';
$string['rescode_none'] = 'پاسخی از سپ دریافت نشد';
$string['rescode_other'] = 'کد {$a}';
$string['resnum'] = 'شماره سفارش';
$string['result_failed'] = 'پرداخت انجام نشد: {$a}. اگر مبلغی از کارت شما کسر شده باشد، سپ آن را به‌طور خودکار برمی‌گرداند.';
$string['result_reversed'] = 'پرداخت کامل نشد و لغو شد. مبلغ به کارت شما برگردانده می‌شود.';
$string['result_unknown'] = 'نتیجه پرداخت از سپ تأیید نشد. اگر مبلغی از کارت شما کسر شده باشد، به‌طور خودکار برگردانده می‌شود. لطفاً پیش از پرداخت دوباره، حساب خود را بررسی کنید یا با مدیر سایت تماس بگیرید.';
$string['rrn'] = 'شماره مرجع';
$string['sendmobile'] = 'فرستادن شماره همراه به سپ';
$string['sendmobile_help'] = 'در صورت فعال بودن، شماره تلفن همراه پروفایل کاربر به صفحه پرداخت فرستاده می‌شود تا سپ کارت‌هایی را که پرداخت‌کننده با این شماره ذخیره کرده است نمایش دهد. فقط شماره‌های همراه ایران فرستاده می‌شوند.';
$string['sep:managetransactions'] = 'بررسی و تکمیل تراکنش‌های سپ';
$string['sep:viewtransactions'] = 'مشاهده تراکنش‌های سپ';
$string['state_1'] = 'پرداخت توسط کاربر لغو شد';
$string['state_10'] = 'توکن پرداخت یافت نشد';
$string['state_11'] = 'این ترمینال فقط پرداخت بر پایه توکن را می‌پذیرد';
$string['state_12'] = 'ترمینال یافت نشد';
$string['state_2'] = 'پرداخت با موفقیت انجام شد';
$string['state_21'] = 'محدودیت‌های مدل چندحسابی رعایت نشده است';
$string['state_3'] = 'پرداخت انجام نشد';
$string['state_4'] = 'کاربر در زمان تعیین‌شده پاسخی نداد';
$string['state_5'] = 'پارامترهای ارسالی نامعتبر است';
$string['state_8'] = 'نشانی سرور پذیرنده نامعتبر است (نشانی IP این سرور نزد سپ ثبت نشده است)';
$string['status'] = 'وضعیت';
$string['status_completed'] = 'تکمیل‌شده';
$string['status_expired'] = 'منقضی‌شده';
$string['status_failed'] = 'ناموفق';
$string['status_new'] = 'جدید';
$string['status_pending'] = 'در انتظار پرداخت';
$string['status_reversed'] = 'برگشت‌خورده';
$string['status_unknown'] = 'در انتظار برگشت';
$string['taskprocesstransactions'] = 'تکمیل تراکنش‌های سپ';
$string['terminalid'] = 'شماره ترمینال';
$string['terminalid_help'] = 'شماره ترمینال (شماره پذیرنده) که سپ در اختیار شما گذاشته است.';
$string['traceno'] = 'شماره پیگیری';
$string['transactions'] = 'تراکنش‌های سپ';
$string['verify_0'] = 'موفق';
$string['verify_2'] = 'درخواست تکراری';
$string['verify_5'] = 'تراکنش برگشت خورده است';
$string['verify_m104'] = 'ترمینال غیرفعال است';
$string['verify_m105'] = 'ترمینال در سامانه وجود ندارد';
$string['verify_m106'] = 'نشانی IP این سرور مجاز نیست';
$string['verify_m2'] = 'تراکنش یافت نشد';
$string['verify_m6'] = 'بیش از نیم ساعت از زمان انجام تراکنش گذشته است';
$string['verifyurl'] = 'سرویس‌های تأیید و برگشت تراکنش';
