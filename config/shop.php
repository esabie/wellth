<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Delivery fee (GHS) — currently free
    |--------------------------------------------------------------------------
    */
    'shipping_amount' => (float) env('SHOP_SHIPPING_AMOUNT', 0),

    'currency' => env('SHOP_CURRENCY', 'GHS'),

    /*
    |--------------------------------------------------------------------------
    | Minimum order quantity (shots / bottles)
    |--------------------------------------------------------------------------
    |
    | Guests must have at least this many bottles in the cart before checkout.
    | Formulas can be mixed — the total cart quantity is what counts.
    |
    */
    'minimum_order_quantity' => (int) env('SHOP_MINIMUM_ORDER_QUANTITY', 10),

    /*
    |--------------------------------------------------------------------------
    | Admin notifications
    |--------------------------------------------------------------------------
    |
    | Receives alerts when a customer places an order, uploads payment proof,
    | and when an order is marked paid. Leave blank to skip that channel.
    |
    */
    'admin_notification_email' => env('SHOP_ADMIN_NOTIFICATION_EMAIL'),
    'admin_notification_phone' => env('SHOP_ADMIN_NOTIFICATION_PHONE'),

    /*
    | Extra numbers for the payment-proof SMS, in addition to the alert phone.
    */
    'payment_proof_admin_phones' => [
        '0201854694',
    ],

    /*
    |--------------------------------------------------------------------------
    | Manual Mobile Money payment
    |--------------------------------------------------------------------------
    */
    'momo_number' => env('SHOP_MOMO_NUMBER', '233545365434'),
    'momo_display_number' => env('SHOP_MOMO_DISPLAY_NUMBER', '+233 54 536 5434'),
    'momo_account_name' => env('SHOP_MOMO_ACCOUNT_NAME', 'Wellth'),
    'momo_network' => env('SHOP_MOMO_NETWORK', 'MTN MoMo'),

    /*
    |--------------------------------------------------------------------------
    | Second-purchase loyalty discount
    |--------------------------------------------------------------------------
    |
    | Exactly the second paid order for a phone number gets this percent off
    | merchandise subtotal. Pending/abandoned checkouts do not count.
    |
    */
    'second_purchase_discount_enabled' => (bool) env('SHOP_SECOND_PURCHASE_DISCOUNT_ENABLED', true),
    'second_purchase_discount_percent' => (float) env('SHOP_SECOND_PURCHASE_DISCOUNT_PERCENT', 5),
    'second_purchase_discount_label' => env('SHOP_SECOND_PURCHASE_DISCOUNT_LABEL', 'Second purchase 5% off'),

    /*
    |--------------------------------------------------------------------------
    | Loyalty points
    |--------------------------------------------------------------------------
    |
    | Flat points credited when an order is marked paid. Redeeming points at
    | checkout blocks second-purchase % and promo codes on that order.
    |
    */
    'points_enabled' => (bool) env('SHOP_POINTS_ENABLED', false),
    'points_per_paid_order' => (int) env('SHOP_POINTS_PER_PAID_ORDER', 10),
    'point_value_ghs' => (float) env('SHOP_POINT_VALUE_GHS', 0.10),

    /*
    |--------------------------------------------------------------------------
    | Referral promo rewards
    |--------------------------------------------------------------------------
    |
    | Flat points credited to a promo code's assigned referrer phone when an
    | order using that code is marked paid. Self-referral is blocked.
    |
    */
    'referral_points_per_order' => (int) env('SHOP_REFERRAL_POINTS_PER_ORDER', 10),

    /*
    |--------------------------------------------------------------------------
    | Abandoned cart lifetime (minutes)
    |--------------------------------------------------------------------------
    |
    | Guest carts clear automatically on the next request after this many minutes
    | without cart activity, if checkout/payment was never completed.
    |
    */
    'cart_ttl_minutes' => (int) env('SHOP_CART_TTL_MINUTES', 20),

    /*
    |--------------------------------------------------------------------------
    | Blocked visitor countries (ISO 3166-1 alpha-2)
    |--------------------------------------------------------------------------
    |
    | Visitors resolved to these countries receive HTTP 403. Country comes from
    | Cloudflare/CloudFront headers when present, otherwise a cached GeoIP lookup.
    |
    */
    'blocked_countries' => array_values(array_filter(array_map(
        static fn (string $code): string => strtoupper(trim($code)),
        explode(',', (string) env('SHOP_BLOCKED_COUNTRIES', 'RU')),
    ))),

    /*
    |--------------------------------------------------------------------------
    | Blocked visitor IP addresses
    |--------------------------------------------------------------------------
    |
    | These addresses receive HTTP 403 on every Wellth route, including the
    | storefront, HQ, webhooks, and health checks.
    |
    */
    'blocked_ips' => array_values(array_filter(array_map(
        static fn (string $ip): string => trim($ip),
        explode(',', (string) env('SHOP_BLOCKED_IPS', '34.34.254.18')),
    ))),

    'blocked_ip_alert_phone' => env('SHOP_BLOCKED_IP_ALERT_PHONE', '0201854694'),

    'blocked_ip_alert_cooldown_minutes' => (int) env('SHOP_BLOCKED_IP_ALERT_COOLDOWN_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Shopper rate limits (requests per minute)
    |--------------------------------------------------------------------------
    |
    | Keyed by IP address. Cart stays high enough for quantity changes.
    | Checkout writes stay tight.
    |
    */
    'rate_limits' => [
        'cart' => 120,
        'checkout' => 8,
        'promo' => 20,
        'loyalty' => 30,
        'points' => 20,
        'payment' => 10,
        'feedback' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Black Friday banner
    |--------------------------------------------------------------------------
    |
    | Site-wide notice from teaser_starts until sale_ends_at.
    | The sale itself runs from sale_date through 11:59pm GMT on 29 November.
    |
    */
    'black_friday' => [
        'enabled' => (bool) env('SHOP_BLACK_FRIDAY_ENABLED', true),
        'timezone' => env('SHOP_BLACK_FRIDAY_TIMEZONE', 'Africa/Accra'),
        'teaser_starts' => env('SHOP_BLACK_FRIDAY_TEASER_STARTS', '2026-11-16'),
        'sale_date' => env('SHOP_BLACK_FRIDAY_SALE_DATE', '2026-11-27'),
        'sale_ends_at' => env('SHOP_BLACK_FRIDAY_SALE_ENDS_AT', '2026-11-29 23:59:59'),
        'discount_percent' => (int) env('SHOP_BLACK_FRIDAY_DISCOUNT_PERCENT', 10),
        'promo_code' => strtoupper((string) env('SHOP_BLACK_FRIDAY_PROMO_CODE', 'WELLTH26')),
    ],

];
