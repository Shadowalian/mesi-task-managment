<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class SequenceGenerator
{
    /**
     * Generate a sequential number like BR-2508-0001.
     *
     * @param  callable(): int  $resolveLastSequence
     */
    public function next(string $prefix, callable $resolveLastSequence): string
    {
        return DB::transaction(function () use ($prefix, $resolveLastSequence): string {
            $sequence = $resolveLastSequence() + 1;

            return sprintf('%s-%04d', $prefix, $sequence);
        });
    }

    public function monthlyPrefix(string $code): string
    {
        return sprintf('%s-%s', strtoupper($code), now()->format('ym'));
    }
}
