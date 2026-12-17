<?php

declare(strict_types=1);

namespace App\Demo;

use App\Identity\Contract\PersonDirectory;
use App\Identity\Infrastructure\InitDataVerifier;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\When;

/** Opens the Mini App in an ordinary browser with a properly signed initData. Development only. */
#[When('dev')]
#[AsCommand('demo:link', 'Prints a signed Mini App link for a demo worker')]
final readonly class MiniAppLinkCommand
{
    public function __construct(
        private PersonDirectory $people,
        private InitDataVerifier $signer,
        private ClockInterface $clock,
        #[Autowire(env: 'DEFAULT_URI')] private string $baseUrl,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[Argument('Part of the name')] string $name = ''): int
    {
        foreach ($this->people->all() as $person) {
            if (null === $person->telegramId || !$person->isWorker() || ('' !== $name && !str_contains(mb_strtolower($person->name), mb_strtolower($name)))) {
                continue;
            }
            $fields = [
                'auth_date' => (string) $this->clock->now()->getTimestamp(),
                'user' => json_encode(['id' => $person->telegramId, 'first_name' => $person->name], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE),
            ];
            $fields['hash'] = $this->signer->sign($fields);
            $io->writeln($this->baseUrl.'/app/#'.http_build_query([
                'tgWebAppData' => http_build_query($fields, encoding_type: \PHP_QUERY_RFC3986),
                'tgWebAppVersion' => '8.0',
                'tgWebAppPlatform' => 'tdesktop',
            ], encoding_type: \PHP_QUERY_RFC3986));

            return Command::SUCCESS;
        }
        $io->error('Nobody found');

        return Command::FAILURE;
    }
}
