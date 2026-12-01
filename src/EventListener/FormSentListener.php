<?php

namespace DVC\FormLead\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Routing\PageFinder;
use Contao\Form;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Schreibt bei jedem abgesendeten Formular mit aktivierter Lead-Protokollierung eine Zeile
 * in eine CSV-Datei (Format wie bisher über das Notification-Center-1-Gateway "file"):
 * "d.m.Y H:i","Formulartitel","Root-Alias","Seitenpfad"
 */
class FormSentListener
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly PageFinder $pageFinder,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        #[Autowire('%dvc_form_lead.file%')]
        private readonly string $leadFile,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    #[AsHook('processFormData')]
    public function logLead(array $submittedData, array $formData, ?array $files, array $labels, Form $form): void
    {
        if (empty($formData['addLead'])) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();
        $page = $this->pageFinder->getCurrentPage();

        if (null !== $page) {
            $page->loadDetails();
        }

        $line = $this->toCsvLine([
            date('d.m.Y H:i'),
            (string) ($formData['title'] ?? $form->title),
            (string) ($page?->rootAlias ?? ''),
            $request ? $request->getPathInfo() : '',
        ]);

        $path = $this->projectDir.'/'.ltrim($this->leadFile, '/');

        try {
            if (!is_dir(\dirname($path))) {
                mkdir(\dirname($path), 0775, true);
            }

            // Bisherige Dateien enden ohne Zeilenumbruch, neue Zeilen werden mit "\n" angehängt
            $prefix = (file_exists($path) && filesize($path) > 0) ? "\n" : '';

            file_put_contents($path, $prefix.$line, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $exception) {
            // Ein Fehler beim Protokollieren darf den Formularversand nicht abbrechen
            $this->logger?->error('Form lead could not be written: '.$exception->getMessage());
        }
    }

    private function toCsvLine(array $values): string
    {
        return implode(',', array_map(static fn (string $value): string => '"'.str_replace('"', '""', $value).'"', $values));
    }
}
