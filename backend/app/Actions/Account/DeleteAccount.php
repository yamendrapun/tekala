<?php

namespace App\Actions\Account;

use App\Actions\Orders\CancelOrder;
use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeleteAccount
{
    public function __construct(private readonly CancelOrder $cancelOrder) {}

    /**
     * Deletes the account with its addresses, reviews and votes. The database does this
     * together with the account. Orders stay for the books, without a link to a person's
     * account.
     *
     * @throws ConflictHttpException
     */
    public function handle(User $user): void
    {
        // Otherwise the shop could lose its only admin
        if ($user->is_admin) {
            throw new ConflictHttpException(__('shop.admin_stays'));
        }

        // Also closes the payment pages, so that nobody pays without an account
        foreach ($user->orders()->where('status', OrderStatus::Pending)->get() as $order) {
            $this->cancelOrder->handle($order);
        }

        DB::transaction(function () use ($user): void {
            // While this is locked, the database accepts no new order for the account
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            // Paid orders still need an address for emails, for example about a refund
            if ($user->orders()->whereIn('status', [OrderStatus::Pending, OrderStatus::Paid])->exists()) {
                throw new ConflictHttpException(__('shop.order_is_open'));
            }

            $user->delete();
        });
    }
}
