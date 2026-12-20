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
            if ($record instanceof User && $record->isStaff()) {
                $prefix = 'ESY-SP-'.now()->format('y').'-';
                $last = User::where('user_id', 'like', $prefix.'%')->orderByRaw('length(user_id) desc')->orderByDesc('user_id')->lockForUpdate()->value('user_id');
                $record->user_id = $prefix.sprintf('%03d', $last ? (int) substr($last, strlen($prefix)) + 1 : 1);

                return;
            }
            if (! $record->getIncrementing() && ($record instanceof User || $record instanceof AnamnesisAttachment) && ! $record->getKey()) {
                $record->setAttribute($record->getKeyName(), ($record instanceof User ? 'ESY-U-' : 'ESY-A-').Str::ulid());
            }
        });
    }
}
