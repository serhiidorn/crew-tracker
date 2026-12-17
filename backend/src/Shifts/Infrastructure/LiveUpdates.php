<?php

declare(strict_types=1);

namespace App\Shifts\Infrastructure;

use App\Shifts\Contract\ShiftMarked;
use App\Shifts\Contract\ShiftsChanged;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Tells open admin pages to refresh. The message carries no data:
 * the API returns it after checking which crew the viewer may see.
 */
final readonly class LiveUpdates
{
    public const string TOPIC = 'shifts';

    public function __construct(private HubInterface $hub)
    {
    }

    #[AsMessageHandler]
    public function onMark(ShiftMarked $event): void
    {
        $this->ping();
    }

    #[AsMessageHandler]
    public function onChange(ShiftsChanged $event): void
    {
        $this->ping();
    }

    private function ping(): void
    {
        $this->hub->publish(new Update(self::TOPIC, '{}', private: true));
    }
}
