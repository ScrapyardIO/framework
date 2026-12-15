<?php

namespace ScrapyardIO\Tests\Fixtures;

use GeneralPurposeIO\Contracts\I2C\WritesLeadFromMemory;
use GeneralPurposeIO\Contracts\NutsAndBolts\WritesFromMemory;
use GeneralPurposeIO\I2C\I2CTransport;

/** Records every message it is asked to send; answers reads with zeros. A send from memory logs its lead in hex and its spans as address+length, and reads nothing. */
final class FakeI2CTransport extends I2CTransport implements WritesFromMemory, WritesLeadFromMemory
{
    /** @var list<string> every message any fake slave sent, "<bus>:<address>:<hex>", oldest first */
    public static array $log = [];

    /** @var list<string> */
    public array $writes = [];

    public bool $released = false;

    /** Bytes, in hex, whose write this slave does not acknowledge. */
    public ?string $refuses = null;

    public function __construct(
        int $address,
        public readonly FakeI2CHandle $bus,
    ) {
        parent::__construct($address);
    }

    public function handle(): FakeI2CHandle
    {
        return $this->bus;
    }

    public function probe(): bool
    {
        $this->ensureOpen();
        $this->awaitTurn();

        return ! $this->bus->closed;
    }

    public function read(int $len): array|false
    {
        $this->ensureOpen();
        $this->ensureFits($len);
        $this->awaitTurn();

        return array_fill(0, $len, 0);
    }

    public function write(array|string $data): int
    {
        $bytes = is_array($data) ? array2bytes($data) : $data;

        $this->ensureOpen();
        $this->ensureFits(strlen($bytes));
        $this->awaitTurn();

        $this->record($bytes);

        return bin2hex($bytes) === $this->refuses ? -1 : strlen($bytes);
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        $bytes = is_array($bytes_to_write) ? array2bytes($bytes_to_write) : $bytes_to_write;

        $this->ensureOpen();
        $this->ensureFits(strlen($bytes));
        $this->ensureFits($bytes_to_read);
        $this->awaitTurn();

        $this->record($bytes);

        return array_fill(0, $bytes_to_read, 0);
    }

    public function bulkWrite(array|string $messages): array|false
    {
        $this->ensureOpen();

        $chunks = static::normalizeBulkMessages($messages);

        foreach ($chunks as $chunk) {
            $this->ensureFits(strlen($chunk));
        }

        $this->awaitTurn();

        foreach ($chunks as $chunk) {
            $this->record($chunk);
        }

        return array_map('strlen', $chunks);
    }

    public function writeFrom(array $spans): int
    {
        $this->ensureOpen();
        $this->awaitTurn();
        self::$log[] = "{$this->bus->device}:{$this->address}:writeFrom:".implode(',', array_map(fn (array $span): string => "{$span[0]}+{$span[1]}", $spans));

        return array_sum(array_column($spans, 1));
    }

    public function writeLeadFrom(array|string $lead, array $spans): int
    {
        $bytes = is_array($lead) ? array2bytes($lead) : $lead;

        $this->ensureOpen();
        $this->ensureFits(strlen($bytes) + array_sum(array_column($spans, 1)));
        $this->awaitTurn();
        self::$log[] = "{$this->bus->device}:{$this->address}:writeLeadFrom:".bin2hex($bytes).':'.implode(',', array_map(fn (array $span): string => "{$span[0]}+{$span[1]}", $spans));

        return strlen($bytes) + array_sum(array_column($spans, 1));
    }

    protected function release(): void
    {
        $this->released = true;
    }

    private function record(string $bytes): void
    {
        $this->writes[] = $bytes;
        self::$log[] = "{$this->bus->device}:{$this->address}:".bin2hex($bytes);
    }
}
