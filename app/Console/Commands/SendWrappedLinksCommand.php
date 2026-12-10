<?php

namespace App\Console\Commands;

use App\Actions\SendWrappedLink;
use App\Models\Order;
use App\Models\WrappedLink;
use App\Support\YearInReview;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

#[Signature('wrapped:send-links {--year= : Calendar year to send, defaulting to this year} {--dry-run : List customers without texting them} {--limit=500 : Maximum customers to process} {--resend : Include customers who already received a link}')]
#[Description('Text each customer a private link to their year in review')]
class SendWrappedLinksCommand extends Command
{
    public function handle(SendWrappedLink $sendLink, YearInReview $review): int
    {
        $year = $this->option('year') !== null && $this->option('year') !== ''
            ? (int) $this->option('year')
            : (int) now()->year;
        $limit = max(1, (int) $this->option('limit'));
        $dryRun = (bool) $this->option('dry-run');
        $resend = (bool) $this->option('resend');

        $phones = $review->customerPhones($year);

        if (! $resend) {
            $alreadyInvited = WrappedLink::query()
                ->where('year', $year)
                ->whereNotNull('invited_at')
                ->pluck('customer_phone_normalized');

            $phones = $phones
                ->reject(fn (string $phone): bool => $alreadyInvited->contains($phone))
                ->values();
        }

        $phones = $phones->take($limit);

        if ($phones->isEmpty()) {
            Log::info($dryRun
                ? "Wrapped link dry-run found no customers for {$year}."
                : "No wrapped links to send for {$year}.");

            $this->info("No customers need a wrapped link for {$year}.");

            return self::SUCCESS;
        }

        Log::info(($dryRun ? 'Wrapped link dry-run would text' : 'Sending wrapped links to')
            ." {$phones->count()} customer(s) for {$year}.");

        $this->info(($dryRun ? 'Would text' : 'Texting')." {$phones->count()} customer(s).");

        $sent = 0;
        $failed = 0;

        foreach ($phones as $phone) {
            $order = Order::query()
                ->where('customer_phone_normalized', $phone)
                ->whereNotNull('customer_phone')
                ->where('customer_phone', '!=', '')
                ->latest('id')
                ->first();

            if ($order === null) {
                continue;
            }

            if ($dryRun) {
                $this->line("{$order->customer_phone} · {$order->customer_name}");

                continue;
            }

            try {
                $sendLink->handle($order, $year);
                $sent++;
                $this->line("Sent · {$order->customer_phone}");
            } catch (InvalidArgumentException|Throwable $exception) {
                $failed++;
                Log::warning("Wrapped link failed for {$phone}: {$exception->getMessage()}");
                $this->error("Failed · {$order->customer_phone}: {$exception->getMessage()}");
            }
        }

        if (! $dryRun) {
            Log::info("Finished wrapped links for {$year}: sent {$sent}, failed {$failed}.");
            $this->info("Done. Sent {$sent}, failed {$failed}.");
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
