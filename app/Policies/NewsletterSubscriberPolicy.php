<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Admin;
use App\Models\NewsletterSubscriber;

class NewsletterSubscriberPolicy
{
    public function viewAny(Admin $actor): bool
    {
        return $actor->hasPermissionTo('subscribers.view');
    }

    public function delete(Admin $actor, NewsletterSubscriber $subscriber): bool
    {
        return $actor->hasPermissionTo('subscribers.delete');
    }
}
