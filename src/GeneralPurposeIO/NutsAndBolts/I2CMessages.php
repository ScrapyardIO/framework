<?php

namespace GeneralPurposeIO\NutsAndBolts;

use GeneralPurposeIO\Contracts\I2C\I2CException;
use GeneralPurposeIO\Contracts\I2C\I2CMessageLimit;
use GeneralPurposeIO\Contracts\NutsAndBolts\SegmentKind;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionSegment;

/** How a transaction's segments become I2C messages. Every I2C bus cuts them here, so they mean the same on each. */
final class I2CMessages
{
    /**
     * The transaction as steps, by the position of each one's first segment. A list of messages is one group: a
     * START, a repeated START between messages, and a STOP. A segment is a line or a wait between groups. A
     * release() leaves no step of its own: it ends a group.
     *
     * @param  string  $transport  the bus's class, so a refusal names it
     * @return array<int, non-empty-list<I2CMessage>|TransactionSegment>
     *
     * @throws I2CException for a full-duplex segment, or a message longer than the bus takes
     */
    public static function of(Transaction $transaction, string $transport): array
    {
        $steps = [];
        $group = null;

        foreach ($transaction->segments() as $position => $segment) {
            if ($segment->kind->exchanges()) {
                throw I2CException::segmentUnsupported($segment->kind->value, $transport);
            }

            if ($segment->kind->writes() || $segment->kind->reads()) {
                $group ??= $position;
                $steps[$group][$position] = $segment;

                continue;
            }

            $group = null;

            if ($segment->kind !== SegmentKind::RELEASE) {
                $steps[$position] = $segment;
            }
        }

        return array_map(fn (array|TransactionSegment $step): array|TransactionSegment => is_array($step) ? self::joined($step) : $step, $steps);
    }

    /**
     * @param  non-empty-array<int, TransactionSegment>  $segments
     * @return non-empty-list<I2CMessage>
     */
    private static function joined(array $segments): array
    {
        $runs = [];
        $last = null;

        foreach ($segments as $position => $segment) {
            if ($segment->kind->reads() !== $last) {
                $runs[] = [];
                $last = $segment->kind->reads();
            }

            $runs[array_key_last($runs)][$position] = $segment;
        }

        return array_map(self::message(...), $runs);
    }

    /** @param  non-empty-array<int, TransactionSegment>  $segments */
    private static function message(array $segments): I2CMessage
    {
        $message = new I2CMessage($segments[array_key_first($segments)]->kind->reads(), $segments);

        if ($message->length() > I2CMessageLimit::BYTES->value) {
            throw I2CException::messageTooLong($message->length());
        }

        return $message;
    }
}
