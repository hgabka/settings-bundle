<?php

namespace Hgabka\SettingsBundle\Import;

/**
 * What an import of redirects did.
 */
final class RedirectImportResult
{
    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    /** @var list<array{line: int, message: string}> the rows left out; the message is a translation key */
    public array $errors = [];

    public function error(int $line, string $message): void
    {
        $this->errors[] = ['line' => $line, 'message' => 'hg_settings.redirect_import.error.' . $message];
    }
}
