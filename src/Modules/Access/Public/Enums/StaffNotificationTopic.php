<?php

declare(strict_types=1);

namespace Modules\Access\Public\Enums;

/**
 * What a staff member can be notified about (handoff §7.6), each by email and in the panel. Ops
 * sends the notifications later and reads the preferences through AccessApi.
 */
enum StaffNotificationTopic: string
{
    case NewOrders = 'NEW_ORDERS';
    case CompanyApplications = 'COMPANY_APPLICATIONS';
    case LowStock = 'LOW_STOCK';
    case CampaignExpiry = 'CAMPAIGN_EXPIRY';
    /** A store's reads need someone: a sale stopped, a discount skipped, a read failed (amendment 71). */
    case SyncProblems = 'SYNC_PROBLEMS';
    /** The payment gateway's key expires in 30, 7 or 1 days, or MyFatoorah refused it; Super Admins only (amendment 78). */
    case PaymentProblems = 'PAYMENT_PROBLEMS';
    /** A customer asked for a return (amendment 82). */
    case Returns = 'RETURNS';
    /** A bank transfer unchecked 72 hours after its receipt, or a payment not accepted - a refund owed (amendment 84). */
    case PaymentsToCheck = 'PAYMENTS_TO_CHECK';
    /** A dealership's order email could not be sent: send it the order's PDF by hand (amendment 104; ops.md §1.6 S11). */
    case DealershipEmails = 'DEALERSHIP_EMAILS';
}
