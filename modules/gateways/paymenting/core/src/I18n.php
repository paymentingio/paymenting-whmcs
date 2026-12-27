<?php
/**
 * Persian and English texts shared by the integrations: order notes, customer messages,
 * settings labels. t('key', [args], 'fa') — args fill %1$s, %2$s… in order.
 *
 * @package Paymenting
 */

namespace Paymenting\Core;

class I18n
{
    /** @var array */
    private static $messages = array(
        'en' => array(
            // Order notes
            'confirmed'             => 'Paymenting: payment confirmed - %1$s. Transaction: %2$s',
            'amount_mismatch'       => 'Paymenting: an invoice was paid, but its amount (%1$s) does not match this order (%2$s). The order was not marked as paid - check it by hand.',
            'underpaid_accepted'    => 'Paymenting: the customer sent less than the invoice (%1$s of %2$s) and the shortfall was accepted in the Paymenting panel.',
            'confirming'            => 'Paymenting: payment of %1$s seen on the blockchain - waiting for network confirmations.',
            'underpaid'             => 'Paymenting: the customer sent less than the invoice (%1$s of %2$s). Waiting for the rest; the shortfall can also be accepted in the Paymenting panel.',
            'late'                  => 'Paymenting: a late payment of %1$s arrived after the invoice expired. It is not counted yet - accept it at the current rate or refund it in the Paymenting panel.',
            'expired_partial'       => 'Paymenting: the invoice expired after a partial payment of %1$s. Decide in the Paymenting panel whether to accept it.',
            'expired'               => 'Paymenting: the invoice expired without payment.',
            'failed'                => 'Paymenting: the payment failed.',
            'refunded'              => 'Paymenting: the payment was refunded to the sender.',
            'double_paid'           => 'Paymenting: another invoice of this already-paid order was also paid (%1$s, invoice %2$s). The customer may have paid twice - check the Paymenting panel.',
            'child_late'            => 'Paymenting: a new deposit of %1$s reached this order\'s old payment address (invoice %2$s). It waits to be accepted or refunded in the Paymenting panel; the order status was not changed.',
            'child_status'          => 'Paymenting: status "%1$s" received for a repeat deposit of %2$s.',
            'child_repeat'          => 'Paymenting: a repeat deposit of %1$s to this order\'s payment address was confirmed. Transaction: %2$s - the order status was not changed.',
            'late_accepted'         => 'Paymenting: the late payment was accepted at the current rate - worth %1$s %2$s (%3$s of the invoice). Rate: %4$s USD, by %5$s.',
            'late_accepted_unknown' => 'Paymenting: the late payment was accepted (its current value was not reported).',
            'late_refunded'         => 'Paymenting: the late payment is being refunded to the sender - %1$s to %2$s (status: %3$s).',
            'invoice_created'       => 'Paymenting: invoice %1$s created for %2$s. Waiting for the customer to pay.',
            'invoice_failed'        => 'Paymenting: the invoice could not be created - %1$s',

            // Customer messages
            'pay_title'             => 'Pay with crypto',
            'pay_description'       => 'Pay securely with USDT, TRX, BTC and other cryptocurrencies. You will be taken to the Paymenting payment page.',
            'pay_button'            => 'Pay with crypto',
            'err_amount_low'        => 'The amount is below the minimum for crypto payment. Please choose another payment method.',
            'err_amount_high'       => 'The amount is above the maximum for crypto payment. Please choose another payment method.',
            'err_busy'              => 'The payment gateway is busy right now. Please try again in a minute.',
            'err_unreachable'       => 'Could not reach the payment gateway. Please try again in a moment.',
            'err_currency'          => 'This currency cannot be paid with crypto.',
            'status_paid'           => 'Your crypto payment is confirmed. Thank you!',
            'status_confirming'     => 'We have seen your payment. It is waiting for network confirmations; this page updates when it is confirmed.',
            'status_underpaid'      => 'The amount received is less than the invoice. Please send the rest from the payment page.',
            'status_waiting'        => 'Your payment has not been confirmed yet. If you have already sent it, confirmation can take a few minutes.',
            'status_expired'        => 'This payment has expired. You can pay again.',
            'back_to_payment'       => 'Back to the payment page',

            // Settings
            'set_api_key'           => 'API key (pk_...)',
            'set_api_secret'        => 'Secret key (sk_...)',
            'set_gateway_url'       => 'Gateway URL',
            'set_crypto'            => 'Cryptocurrency (empty = customer chooses)',
            'set_expires'           => 'Payment window (minutes, 5-1440)',
            'set_lang'              => 'Payment page language',
            'set_lang_auto'         => 'Same as the store',
            'set_keys_help'         => 'Take the keys from the Paymenting panel -> My websites -> your site. The site must be approved first.',
            'set_webhook_help'      => 'You do not need to enter a webhook URL anywhere: it is sent with every payment.',
        ),
        'fa' => array(
            'confirmed'             => 'پیمنتینگ: پرداخت تأیید شد - %1$s. تراکنش: %2$s',
            'amount_mismatch'       => 'پیمنتینگ: فاکتوری پرداخت شد، ولی مبلغ آن (%1$s) با این سفارش (%2$s) جور نیست. سفارش پرداخت‌شده زده نشد - دستی بررسی کنید.',
            'underpaid_accepted'    => 'پیمنتینگ: مشتری کمتر از فاکتور فرستاد (%1$s از %2$s) و کسری در پنل پیمنتینگ پذیرفته شد.',
            'confirming'            => 'پیمنتینگ: پرداخت %1$s روی بلاکچین دیده شد - در انتظار تأییدهای شبکه.',
            'underpaid'             => 'پیمنتینگ: مشتری کمتر از فاکتور فرستاد (%1$s از %2$s). در انتظار باقی‌مانده؛ کسری را در پنل پیمنتینگ هم می‌شود پذیرفت.',
            'late'                  => 'پیمنتینگ: پرداخت دیرهنگام %1$s پس از پایان مهلت فاکتور رسید. هنوز حساب نشده - در پنل پیمنتینگ با نرخ روز بپذیرید یا به فرستنده برگردانید.',
            'expired_partial'       => 'پیمنتینگ: فاکتور پس از پرداخت ناقص %1$s منقضی شد. در پنل پیمنتینگ تصمیم بگیرید که پذیرفته شود یا نه.',
            'expired'               => 'پیمنتینگ: فاکتور بدون پرداخت منقضی شد.',
            'failed'                => 'پیمنتینگ: پرداخت ناموفق بود.',
            'refunded'              => 'پیمنتینگ: مبلغ به فرستنده برگردانده شد.',
            'double_paid'           => 'پیمنتینگ: فاکتور دیگری از این سفارشِ پرداخت‌شده هم پرداخت شد (%1$s، فاکتور %2$s). ممکن است مشتری دو بار پرداخت کرده باشد - پنل پیمنتینگ را ببینید.',
            'child_late'            => 'پیمنتینگ: واریز تازه‌ای به مبلغ %1$s به آدرس پرداخت قبلی این سفارش رسید (فاکتور %2$s). در پنل پیمنتینگ منتظر پذیرش یا بازگشت است؛ وضعیت سفارش تغییر نکرد.',
            'child_status'          => 'پیمنتینگ: وضعیت «%1$s» برای واریز تکراری %2$s دریافت شد.',
            'child_repeat'          => 'پیمنتینگ: واریز تکراری %1$s به آدرس پرداخت این سفارش تأیید شد. تراکنش: %2$s - وضعیت سفارش تغییر نکرد.',
            'late_accepted'         => 'پیمنتینگ: پرداخت دیرهنگام با نرخ روز پذیرفته شد - ارزش آن %1$s %2$s (%3$s فاکتور). نرخ: %4$s دلار، توسط %5$s.',
            'late_accepted_unknown' => 'پیمنتینگ: پرداخت دیرهنگام پذیرفته شد (ارزش روز آن گزارش نشد).',
            'late_refunded'         => 'پیمنتینگ: پرداخت دیرهنگام در حال بازگشت به فرستنده است - %1$s به %2$s (وضعیت: %3$s).',
            'invoice_created'       => 'پیمنتینگ: فاکتور %1$s به مبلغ %2$s ساخته شد. در انتظار پرداخت مشتری.',
            'invoice_failed'        => 'پیمنتینگ: فاکتور ساخته نشد - %1$s',

            'pay_title'             => 'پرداخت با ارز دیجیتال',
            'pay_description'       => 'با تتر، ترون، بیت‌کوین و ارزهای دیگر امن پرداخت کنید. به صفحهٔ پرداخت پیمنتینگ می‌روید.',
            'pay_button'            => 'پرداخت با ارز دیجیتال',
            'err_amount_low'        => 'مبلغ کمتر از حداقل پرداخت با ارز دیجیتال است. لطفاً روش پرداخت دیگری انتخاب کنید.',
            'err_amount_high'       => 'مبلغ بیشتر از حداکثر پرداخت با ارز دیجیتال است. لطفاً روش پرداخت دیگری انتخاب کنید.',
            'err_busy'              => 'درگاه پرداخت الان شلوغ است. لطفاً یک دقیقهٔ دیگر دوباره امتحان کنید.',
            'err_unreachable'       => 'اتصال به درگاه پرداخت برقرار نشد. لطفاً کمی بعد دوباره امتحان کنید.',
            'err_currency'          => 'این واحد پول با ارز دیجیتال قابل پرداخت نیست.',
            'status_paid'           => 'پرداخت ارز دیجیتال شما تأیید شد. سپاس!',
            'status_confirming'     => 'پرداخت شما دیده شد و در انتظار تأییدهای شبکه است؛ پس از تأیید این صفحه به‌روز می‌شود.',
            'status_underpaid'      => 'مبلغ رسیده کمتر از فاکتور است. لطفاً باقی‌مانده را از صفحهٔ پرداخت بفرستید.',
            'status_waiting'        => 'پرداخت شما هنوز تأیید نشده است. اگر آن را فرستاده‌اید، تأیید ممکن است چند دقیقه طول بکشد.',
            'status_expired'        => 'مهلت این پرداخت تمام شده است. می‌توانید دوباره پرداخت کنید.',
            'back_to_payment'       => 'بازگشت به صفحهٔ پرداخت',

            'set_api_key'           => 'کلید API ‏(pk_...)',
            'set_api_secret'        => 'کلید محرمانه (sk_...)',
            'set_gateway_url'       => 'نشانی درگاه',
            'set_crypto'            => 'ارز دیجیتال (خالی = انتخاب مشتری)',
            'set_expires'           => 'مهلت پرداخت (دقیقه، ۵ تا ۱۴۴۰)',
            'set_lang'              => 'زبان صفحهٔ پرداخت',
            'set_lang_auto'         => 'همان زبان فروشگاه',
            'set_keys_help'         => 'کلیدها را از پنل پیمنتینگ ← سایت‌های من ← سایت خودتان بردارید. سایت باید پیش‌تر تأیید شده باشد.',
            'set_webhook_help'      => 'نشانی وبهوک را جایی وارد نکنید؛ با هر پرداخت فرستاده می‌شود.',
        ),
    );

