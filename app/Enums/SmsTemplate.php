<?php

namespace App\Enums;

use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasLabel;

enum SmsTemplate: string implements HasDescription, HasLabel
{
    case OrderPlacedAdmin = 'order_placed_admin';
    case OrderPaidAdmin = 'order_paid_admin';
    case OrderPlacedCustomer = 'order_placed_customer';
    case PaymentProofAdmin = 'payment_proof_admin';
    case OrderPaidCustomer = 'order_paid_customer';
    case OrderShippedCustomer = 'order_shipped_customer';
    case OrderDeliveredCustomer = 'order_delivered_customer';
    case OrderFeedbackInvite = 'order_feedback_invite';
    case WrappedLink = 'wrapped_link';
    case ReferralCodeCreated = 'referral_code_created';
    case ReferralReward = 'referral_reward';

    public function settingKey(): string
    {
        return 'sms_template_'.$this->value;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::OrderPlacedAdmin => 'Order placed (admin)',
            self::OrderPaidAdmin => 'Payment confirmed (admin)',
            self::OrderPlacedCustomer => 'Order placed (customer)',
            self::PaymentProofAdmin => 'Payment proof uploaded (admin)',
            self::OrderPaidCustomer => 'Payment confirmed (customer)',
            self::OrderShippedCustomer => 'Order shipped (customer)',
            self::OrderDeliveredCustomer => 'Order delivered (customer)',
            self::OrderFeedbackInvite => 'Feedback invite (customer)',
            self::WrappedLink => 'Year in review (customer)',
            self::ReferralCodeCreated => 'Referral code created (referrer)',
            self::ReferralReward => 'Referral reward (referrer)',
        };
    }

    public function getDescription(): ?string
    {
        return match ($this) {
            self::OrderPlacedAdmin => 'Sent to the admin alert phone when a customer places an order.',
            self::OrderPaidAdmin => 'Sent to the admin alert phone when a customer payment is confirmed.',
            self::OrderPlacedCustomer => 'Logged when a customer places an order, with a link to upload payment proof. This text is no longer sent.',
            self::PaymentProofAdmin => 'Sent to the admin alert phone when legacy MoMo proof is uploaded.',
            self::OrderPaidCustomer => 'Sent to the customer when payment is confirmed (Paystack or admin). {loyalty_suffix} only fills in for first-time buyers whose next order will qualify for the second-purchase discount.',
            self::OrderShippedCustomer => 'Kept for older saved templates. Shipped orders no longer send this text.',
            self::OrderDeliveredCustomer => 'Sent to the customer when an order is marked as delivered. {loyalty_suffix} only fills in when their next order qualifies for the second-purchase discount.',
            self::OrderFeedbackInvite => 'Sent to already-delivered customers to request feedback without repeating the delivery notice.',
            self::WrappedLink => 'Sent once per customer with a private link to their year in review.',
            self::ReferralCodeCreated => 'Sent to the referrer when an admin creates a promo code with their phone number.',
            self::ReferralReward => 'Sent to the referrer when their code is used on a paid order.',
        };
    }

    public function defaultMessage(): string
    {
        return match ($this) {
            self::OrderPlacedAdmin => 'New order {order} from {name}. Total {currency} {total}. Waiting for payment.',
            self::OrderPaidAdmin => 'Payment received for {order} from {name}. Total {currency} {total}.',
            self::OrderPlacedCustomer => 'Hi {first_name}, your Wellth order {order} ({currency} {total}) is awaiting payment. Complete checkout here: {payment_url}',
            self::PaymentProofAdmin => 'Payment proof uploaded for {order} ({currency} {total}) by {name}. Review and confirm in admin.',
            self::OrderPaidCustomer => "Hi {first_name}, Your payment for order {order} ({currency} {total}) is confirmed. We're preparing your fresh blends with care. Your order will be ready within 72 hours. Thank you for choosing us!{loyalty_suffix}",
            self::OrderShippedCustomer => 'Hi {first_name}, your Wellth order {order} is on the way{city_suffix}. Thanks for choosing us!',
            self::OrderDeliveredCustomer => 'Hi {first_name}, your order has been delivered. Enjoy your Wellth blend{loyalty_suffix}.',
            self::OrderFeedbackInvite => 'Hi {first_name}, do you mind sparing a few minutes to give us your feedback? {feedback_url}',
            self::WrappedLink => 'Hi {first_name}, your Wellth {year} wrapped is ready. {wrapped_url}',
            self::ReferralCodeCreated => 'Hi {first_name}, your Wellth referral code is {promo_code}. Share it with friends. They get {discount_label}, and you earn points when they order.',
            self::ReferralReward => 'Someone used your code {promo_code}. You earned {points} points. Your balance is now {balance} points. Thanks for sharing!',
        };
    }

    /**
     * @return list<string>
     */
    public function placeholders(): array
    {
        return match ($this) {
            self::OrderPlacedAdmin, self::OrderPaidAdmin, self::PaymentProofAdmin => ['{order}', '{name}', '{currency}', '{total}'],
            self::OrderPlacedCustomer => ['{first_name}', '{order}', '{currency}', '{total}', '{payment_url}'],
            self::OrderPaidCustomer => ['{first_name}', '{order}', '{currency}', '{total}', '{loyalty_suffix}'],
            self::OrderShippedCustomer => ['{first_name}', '{order}', '{city_suffix}'],
            self::OrderDeliveredCustomer => ['{first_name}', '{loyalty_suffix}'],
            self::OrderFeedbackInvite => ['{first_name}', '{feedback_url}'],
            self::WrappedLink => ['{first_name}', '{year}', '{wrapped_url}'],
            self::ReferralCodeCreated => ['{first_name}', '{promo_code}', '{discount_label}'],
            self::ReferralReward => ['{promo_code}', '{points}', '{balance}'],
        };
    }

    public function placeholderHelp(): string
    {
        return 'Placeholders: '.implode(', ', $this->placeholders());
    }
}
