<?php

namespace App\Models;

use Illuminate\Support\Str;

trait UsesBusinessKey
{
    public function initializeUsesBusinessKey(): void
    {
        if (config('app.business_keys')) {
            $this->setKeyName(match (static::class) {
                User::class => 'user_id',
                Customer::class => 'member_id',
                AnamnesisAttachment::class => 'attachment_id',
                default => 'code',
            });
            $this->setKeyType('string');
            $this->setIncrementing(false);
        }
    }

    protected static function bootUsesBusinessKey(): void
    {
        static::creating(function (self $record): void {
            if (! $record->getIncrementing() && ($record instanceof User || $record instanceof AnamnesisAttachment) && ! $record->getKey()) {
                $record->setAttribute($record->getKeyName(), ($record instanceof User ? 'ESY-U-' : 'ESY-A-').Str::ulid());
            }
        });
    }
}
