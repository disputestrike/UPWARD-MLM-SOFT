<?php
declare(strict_types=1);

/*
 * Starting values for the owner switches, approval references and plain values (Admin > Switches).
 * Saved once by migration 20261011_030, only where nothing is saved yet. A test keeps this list in step
 * with ops_registry(), ops_approvals() and ops_values() in m/inc/ops.php.
 */
return [
    'switches' => [
        'STOREFRONT_ENABLED' => '1', 'CHECKOUT_ENABLED' => '1', 'PROMOTIONS_ENABLED' => '1', 'SUBSCRIPTIONS_ENABLED' => '0',
        'COMMISSIONS_ENABLED' => '0', 'PAYOUTS_ENABLED' => '0',
        'EMAIL_SENDING_ENABLED' => '1', 'PARTNER_EMAIL_ENABLED' => '1', 'BROADCASTS_ENABLED' => '1', 'LIFECYCLE_SCANS' => '1',
        'NEW_ORDER_ALERTS' => '1',
        'CHALLENGES_ENABLED' => '0', 'CONCIERGE_ENABLED' => '0', 'IMPACT_PROGRAM_ENABLED' => '0',
        'PARTNER_PROGRAM_ENABLED' => '0', 'PARTNER_APPLICATIONS_ENABLED' => '0',
    ],
    'approval' => 'OWNER-APPROVED-2026-10-11',
    'approvals' => [
        'PRODUCT_APPROVAL_REF', 'CLAIMS_APPROVAL_REF', 'PRICING_APPROVAL_REF', 'FULFILLMENT_APPROVAL_REF', 'LEGAL_APPROVAL_REF', 'TAX_APPROVAL_REF',
        'SUPPORT_APPROVAL_REF', 'PAYMENT_SANDBOX_APPROVAL_REF', 'EMAIL_APPROVAL_REF', 'PARTNER_APPROVAL_REF', 'PAYOUT_APPROVAL_REF',
        'SUBSCRIPTION_APPROVAL_REF', 'SUBSCRIPTION_PRICING_APPROVAL_REF', 'CHALLENGE_APPROVAL_REF', 'CHALLENGE_COMMUNITY_APPROVAL_REF',
        'CHALLENGE_PUBLIC_RESULTS_APPROVAL_REF',
    ],
    'values' => [
        'APPROVED_MARKETING_PROGRAMS' => 'abandoned_cart_v1,birthday_v1,brand_welcome_v1,broadcast_v1,partner_notice_v1,quiz_followup_v1,replenishment_v1,review_request_v1,winback_v1',
        'REVIEW_REQUEST_COUNTRIES' => '',
        'SUBSCRIPTION_DISCOUNT_PERCENT' => '10',
        'BP_AGREEMENT_VERSION' => '2026-10-11',
        'GROWTH_CAC_USD' => '',
        'WELCOME_OFFER_CODE' => 'WELCOME15',
        'OWNER_ALERT_EMAIL' => '',
        'CHALLENGE_PRIVACY_REF' => '',
        'US_SALES_TAX' => '',
        'META_GRAPH_API_VERSION' => '',
        'GA4_ID' => '',
        'META_PIXEL_ID' => '',
        'GOOGLE_ADS_ID' => '',
        'GOOGLE_ADS_PURCHASE_LABEL' => '',
        'TIKTOK_PIXEL_ID' => '',
    ],
];
