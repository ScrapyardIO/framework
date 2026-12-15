<?php

namespace GeneralPurposeIO\NutsAndBolts;

use Closure;
use GeneralPurposeIO\Contracts\I2C\I2CException;
use GeneralPurposeIO\Contracts\I2C\I2CTransport;
use GeneralPurposeIO\Contracts\I2C\WritesLeadFromMemory;
use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOException;
use GeneralPurposeIO\Contracts\NutsAndBolts\GPIOTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\SegmentKind;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionSegment;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;
use GeneralPurposeIO\Contracts\SPI\SPIException;
use GeneralPurposeIO\Contracts\SPI\SPITransport;

/**
 * A transaction through a bus's own blocking calls, one at a time, for a bus that is no Transacts. SPI holds chip
 * select with select(). What those calls cannot do is refused before anything is sent.
 */
final class TransactionReplay
{
    /** @var list<string> */
    private array $reads = [];

    private function __construct(
        private readonly Transaction $transaction,
    ) {}

    public static function on(GPIOTransport $bus, Transaction $transaction): TransactionOutcome
    {
        $replay = new self($transaction);

        return match (true) {
            $bus instanceof SPITransport => $replay->spi($bus),
            $bus instanceof I2CTransport => $replay->i2c($bus),
            default => throw GPIOException::noTransactions($bus::class),
        };
    }

    private function spi(SPITransport $bus): TransactionOutcome
    {
        $selections = [];
        $selection = 0;

        foreach ($this->transaction->segments() as $position => $segment) {
            if ($segment->kind === SegmentKind::RELEASE) {
                $selection++;

                continue;
            }

            if ($segment->kind === SegmentKind::WRITE_FROM && ! $bus instanceof WritesFromMemory) {
                throw SPIException::cannotWriteFromMemory($bus::class, WritesFromMemory::class);
            }

            if ($segment->kind === SegmentKind::READ_INTO || $segment->kind === SegmentKind::EXCHANGE_INTO) {
                throw SPIException::segmentUnsupported($segment->kind->value, $bus::class);
            }

            $selections[$selection][$position] = $segment;
        }

        foreach ($selections as $segments) {
            $failed_at = $bus->select(fn (): int => $this->firstRefused($segments, fn (TransactionSegment $segment): bool => $this->spiSegment($bus, $segment)));

            if ($failed_at !== -1) {
                return TransactionOutcome::refused($failed_at, $this->reads);
            }
        }

        return TransactionOutcome::completed($this->reads);
    }

    private function spiSegment(SPITransport $bus, TransactionSegment $segment): bool
    {
        return match ($segment->kind) {
            SegmentKind::WRITE => $bus->write($segment->bytes) === $segment->length,
            SegmentKind::WRITE_FROM => $bus->writeFrom([[$segment->from, $segment->length]]) === $segment->length,
            SegmentKind::READ => $this->received($bus->read($segment->length), $segment->length),
            SegmentKind::EXCHANGE => $this->received($bus->transfer($segment->bytes), $segment->length),
            default => $this->aside($segment),
        };
    }

    private function i2c(I2CTransport $bus): TransactionOutcome
    {
        $steps = I2CMessages::of($this->transaction, $bus::class);

        foreach ($steps as $step) {
            if (is_array($step)) {
                $this->ensureReplays($bus, $step);
            }
        }

        $failed_at = $this->firstRefused($steps, fn (array|TransactionSegment $step): bool => is_array($step) ? $this->group($bus, $step) : $this->aside($step));

        return $failed_at === -1 ? TransactionOutcome::completed($this->reads) : TransactionOutcome::refused($failed_at, $this->reads);
    }

    /**
     * A group these calls can send: a write, a read, or a write then a read; memory only in a write on its own,
     * after PHP's bytes.
     *
     * @param  non-empty-list<I2CMessage>  $messages
     */
    private function ensureReplays(I2CTransport $bus, array $messages): void
    {
        if (count($messages) > 2 || (count($messages) === 2 && $messages[0]->reads)) {
            throw I2CException::messagesUnsupported($bus::class);
        }

        foreach ($messages as $message) {
            $from_memory = false;

            foreach ($message->segments as $segment) {
                if ($segment->kind === SegmentKind::READ_INTO) {
                    throw I2CException::segmentUnsupported($segment->kind->value, $bus::class);
                }

                if ($segment->kind === SegmentKind::WRITE && $from_memory) {
                    throw I2CException::messagesUnsupported($bus::class);
                }

                $from_memory = $from_memory || $segment->kind === SegmentKind::WRITE_FROM;
            }

            if (! $from_memory) {
                continue;
            }

            if (count($messages) === 2) {
                throw I2CException::messagesUnsupported($bus::class);
            }

            $contract = $this->lead($message) === '' ? WritesFromMemory::class : WritesLeadFromMemory::class;

            if (! $bus instanceof $contract) {
                throw I2CException::cannotWriteFromMemory($bus::class, $contract);
            }
        }
    }

    /** @param  non-empty-list<I2CMessage>  $messages */
    private function group(I2CTransport $bus, array $messages): bool
    {
        [$first, $second] = [$messages[0], $messages[1] ?? null];

        if ($first->reads) {
            return $this->cut($bus->read($first->length()), $first);
        }

        $lead = $this->lead($first);

        if (! is_null($second)) {
            return $this->cut($bus->writeRead($lead, $second->length()), $second);
        }

        $spans = $this->spans($first);

        return $first->length() === match (true) {
            $spans === [] => $bus->write($lead),
            $lead === '' => $bus->writeFrom($spans),
            default => $bus->writeLeadFrom($lead, $spans),
        };
    }

    private function lead(I2CMessage $message): string
    {
        return implode('', array_map(fn (TransactionSegment $segment): string => $segment->bytes, $message->segments));
    }

    /** @return list<array{int, int}> */
    private function spans(I2CMessage $message): array
    {
        $spans = [];

        foreach ($message->segments as $segment) {
            if ($segment->kind === SegmentKind::WRITE_FROM) {
                $spans[] = [$segment->from, $segment->length];
            }
        }

        return $spans;
    }

    /** One message's bytes, handed back to the read() segments it joined. */
    private function cut(array|false $bytes, I2CMessage $message): bool
    {
        if ($bytes === false || count($bytes) !== $message->length()) {
            return false;
        }

        $at = 0;

        foreach ($message->segments as $segment) {
            $this->received(array_slice($bytes, $at, $segment->length), $segment->length);
            $at += $segment->length;
        }

        return true;
    }

    private function received(array|false $bytes, int $length): bool
    {
        if ($bytes === false || count($bytes) !== $length) {
            return false;
        }

        $this->reads[] = Bytes::array2bytes($bytes);

        return true;
    }

    /** What happens beside the bus. */
    private function aside(TransactionSegment $segment): bool
    {
        $segment->kind === SegmentKind::LINE ? $segment->line->write($segment->level) : usleep($segment->microseconds);

        return true;
    }

    /**
     * @template TStep
     *
     * @param  array<int, TStep>  $steps  by position
     * @param  Closure(TStep): bool  $run
     * @return int the position of the step the bus refused; -1 for none
     */
    private function firstRefused(array $steps, Closure $run): int
    {
        foreach ($steps as $position => $step) {
            if (! $run($step)) {
                return $position;
            }
        }

        return -1;
    }
}
