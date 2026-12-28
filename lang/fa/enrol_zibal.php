<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Strings for component 'enrol_zibal', language 'en'.
 * @package    enrol_zibal
 * @copyright  2020 Zibal<zibal.ir>
 * @author     Yahya Kangi
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['assignrole'] = 'اختصاص نقش';
$string['merchant_id'] = 'کد merchant دریافتی از زیبال';
$string['merchant_id_desc'] = 'کد درگاه (مرچنت) خود را از پنل زیبال کپی کنید. برای تست، تیک «حالت واقعی» را در پایین بردارید.';
$string['checkproductionmode'] = 'حالت واقعی (پرداخت واقعی)';
$string['checkproductionmode_desc'] = 'به‌صورت پیش‌فرض فعال است. فقط برای تست درگاه زیبال (مرچنت zibal) تیک را بردارید: در حالت تست هیچ پولی دریافت نمی‌شود و هر کسی می‌تواند رایگان ثبت‌نام کند. هرگز حالت تست را روی سایت واقعی فعال نگذارید.';
$string['paymentnotfound'] = 'این پرداخت توسط شما در این سایت شروع نشده یا قبلاً پردازش شده است.';
$string['paymentalreadydone'] = 'این پرداخت قبلاً تأیید شده و شما در درس ثبت‌نام شده‌اید.';
$string['paymentbusy'] = 'این پرداخت در حال پردازش است. لطفاً کمی صبر کنید و صفحه را دوباره بارگذاری کنید.';
$string['gatewayunreachable'] = 'ارتباط با درگاه زیبال برقرار نشد. اگر مبلغی از حساب شما کم شده، دوباره پرداخت نکنید و چند دقیقه بعد همین صفحه را دوباره بارگذاری کنید.';
$string['gatewayunreachablerequest'] = 'ارتباط با درگاه زیبال برقرار نشد. هیچ پرداختی انجام نشده است؛ لطفاً چند دقیقه بعد دوباره تلاش کنید.';
$string['logs'] = 'لاگ‌های پرداخت زیبال';
$string['zibal:viewlogs'] = 'دیدن لاگ‌های پرداخت زیبال';
$string['nologs'] = 'هنوز هیچ لاگ پرداختی ثبت نشده است.';
$string['logtime'] = 'زمان';
$string['logaction'] = 'مرحله';
$string['logtrackid'] = 'trackId';
$string['logamount'] = 'مبلغ (ریال)';
$string['logresult'] = 'کد نتیجه';
$string['logstatus'] = 'وضعیت';
$string['logmessage'] = 'پیام';
$string['logfilter'] = 'فیلتر';
$string['logall'] = 'همه';
$string['logtotal'] = '{$a} ردیف';
$string['logcard'] = 'شماره کارت (ماسک‌شده)';
$string['logref'] = 'شماره مرجع';
$string['logpaidat'] = 'زمان پرداخت (زیبال)';
$string['logcreatedat'] = 'زمان ساخت (زیبال)';
$string['loghttp'] = 'HTTP';
$string['logresponse'] = 'پاسخ خام';
$string['merchantmissing'] = 'کد مرچنت زیبال تنظیم نشده است. لطفاً با مدیر سایت تماس بگیرید.';
$string['cost'] = 'هزینه ثبت نام';
$string['costerror'] = 'هزینه ثبت نام عددی نیست';
$string['costorkey'] = 'لطفا یکی از روش های ثبت نام را انتخاب کنید.';
$string['currency'] = 'واحد پول';
$string['defaultrole'] = 'تخصیص نقش پیش فرض';
$string['defaultrole_desc'] = 'نقشی که باید بعد از پرداخت به کاربر اختصاص داده شود را انتخاب کنید.';
$string['enrolenddate'] = 'تاریخ پایان';
$string['enrolenddate_help'] = 'اگر فعال باشد، کاربران می توانند تا این تاریخ ثبت نام کنند.';
$string['enrolenddaterror'] = 'تاریخ پایان ثبت نام نمی تواند زودتر از تاریخ شروع باشد';
$string['enrolperiod'] = 'مدت ثبت نام';
$string['enrolperiod_desc'] = 'مدت زمان پیش فرض برای ثبت نام معتبر. , اگر صفر باشد، مدت زمان ثبت نام به طور پیش فرض نامحدود خواهد بود.';
$string['enrolperiod_help'] = 'مدت زمانی که ثبت نام کاربر بعد از پرداخت معتبر است. اگر غیر فعال باشد نامحدود محسوب میشود.';
$string['enrolstartdate'] = 'تاریخ شروع';
$string['enrolstartdate_help'] = 'در صورت فعال بودن، کاربران می توانند فقط از این تاریخ به بعد ثبت نام کنند.';
$string['expiredaction'] = 'اقدام انقضا ثبت نام';
$string['expiredaction_help'] = 'اقدام برای انجام زمانی که ثبت نام کاربر منقضی می شود را انتخاب کنید , لطفا توجه داشته باشید که برخی از داده ها و تنظیمات کاربر از دوره در حین تصویب دوره تمیز می شوند.';
$string['mailadmins'] = 'اطلاع به مدیر';
$string['mailstudents'] = 'اطلاع به دانش آموزان';
$string['mailteachers'] = 'اطلاع به اساتید';
$string['messageprovider:zibal_enrolment'] = 'پیام های ثبت نام با زیبال';
$string['nocost'] = 'هیچ هزینه ای برای ثبت نام در این دوره وجود ندارد!';
$string['zibal:config'] = 'پیکربندی ثبت نام با زیبال';
$string['zibal:manage'] = 'مدیریت کاربران ثبت نام شده';
$string['zibal:unenrol'] = 'اخراج کاربر از درس';
$string['zibal:unenrolself'] = 'اخراج خود از درس';
$string['zibalaccepted'] = 'پرداخت شما توسط درگاه های مورد تایید است.';
$string['pluginname'] = 'زیبال';
$string['pluginname_desc'] = 'ماژول پرداخت شهریه درس زیبال این امکان را به شما می هد که برای درس ها یک شهریه به صورت کلی و یا اختصاصی برای هر درس مبلغ خاصی تعیین کنید و یا اینکه مبلغ را صفر بگذارید تا کاربر بدون هزینه پرداخت از درس استفاده نماید.';
$string['sendpaymentbutton'] = 'پرداخت هزینه';
$string['status'] = 'اجازه ثبت نام با زیبال';
$string['status_desc'] = 'به کاربران اجازه داده می شود که با پرداخت هزینه ثبت نام در درس ثبت نام کنند.';
$string['unenrolselfconfirm'] = 'آیا اطمینان دارید که میخواهید خود را از درس "{$a}" اخراج کنید؟';
$string['usezibal'] = 'استفاده از زیبال';
$string['lognotsent'] = 'زیبال ارسال نکرد';
$string['paymentfailed'] = 'پرداخت انجام نشد: {$a}. می‌توانید دوباره از صفحهٔ درس پرداخت کنید.';
$string['paymentverifyerror'] = 'زیبال پرداخت را تأیید نکرد ({$a}). اگر مبلغی از حساب شما کسر شده، با شمارهٔ پیگیری به مدیر سایت اطلاع دهید.';
$string['taskprocessexpirations'] = 'پردازش ثبت‌نام‌های منقضی‌شدهٔ زیبال';
$string['taskcleanuplogs'] = 'حذف لاگ‌های قدیمی پرداخت زیبال';
$string['logretention'] = 'مدت نگهداری لاگ‌های پرداخت';
$string['logretention_desc'] = 'ردیف‌های لاگ پرداخت قدیمی‌تر از این مدت به‌صورت خودکار با یک وظیفهٔ زمان‌بندی‌شده حذف می‌شوند. خود رکوردهای پرداخت حذف نمی‌شوند.';
$string['logretentionforever'] = 'همیشه (هرگز حذف نشود)';
$string['paymentenrolpending'] = 'پرداخت شما دریافت شد (شمارهٔ پیگیری {$a})، اما به‌دلیل یک تنظیم درس، ثبت‌نام انجام نشد. مدیر سایت مطلع شد. پس از رفع مشکل، همین صفحه را دوباره باز کنید تا ثبت‌نام کامل شود؛ مبلغی دوباره کسر نمی‌شود.';
$string['privacy:metadata:enrol_zibal'] = 'رکوردهای پرداخت زیبال. این رکوردها سوابق مالی سایت هستند و با درخواست حذف اطلاعات پاک نمی‌شوند.';
$string['privacy:metadata:enrol_zibal:amount'] = 'مبلغ پرداخت‌شده به ریال.';
$string['privacy:metadata:enrol_zibal:courseid'] = 'درسی که پرداخت برای آن بوده است.';
$string['privacy:metadata:enrol_zibal:instanceid'] = 'روش ثبت‌نامی که پرداخت برای آن بوده است.';
$string['privacy:metadata:enrol_zibal:item_name'] = 'نام درس.';
$string['privacy:metadata:enrol_zibal:orderid'] = 'شمارهٔ پیگیری زیبال (trackId) پرداخت.';
$string['privacy:metadata:enrol_zibal:payment_status'] = 'وضعیت پرداخت.';
$string['privacy:metadata:enrol_zibal:receiver_email'] = 'ایمیل کاربری که پرداخت کرده است.';
$string['privacy:metadata:enrol_zibal:receiver_id'] = 'شناسهٔ کاربری که پرداخت کرده است.';
$string['privacy:metadata:enrol_zibal:refnumber'] = 'شناسهٔ پرداخت در زیبال.';
$string['privacy:metadata:enrol_zibal:timeupdated'] = 'زمان آخرین تغییر رکورد پرداخت.';
$string['privacy:metadata:enrol_zibal:userid'] = 'شناسهٔ کاربری که پرداخت کرده است.';
$string['privacy:metadata:enrol_zibal_log'] = 'لاگ پرداخت زیبال: برای هر مرحلهٔ پرداخت یک ردیف. این لاگ برای پیدا کردن مشکلات فنی و مشکلات اتصال به درگاه زیبال نگه داشته می‌شود، پس با درخواست حذف اطلاعات پاک نمی‌شود؛ ردیف‌های قدیمی بعد از «مدت نگهداری لاگ‌های پرداخت» خودکار حذف می‌شوند.';
$string['privacy:metadata:enrol_zibal_log:action'] = 'مرحلهٔ ثبت‌شدهٔ پرداخت.';
$string['privacy:metadata:enrol_zibal_log:amount'] = 'مبلغ پرداخت به ریال.';
$string['privacy:metadata:enrol_zibal_log:cardnumber'] = 'شمارهٔ کارت ماسک‌شده که زیبال برمی‌گرداند.';
$string['privacy:metadata:enrol_zibal_log:courseid'] = 'درسی که پرداخت برای آن بوده است.';
$string['privacy:metadata:enrol_zibal_log:message'] = 'توضیح کوتاه مرحله یا خطا.';
$string['privacy:metadata:enrol_zibal_log:paidat'] = 'زمان پرداخت به گزارش زیبال.';
$string['privacy:metadata:enrol_zibal_log:refnumber'] = 'شمارهٔ مرجع بانکی که زیبال برمی‌گرداند.';
$string['privacy:metadata:enrol_zibal_log:response'] = 'پاسخ خام زیبال که فقط برای خطاها ذخیره می‌شود.';
$string['privacy:metadata:enrol_zibal_log:status'] = 'وضعیت پرداخت که زیبال برمی‌گرداند.';
$string['privacy:metadata:enrol_zibal_log:timecreated'] = 'زمان ثبت مرحله.';
$string['privacy:metadata:enrol_zibal_log:trackid'] = 'شمارهٔ پیگیری زیبال (trackId).';
$string['privacy:metadata:enrol_zibal_log:userid'] = 'شناسهٔ کاربری که پرداخت کرده است.';
$string['privacy:metadata:zibal_ir'] = 'برای انجام پرداخت، پلاگین این اطلاعات را به درگاه پرداخت زیبال (zibal.ir) می‌فرستد.';
$string['privacy:metadata:zibal_ir:amount'] = 'مبلغ قابل پرداخت به ریال.';
$string['privacy:metadata:zibal_ir:description'] = 'توضیح پرداخت که نام درس در آن است.';
$string['privacy:metadata:zibal_ir:mobile'] = 'شمارهٔ تلفن کاربر از پروفایلش، اگر وارد شده باشد.';
$string['privacy:metadata:zibal_ir:orderid'] = 'شمارهٔ سفارش که شناسهٔ پرداخت، درس و کاربر در آن است.';