    /**
     * @param string $key
     * @param array  $args
     * @param string $locale fa | en (anything starting with "fa" is Persian)
     * @return string
     */
    public static function t($key, array $args = array(), $locale = 'en')
    {
        $lang = strtolower(substr((string) $locale, 0, 2)) === 'fa' ? 'fa' : 'en';
        $text = isset(self::$messages[$lang][$key]) ? self::$messages[$lang][$key]
            : (isset(self::$messages['en'][$key]) ? self::$messages['en'][$key] : $key);

        return $args ? vsprintf($text, array_map('strval', array_values($args))) : $text;
    }

    /**
     * Customer-facing message for a failed invoice creation.
     *
     * @param ApiException $e
     * @param string       $locale
     * @return string
     */
    public static function apiError(ApiException $e, $locale = 'en')
    {
        switch ($e->getErrorCode()) {
            case 'MAINTENANCE':
                return $e->getMessage();
            case 'AMOUNT_TOO_LOW':
                return self::t('err_amount_low', array(), $locale);
            case 'AMOUNT_TOO_HIGH':
                return self::t('err_amount_high', array(), $locale);
            case 'TOO_MANY_OPEN_PAYMENTS':
            case 'RATE_LIMITED':
            case 'TOO_MANY_REQUESTS':
                return self::t('err_busy', array(), $locale);
            case 'VALIDATION_ERROR':
                $validation = $e->getValidation();
                if (isset($validation['currency'])) {
                    return self::t('err_currency', array(), $locale);
                }
                return self::t('err_unreachable', array(), $locale);
            default:
                return self::t('err_unreachable', array(), $locale);
        }
    }

    /**
     * Payment page language for a store locale (fa_IR → fa), or null to let the gateway decide.
     *
     * @param string $locale
     * @return string|null
     */
    public static function pageLanguage($locale)
    {
        $code = strtolower(substr((string) $locale, 0, 2));

        return in_array($code, array('fa', 'en', 'ar', 'tr'), true) ? $code : null;
    }
}
