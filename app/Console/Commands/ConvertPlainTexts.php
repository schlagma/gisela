<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * One-time conversion of texts from before the introduction of flux:editor.
 * Can be removed once it has been run in production.
 */
#[Signature('app:convert-plain-texts {--dry-run : Show the changes without saving them}')]
#[Description('Convert plain texts to the HTML format of the editor')]
class ConvertPlainTexts extends Command
{
    /**
     * Columns edited with flux:editor. Texts of groups, places and categories
     * are still plain text.
     *
     * @var array<literal-string, list<literal-string>>
     */
    private const array COLUMNS = [
        'items' => ['description', 'condition'],
        'lending_requests' => ['project_description', 'notes', 'reject_reason'],
        'lending_messages' => ['text'],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $count = DB::transaction(fn (): int => $this->convert($dryRun));

        $this->info($dryRun ? "{$count} texts would be converted." : "{$count} texts converted.");

        return self::SUCCESS;
    }

    private function convert(bool $dryRun): int
    {
        $count = 0;

        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                foreach (DB::table($table)->whereNotNull($column)->orderBy('id')->pluck($column, 'id') as $id => $text) {
                    $text = (string) $text;
                    $html = $this->toHtml($text);

                    if ($html === $text) {
                        continue;
                    }

                    $count++;

                    if ($dryRun) {
                        $this->line("{$table}.{$column} #{$id}");
                        $this->output->writeln(['- '.$text, '+ '.$html, ''], OutputInterface::OUTPUT_RAW);
                    } else {
                        DB::table($table)->where('id', $id)->update([$column => $html]);
                    }
                }
            }
        }

        return $count;
    }

    private function toHtml(string $text): string
    {
        // The editor puts all text into block elements
        if (trim($text) === '' || preg_match('/<(p|ul|ol|li|h[1-6]|blockquote|div|table|pre)\b[^>]*>/i', $text)) {
            return $text;
        }

        // Line breaks may have been entered as HTML, with or without a newline after them
        $text = (string) preg_replace('/<br\s*\/?>(\r\n|\r|\n)?/i', "\n", $text);
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));

        // Keep inline HTML and entities, which have been output unescaped so far
        if (! preg_match('/<\/(a|b|strong|i|em|u|s|sup|sub|span)>/i', $text)) {
            $text = htmlspecialchars($text, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        }

        // The editor uses these elements, others are removed on output
        $text = (string) preg_replace(['/<(\/?)b>/i', '/<(\/?)i>/i'], ['<$1strong>', '<$1em>'], $text);

        $paragraphs = preg_split('/\n[^\S\n]*\n\s*/', $text) ?: [];

        return implode('', array_map(
            static fn (string $paragraph): string => '<p>'.str_replace("\n", '<br>', $paragraph).'</p>',
            $paragraphs,
        ));
    }
}
