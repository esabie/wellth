<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\WrappedLink;
use App\Support\PhoneNumber;
use App\Support\YearInReview;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

class DispatchWrappedLinks
{
    public function __construct(
        private SendWrappedLink $sendLink,
        private YearInReview $review,
    ) {}

    public function pendingCount(?int $year = null): int
    {
        $year ??= (int) now()->year;

        return $this->phones($year, null, false)->count();
    }

    /**
     * Text wrapped links for the given phones, or every customer who paid this year when phones are omitted.
     *
     * @param  list<string>|null  $onlyPhones
     * @return array{sent: int, skipped: int, failed: int, error: string|null}
     */
    public function handle(?array $onlyPhones = null, bool $resend = false, ?int $year = null): array
    {
        $year ??= (int) now()->year;
        $phones = $this->phones($year, $onlyPhones, $resend);
        $skipped = $this->skippedCount($year, $onlyPhones, $resend);

        $sent = 0;
        $failed = 0;
        $error = null;

        foreach ($phones as $phone) {
            $order = Order::query()
                ->where('customer_phone_normalized', $phone)
                ->whereNotNull('customer_phone')
                ->where('customer_phone', '!=', '')
                ->latest('id')
                ->first();

            if ($order === null) {
                $skipped++;

                continue;
            }

            try {
                $this->sendLink->handle($order, $year);
                $sent++;
            } catch (InvalidArgumentException $exception) {
                $failed++;
                $error ??= $exception->getMessage();
                Log::warning("Wrapped link failed for {$phone}: {$exception->getMessage()}");
            } catch (Throwable $exception) {
                $failed++;
                $error ??= 'The text could not be sent.';
                Log::warning("Wrapped link failed for {$phone}: {$exception->getMessage()}");
            }
        }

        return [
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'error' => $error,
        ];
    }

    /**
     * @param  list<string>|null  $onlyPhones
     * @return Collection<int, string>
     */
    private function phones(int $year, ?array $onlyPhones, bool $resend): Collection
    {
        $phones = $this->review->customerPhones($year);

        if ($onlyPhones !== null) {
            $wanted = $this->normalizePhones($onlyPhones);
            $phones = $phones->intersect($wanted)->values();
        }

        if ($resend) {
            return $phones->values();
        }

        $alreadyInvited = $this->alreadyInvited($year);

        return $phones
            ->reject(fn (string $phone): bool => $alreadyInvited->contains($phone))
            ->values();
    }

    /**
     * @param  list<string>|null  $onlyPhones
     */
    private function skippedCount(int $year, ?array $onlyPhones, bool $resend): int
    {
        if ($onlyPhones === null) {
            if ($resend) {
                return 0;
            }

            return $this->review->customerPhones($year)->count() - $this->phones($year, null, false)->count();
        }

        $wanted = $this->normalizePhones($onlyPhones);

        return $wanted->count() - $this->phones($year, $onlyPhones, $resend)->count();
    }

    /**
     * @param  list<string>  $phones
     * @return Collection<int, string>
     */
    private function normalizePhones(array $phones): Collection
    {
        return collect($phones)
            ->map(fn (string $phone): string => PhoneNumber::normalize($phone))
            ->filter(fn (string $phone): bool => $phone !== '')
            ->unique()
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function alreadyInvited(int $year): Collection
    {
        return WrappedLink::query()
            ->where('year', $year)
            ->whereNotNull('invited_at')
            ->pluck('customer_phone_normalized');
    }
}
