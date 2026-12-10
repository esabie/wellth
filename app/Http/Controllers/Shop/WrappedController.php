<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\WrappedLink;
use App\Support\YearInReview;
use Inertia\Inertia;
use Inertia\Response;

class WrappedController extends Controller
{
    public function show(string $token, YearInReview $review): Response
    {
        $link = WrappedLink::query()->where('token', $token)->firstOrFail();
        $found = $review->forPhone($link->customer_phone_normalized, $link->year);

        abort_if($found === null, 404);

        return Inertia::render('Wrapped/Story', [
            'review' => $found,
        ]);
    }
}
