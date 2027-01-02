<?php

declare(strict_types=1);

namespace App\Support\Distribution;

use App\Models\Distribution\DistAgentLevel;
use App\Models\Distribution\DistApplication;
use App\Models\Distribution\DistWithdrawal;
use App\Models\Shop\Customer;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * 分销状态变更邮件通知（异常兜底，不阻断资金与审核主流程）。
 */
final class DistributionNotifier
{
    public static function commissionSettled(int $customerId, string $orderNumber, float $amount): void
    {
        $customer = self::findRecipient($customerId);
        if (! $customer) {
            return;
        }

        $body = sprintf(
            "Hello %s,\n\nYour commission of $%.2f for order %s has settled and is now available for withdrawal.",
            $customer->name ?: 'Partner',
            $amount,
            $orderNumber,
        );
        self::send((string) $customer->email, 'Commission Settled - '.$orderNumber, $body);
    }

    public static function withdrawalPaid(DistWithdrawal $withdrawal): void
    {
        $customer = self::findRecipient((int) $withdrawal->customer_id);
        if (! $customer) {
            return;
        }

        $body = sprintf(
            "Hello %s,\n\nYour withdrawal request %s ($%.2f, net $%.2f) has been marked as paid.\nReference: %s",
            $customer->name ?: 'Partner',
            $withdrawal->number,
            (float) $withdrawal->amount,
            (float) $withdrawal->net_amount,
            (string) ($withdrawal->voucher_note ?: 'N/A'),
        );
        self::send((string) $customer->email, 'Withdrawal Paid - '.$withdrawal->number, $body);
    }

    public static function withdrawalRejected(DistWithdrawal $withdrawal): void
    {
        $customer = self::findRecipient((int) $withdrawal->customer_id);
        if (! $customer) {
            return;
        }

        $body = sprintf(
            "Hello %s,\n\nYour withdrawal request %s ($%.2f) was rejected and the frozen funds have been returned to your available balance.\nReason: %s",
            $customer->name ?: 'Partner',
            $withdrawal->number,
            (float) $withdrawal->amount,
            (string) ($withdrawal->reject_reason ?: 'N/A'),
        );
        self::send((string) $customer->email, 'Withdrawal Rejected - '.$withdrawal->number, $body);
    }

    public static function agentPromoted(Customer $customer, DistAgentLevel $level): void
    {
        if (blank($customer->email)) {
            return;
        }

        $body = sprintf(
            "Hello %s,\n\nCongratulations! Your distributor level has been upgraded to %s (rate %.2f%%).",
            $customer->name ?: 'Partner',
            $level->name,
            (float) $level->rate,
        );
        self::send((string) $customer->email, 'Agent Level Upgraded - '.$level->name, $body);
    }

    public static function applicationReviewed(DistApplication $application): void
    {
        $customer = self::findRecipient((int) $application->customer_id);
        if (! $customer) {
            return;
        }

        $status = strtoupper((string) $application->status);
        $body = sprintf(
            "Hello %s,\n\nYour %s application (#%d) has been %s.\nNote: %s",
            $customer->name ?: 'Partner',
            $application->type,
            (int) $application->id,
            $status,
            (string) ($application->review_note ?: 'N/A'),
        );
        self::send((string) $customer->email, 'Application '.$status, $body);
    }

    private static function findRecipient(int $customerId): ?Customer
    {
        $customer = Customer::query()->find($customerId, ['id', 'name', 'email']);

        return ($customer && filled($customer->email)) ? $customer : null;
    }

    private static function send(string $to, string $subject, string $body): void
    {
        if (trim($to) === '') {
            return;
        }

        try {
            Mail::raw($body, static function ($message) use ($to, $subject): void {
                $message->to($to)->subject($subject);
            });
        } catch (Throwable $e) {
            report($e);
        }
    }
}
