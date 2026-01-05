<?php

namespace App\MessageHandler;

use App\Message\RecipePDFMessage;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsMessageHandler]
final class RecipePDFMessageHandler
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/pdfs')]
        private readonly string $path,
        private readonly UrlGeneratorInterface $urlGenerator,
        #[Autowire('%env(APP_BASE_URL)%')]
        private readonly string $baseUrl,
        #[Autowire('%app.gotenberg_endpoint%')]
        private readonly string $gotenbergEndpoint
    )
    {
    }

    public function __invoke(RecipePDFMessage $message): void
    {
        // Generate the relative path and combine it with the base URL
        // This ensures the URL is accessible from Docker containers
        $path = $this->urlGenerator->generate('recipe.show', ['id' => $message->getId()]);
        $url = $this->baseUrl . $path;

        $process = new Process([
            'curl',
            '--request',
            'POST',
            $this->gotenbergEndpoint,
            '--form',
            'url=' . $url,
            '-o',
            sprintf("%s/%s.pdf", $this->path, $message->getId())
        ]);

        $process->run();
        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }
    }
}
