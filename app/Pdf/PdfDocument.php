<?php

namespace App\Pdf;

use Com\Tecnick\Pdf\Tcpdf;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Illuminate\Support\Facades\Cache;

/**
 * Base class of the PDF documents GISELA produces. The page is drawn directly
 * with tc-lib-pdf instead of rendering an HTML template through a CSS layout
 * engine, so every PDF of the application shares one layout system: the page
 * frame, the vertical rhythm, the palette, the two type families, PDF/UA-2
 * tagging, bookmarks and page numbers.
 *
 * Adapted from ref-it/helga (App\Support\PlanPdfRenderer)
 *
 * Besides the generic machinery it offers the building blocks the concrete
 * documents are made of: a title, section headings, plain paragraphs, the
 * rich text fields from flux:editor, a key-value block and a data table.
 *
 * All positions are in millimetres, matching the DIN 5008 margins the print
 * layout is designed around (see self::MARGIN_LEFT for the punch hole edge).
 *
 * A cell of a key-value block or of a table is either a plain string or
 * array{html: string} for rich text, which goes through the rich text renderer.
 * A table column is either fitted to its content ('fit' => true, for dates,
 * numbers and amounts) or flexible, with a minimum width hint in mm at
 * TABLE_FONT_SIZE ('min') and a share of the spare width ('weight').
 *
 * @phpstan-type RichWord array{text: string, style: string, underline: bool, strike: bool, href: string, break: bool, space: bool}
 * @phpstan-type MeasuredWord array{text: string, style: string, underline: bool, strike: bool, href: string, break: bool, space: bool, width: float}
 * @phpstan-type RichBlock array{tag: string, list: int, quote: int, quoteIndent: float, ordered: bool, marker: string, indent: float, words: list<RichWord>}
 * @phpstan-type Cell string|array{html: string}
 * @phpstan-type Column array{key: string, label: string, fit?: bool, weight?: float, min?: float, align?: string}
 * @phpstan-type PlacedColumn array{key: string, label: string, x: float, width: float, align: string}
 */
abstract class PdfDocument
{
    /**
     * Base unit of the vertical rhythm, in mm - 5pt. Every gap between blocks
     * is a whole multiple of it, so the spacings relate to each other instead
     * of each having been tuned on its own.
     *
     * Spacing inside a line or a cell is deliberately off this grid -
     * LINE_SPACING, HEAD_PADDING_BOTTOM and CELL_PADDING are measured against
     * the type, not against the rhythm of the blocks.
     *
     * Headings take more space above than below, so that a heading binds to
     * what follows it rather than floating between two blocks.
     */
    protected const float SPACE = 1.75;

    /**
     * The page frame, all four of it from DIN 5008: 25mm left (the norm's
     * 24.1mm rounded up, which is also what lets a hole punch miss the text),
     * 20mm top, and the values the norm recommends for the two it only sets a
     * minimum for - 20mm right and 25mm bottom.
     *
     * That leaves both pairs standing 5:4, horizontally as well as
     * vertically, with the wider one to the left and to the foot: the text
     * block sits a little above the middle of the sheet, which is where it
     * has to sit to look centred, and it keeps clear of the punch edge.
     *
     * Unlike the block spacings these are deliberately off the SPACE grid: a
     * margin is a proportion, set once per page, while gaps add up down the
     * page and have to stay commensurable.
     */
    protected const float MARGIN_LEFT = 25.0;

    protected const float MARGIN_RIGHT = 20.0;

    protected const float MARGIN_TOP = 20.0;

    /**
     * Also what leaves the page number strip room below the text area with
     * air on both sides of it - at 15mm the footer had to sit 7mm from the
     * paper edge, which is past where many printers stop printing.
     */
    protected const float MARGIN_BOTTOM = 25.0;

    /** Distance from the bottom paper edge to the bottom of the page number. */
    protected const float FOOTER_EDGE_GAP = 10.0;

    protected const float CELL_PADDING = 2.0;

    /** Font size of body text, rich text fields and the key-value block, in pt. */
    protected const float BODY_FONT_SIZE = 10.0;

    /**
     * Font size of a data table, in pt - the column labels and the body cells
     * alike. One size for both keeps a row from reading louder than the head
     * above it.
     */
    protected const float TABLE_FONT_SIZE = 10.0;

    /**
     * Padding below the column header labels, in mm. There is deliberately
     * none above: the table has no top edge, so any padding there merges with
     * the block gap above it and reads as a hole rather than as padding. The
     * label's own line box already leaves a little air over the capitals.
     */
    protected const float HEAD_PADDING_BOTTOM = 1.2;

    /**
     * Extra space between the wrapped lines of a text cell, in mm. Applied to
     * drawing and measuring alike - a value used for only one of the two would
     * make the row borders miss the text they enclose.
     */
    protected const float LINE_SPACING = 0.8;

    /**
     * Space after a text block, in mm. Has to stay clearly larger than the
     * gap LINE_SPACING leaves between the lines inside a block (0.8mm), or a
     * block boundary reads as just another wrapped line.
     */
    protected const float PARAGRAPH_GAP = 2 * self::SPACE;

    /** Space between two blocks of a section, e.g. two messages. */
    protected const float BLOCK_GAP = 4 * self::SPACE;

    /**
     * Space before a section heading - twice the block gap, so a section reads
     * as a section break rather than as one more block. Suppressed at the very
     * top of a page, where it would look like a stray gap.
     */
    protected const float SECTION_GAP = 8 * self::SPACE;

    /**
     * The palette, taken from the Tailwind theme the rest of the application
     * is built on, so that a record on screen and the same record on paper
     * are recognisably one document. sky-700 is the accent of the interface.
     *
     * Tailwind 4 keeps its palette in oklch, which a PDF cannot carry: these
     * are the sRGB values of those entries - not hand-picked approximations.
     */
    protected const string COLOR_BLACK = '#000000';

    protected const string COLOR_SKY_700 = '#0069a8';

    protected const string COLOR_ZINC_500 = '#71717b';

    protected const string COLOR_ZINC_600 = '#52525c';

    protected const string COLOR_ZINC_700 = '#3f3f46';

    /** Grey shared by every rule in the document. */
    protected const string RULE_COLOR = self::COLOR_ZINC_500;

    /** Width of a hairline between rows, in mm. */
    protected const float HAIRLINE = 0.1;

    /** Width of a rule that closes a block, such as the one under a table head, in mm. */
    protected const float RULE_WIDTH = 0.18;

    /**
     * Width of the bar beside a block quote, in mm. Heavier than the hairlines
     * that separate the blocks of the document, because this one marks a span
     * of text rather than a boundary between two.
     */
    protected const float QUOTE_RULE_WIDTH = 0.6;

    /**
     * Heading sizes in pt, one ladder so the steps stay visible next to each
     * other: document title, section, sub-section. Even 3pt steps keep the
     * title clearly above a section without letting it dominate an A4 page,
     * and the bottom rung stays above the 10-11pt body text it labels.
     */
    protected const float HEADING_SIZE_TITLE = 18.0;

    protected const float HEADING_SIZE_SECTION = 15.0;

    protected const float HEADING_SIZE_SUBSECTION = 12.0;

    /**
     * Width of the label column of a key-value block, in mm. Wide enough for
     * the longest labels of both locales on one or two lines.
     */
    protected const float KEY_VALUE_LABEL_WIDTH = 45.0;

    /**
     * Indent of a list item inside a rich text field, in mm. Four units, so an
     * indented run reads as one step in rather than as its own column.
     */
    protected const float RICH_INDENT = 4 * self::SPACE;

    /**
     * Indent of a block quote, in mm - two units, half of what a list item
     * takes. A list needs room for its marker beside the text; a quote only
     * has to clear its bar.
     */
    protected const float QUOTE_INDENT = 2 * self::SPACE;

    /**
     * How far a word gap may be stretched to justify a line, as a multiple of
     * its natural width. Beyond that the line is left ragged: a line that had
     * to break early - because the next word is a URL too wide to share it -
     * would otherwise take the whole remainder into two or three gaps and
     * read far worse than an uneven right edge.
     */
    protected const float RICH_MAX_STRETCH = 2.0;

    /**
     * Colour of a link's text, wherever one appears. It carries 5.85:1 against
     * the paper, so it clears the 4.5:1 WCAG AA asks of body text, and 3.59:1
     * against the black around it, which is what WCAG wants where a link
     * inside running text is told apart by colour (technique G183 asks 3:1).
     */
    protected const string LINK_COLOR = self::COLOR_SKY_700;

    /**
     * The two families the document is set in. Headings take the serif, so
     * they read as a different voice from the content rather than only a
     * larger size of it; everything else stays sans, where the disambiguation
     * of l/1/I and 0/O in inventory numbers and e-mail addresses matters more
     * than the character of the face.
     *
     * Both are SIL OFL 1.1. See resources/fonts/README.md for how the
     * definitions are generated.
     */
    protected const string FONT_SANS = 'adwaitasans';

    protected const string FONT_SERIF = 'merriweather';

    /**
     * TeX hyphenation pattern file per locale, relative to
     * resources/hyphenation. Without these, a long compound overflows its
     * column instead of breaking - and justified text pulls its word spaces
     * apart to almost twice the normal width to fill the line.
     */
    protected const array HYPHENATION_PATTERNS = [
        'de' => 'hyph-de-1996.tex',
        'en' => 'hyph-en-us.tex',
    ];

    protected Tcpdf $pdf;

    protected float $pageWidth;

    protected float $pageHeight;

    protected float $contentWidth;

    /** Vertical cursor, in mm from the top of the current page. */
    protected float $cursorY;

    /** 'P' or 'L' - every page of a document has the same orientation. */
    private string $orientation = 'P';

    /**
     * Hyphenation patterns for this render, so they can be switched off around
     * the fields that must not be hyphenated.
     *
     * @var array<string, string>
     */
    private array $hyphenPatterns = [];

    /**
     * Natural height of one line per font size, in mm. Keyed by size, because
     * measuring a reference string each time would cost a layout pass per line.
     *
     * @var array<string, float>
     */
    private array $lineHeightCache = [];

    /** Counts the lists in a rich text field, so consecutive items share one L element. */
    private int $richListId = 0;

    /** Counts the block quotes in a rich text field, so their blocks share one BlockQuote element. */
    private int $richQuoteId = 0;

    /** @var array<string, float> Space width per style and size, in mm. */
    private array $richSpaceWidths = [];

    /** Left edge of the rich text field being laid out, in mm. */
    private float $richX = self::MARGIN_LEFT;

    /** Width of the rich text field being laid out, in mm. */
    private float $richWidth = 0.0;

    /**
     * Cell padding of the table being laid out, in mm. It scales with the
     * table's font size, so a dense list set smaller does not spend its
     * narrow columns on padding.
     */
    private float $cellPadding = self::CELL_PADDING;

    /**
     * Horizontal cell padding of the table being laid out, in mm. It shrinks
     * faster than the type: in a dense table set small the padding beside
     * every column adds up to a column of its own, while the vertical one
     * keeps the rows apart.
     */
    private float $cellPaddingX = self::CELL_PADDING;

    /**
     * Spacing of the rich text field being laid out: the indent of a list
     * item and of a block quote, the gap between two blocks, and the width of
     * the quote bar - see richSpacing().
     */
    private float $richIndent = self::RICH_INDENT;

    private float $quoteIndent = self::QUOTE_INDENT;

    private float $richGap = self::PARAGRAPH_GAP;

    private float $quoteRuleWidth = self::QUOTE_RULE_WIDTH;

    /** Whether the lines of the rich text field being laid out are justified. */
    private bool $richJustify = true;

    /**
     * Starts the document: creates the PDF, sets its metadata and opens the
     * first page.
     *
     * @param  string  $title  what the document is called, for the viewer and
     *                         for whoever hears it read out
     * @param  string  $orientation  'P' for portrait, 'L' for landscape A4
     */
    protected function begin(string $title, string $orientation = 'P'): void
    {
        // 'pdfua2' turns on tagged output: every call below that writes text
        // attaches it to the open structure element, so the document carries a
        // real reading order and table semantics instead of loose glyphs.
        // PDF/UA-2 (ISO 14289-2) also raises the file to PDF 2.0 and adds the
        // PDF 2.0 structure namespace to the tag tree. The two parts are
        // mutually exclusive declarations, not a superset: a UA-2 file fails
        // veraPDF's ua1 profile on the file header and on pdfuaid:part. EN 301
        // 549 and BITV 2.0 name ISO 14289-1, so if a procurement requirement
        // ever asks for UA-1 by name, this is the one line to change back.
        // Subsetting embeds only the glyphs actually used, which keeps the
        // output small instead of carrying the whole face.
        // allowedPaths replaces the library's own defaults rather than adding
        // to them, so the font directory has to be listed alongside the
        // hyphenation one or the faces stop being found
        $this->pdf = new Tcpdf('mm', true, true, true, 'pdfua2', null, [
            'allowedPaths' => [resource_path('fonts'), resource_path('hyphenation')],
        ]);
        $this->lineHeightCache = [];
        $this->richSpaceWidths = [];
        $this->richListId = 0;
        $this->richQuoteId = 0;
        $this->orientation = $orientation;

        $this->pdf->setCreator('GISELA');

        // the title is what a screen reader announces for the document, and
        // PDF/UA mode makes the viewer show it instead of the file name
        $this->pdf->setTitle($title);
        $this->pdf->setLanguage(str_replace('_', '-', app()->getLocale()));

        $this->hyphenPatterns = $this->hyphenationPatterns();
        $this->breakMode(true);

        $page = $this->pdf->addPage(['format' => 'A4', 'orientation' => $this->orientation]);
        $this->pageWidth = $page['width'];
        $this->pageHeight = $page['height'];
        $this->contentWidth = $this->pageWidth - self::MARGIN_LEFT - self::MARGIN_RIGHT;
        $this->cursorY = self::MARGIN_TOP;

        // No Document tag of our own: the library writes one unconditionally
        // under StructTreeRoot and parents every element that is nobody's
        // child to it, so opening a second one only nested the whole tree a
        // level deeper.
    }

    /**
     * Finishes the document and returns the PDF bytes.
     */
    protected function finish(): string
    {
        // once every page exists, the total is known and the footer can be
        // stamped onto each one - no second render pass needed
        $this->drawPageNumbers();

        return $this->pdf->getOutPDFString();
    }

    /**
     * Hyphenation patterns for the current locale, or an empty array when the
     * locale has none. Parsing the pattern file costs ~35ms and its result is
     * the same for every export, so it is cached - keyed by the file's mtime,
     * so replacing a pattern file takes effect without clearing the cache.
     *
     * A missing file is not an error: the export still works, it just breaks
     * lines worse.
     *
     * @return array<string, string>
     */
    private function hyphenationPatterns(): array
    {
        $locale = strtolower(explode('_', str_replace('-', '_', app()->getLocale()))[0]);
        $file = self::HYPHENATION_PATTERNS[$locale] ?? null;

        if ($file === null) {
            return [];
        }

        $path = resource_path('hyphenation/'.$file);
        if (! is_file($path)) {
            return [];
        }

        return Cache::rememberForever(
            'pdf.hyphenation.'.$locale.'.'.filemtime($path),
            fn (): array => $this->pdf->loadTexHyphenPatterns($path),
        );
    }

    // ===| Building blocks |================================================

    /**
     * The document title (H1), followed by the paragraph gap.
     */
    protected function documentTitle(string $title): void
    {
        $this->font('B', self::HEADING_SIZE_TITLE, self::FONT_SERIF);
        $this->bookmark($title, 0);
        $this->beginTag('H1');
        $this->text($title, self::MARGIN_LEFT, $this->cursorY, $this->contentWidth);
        $this->endTag();
        $this->cursorY += $this->lastHeight() + self::PARAGRAPH_GAP;
    }

    /**
     * A plain paragraph across the text column, followed by the paragraph gap.
     */
    protected function paragraph(string $text, string $color = self::COLOR_BLACK, float $size = self::BODY_FONT_SIZE): void
    {
        if ($text === '') {
            return;
        }

        $this->font('', $size);
        $height = $this->measure($text, $this->contentWidth);
        $this->ensureSpace($height);

        $this->beginTag('P');
        $this->text($text, self::MARGIN_LEFT, $this->cursorY, $this->contentWidth, color: $color);
        $this->endTag();

        $this->cursorY += $height + self::PARAGRAPH_GAP;
    }

    /**
     * A rich text field across the text column, followed by the paragraph gap.
     */
    protected function richParagraph(string $html, float $size = self::BODY_FONT_SIZE): void
    {
        if ($this->richBlocks(self::unwrapListParagraphs($html)) === []) {
            return;
        }

        $this->cursorY = $this->html($html, $size) + self::PARAGRAPH_GAP;
    }

    /**
     * A section heading (H2) with a hairline running out beside it to the
     * margin, so the section reads as a break without a filled band.
     *
     * @param  float  $keepWithNext  how much of what follows has to fit below
     *                               the heading on the same page, so a heading
     *                               never ends up alone at the foot of a page
     */
    protected function sectionHeading(string $name, float $keepWithNext = 0.0): void
    {
        $this->font('B', self::HEADING_SIZE_SECTION, self::FONT_SERIF);
        $labelWidth = $this->measureWidth($name);
        $height = $this->measure($name, $this->contentWidth);

        $spacing = $this->cursorY > self::MARGIN_TOP ? self::SECTION_GAP : 0.0;

        $this->ensureSpace($spacing + $height + self::PARAGRAPH_GAP + $keepWithNext);

        // the check above may have started that fresh page itself
        if ($this->cursorY <= self::MARGIN_TOP) {
            $spacing = 0.0;
        }

        $this->cursorY += $spacing;

        $this->bookmark($name, 1);
        $this->beginTag('H2');
        $this->text($name, self::MARGIN_LEFT, $this->cursorY, $this->contentWidth);
        $this->endTag();

        // The rule starts where the label ends and runs out to the margin.
        $ruleStart = self::MARGIN_LEFT + $labelWidth + 3.0;
        $ruleEnd = $this->pageWidth - self::MARGIN_RIGHT;

        // a label wide enough to fill the line leaves no room for a rule
        if ($ruleEnd - $ruleStart > 5.0 && $height < 2 * $this->measure('Xg', $this->contentWidth)) {
            $ruleY = $this->cursorY + $this->capMiddleOffset($this->measure('Xg', $this->contentWidth));
            $this->artifact($this->pdf->graph->getLine(
                $ruleStart,
                $ruleY,
                $ruleEnd,
                $ruleY,
                ['lineWidth' => 0.3, 'lineColor' => self::RULE_COLOR],
            ));
        }

        $this->cursorY += $height + self::PARAGRAPH_GAP;
    }

    /**
     * A sub-heading (H3) in the serif, followed by one unit of space.
     */
    protected function subHeading(string $name, float $keepWithNext = 0.0): void
    {
        $this->font('B', self::HEADING_SIZE_SUBSECTION, self::FONT_SERIF);
        $height = $this->measure($name, $this->contentWidth);
        $this->ensureSpace($height + self::SPACE + $keepWithNext);

        $this->beginTag('H3');
        $this->text($name, self::MARGIN_LEFT, $this->cursorY, $this->contentWidth);
        $this->endTag();

        $this->cursorY += $height + self::SPACE;
    }

    /**
     * Height of the first row of a key-value block - what a heading above it
     * has to keep with it.
     *
     * @param  list<array{0: string, 1: Cell}>  $rows
     */
    protected function keyValuesMinimum(array $rows): float
    {
        if ($rows === []) {
            return 0.0;
        }

        [$label, $value] = $rows[0];

        return min(
            $this->keyValueRowHeight($label, $value),
            // a rich value taller than that may break across pages anyway
            self::HAIRLINE + 2 * self::CELL_PADDING + 3 * $this->lineHeight(self::BODY_FONT_SIZE),
        );
    }

    /**
     * A block of label/value rows: the label column in zinc-600, the value
     * beside it, a hairline above the first and below every row.
     *
     * A row stays on one page unless it is taller than a page; a rich value
     * that is, flows on to the next page line by line.
     *
     * Tagged as a table whose rows are headed by their label, so a screen
     * reader announces "Place: Store room" rather than two loose runs.
     *
     * @param  list<array{0: string, 1: Cell}>  $rows
     */
    protected function keyValues(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $labelX = self::MARGIN_LEFT;
        $labelWidth = self::KEY_VALUE_LABEL_WIDTH - self::CELL_PADDING;
        $valueX = self::MARGIN_LEFT + self::KEY_VALUE_LABEL_WIDTH;
        $valueWidth = $this->contentWidth - self::KEY_VALUE_LABEL_WIDTH;

        $this->beginTag('Table');

        foreach ($rows as $index => [$label, $value]) {
            $rowHeight = $this->keyValueRowHeight($label, $value);
            $this->ensureRowSpace($rowHeight, $index === 0 ? self::HAIRLINE : 0.0);

            if ($index === 0) {
                $this->rule($this->cursorY, self::HAIRLINE, self::RULE_COLOR);
            }

            $top = $this->cursorY;
            $textY = $top + self::CELL_PADDING;
            $pageBefore = $this->pdf->page->getPageId();

            $this->beginTag('TR');

            $this->font('', self::BODY_FONT_SIZE);
            // Scope belongs to the Table attribute owner (ISO 32000-1 table
            // 349), so /O has to be declared alongside it - the library writes
            // the pairs into /A verbatim and adds no owner of its own.
            $this->beginTag('TH', null, ['O' => 'Table', 'Scope' => 'Row'], true);
            $this->text($label, $labelX, $textY, $labelWidth, color: self::COLOR_ZINC_600);
            $this->endTag();

            $this->beginTag('TD', null, [], true);
            $end = $this->drawCell($value, $valueX, $textY, $valueWidth, self::BODY_FONT_SIZE);
            $this->endTag();

            $this->endTag();

            // a rich value may have flowed on to a later page; then the row
            // ends where the value does
            $this->cursorY = $this->pdf->page->getPageId() === $pageBefore
                ? $top + $rowHeight
                : $end + self::CELL_PADDING;

            $this->rule($this->cursorY, self::HAIRLINE, self::RULE_COLOR);
        }

        $this->endTag();
    }

    /**
     * Height of one key-value row, without drawing it.
     *
     * @param  Cell  $value
     */
    private function keyValueRowHeight(string $label, string|array $value): float
    {
        $this->font('', self::BODY_FONT_SIZE);
        $labelHeight = $this->measure($label, self::KEY_VALUE_LABEL_WIDTH - self::CELL_PADDING);
        $valueHeight = $this->cellHeight($value, $this->contentWidth - self::KEY_VALUE_LABEL_WIDTH, self::BODY_FONT_SIZE);

        return max($labelHeight, $valueHeight, $this->lineHeight(self::BODY_FONT_SIZE)) + 2 * self::CELL_PADDING;
    }

    /**
     * Places the columns of a table across the given width. Every width is
     * measured, not set: a fitted column is as wide as its widest value (a
     * date, a number, an amount - the footer included), a flexible one starts
     * at its minimum and shares what is left by its weight. Neither ever gets
     * narrower than the longest word of its head label, because a head is
     * never hyphenated.
     *
     * When the minimums do not fit, the flexible columns give way first -
     * down to their floor, see columnMinimums(). A fitted column is already
     * as narrow as its content allows; breaking a date or an amount reads far
     * worse than one more wrapped line of text. Only when even the floors do
     * not fit does everything shrink in proportion - the last resort that
     * keeps the table inside the margin.
     *
     * @param  list<Column>  $columns
     * @param  list<array<string, Cell>>  $rows
     * @param  array<string, Cell>|null  $footer
     * @return list<PlacedColumn>
     */
    protected function placeColumns(
        array $columns,
        array $rows = [],
        float $size = self::TABLE_FONT_SIZE,
        ?array $footer = null,
        ?float $width = null,
    ): array {
        $width ??= $this->contentWidth;
        $minimums = $this->columnMinimums($columns, $rows, $size, $footer);

        $fitted = 0.0;
        $floors = 0.0;
        $preferred = 0.0;
        $weights = 0.0;
        foreach ($columns as $index => $column) {
            if ($column['fit'] ?? false) {
                $fitted += $minimums[$index]['floor'];
            } else {
                $floors += $minimums[$index]['floor'];
                $preferred += $minimums[$index]['preferred'];
                $weights += $column['weight'] ?? 1.0;
            }
        }

        // how far the flexible columns stay above their floor: 1 at their
        // preferred minimum, 0 at the floor
        $give = $preferred > $floors
            ? max(0.0, min(1.0, ($width - $fitted - $floors) / ($preferred - $floors)))
            : 1.0;
        $total = $fitted + $floors + $give * ($preferred - $floors);
        $scale = $total > $width ? $width / $total : 1.0;
        $spare = max(0.0, $width - $total);

        $x = self::MARGIN_LEFT;
        $placed = [];
        $last = count($columns) - 1;
        foreach ($columns as $index => $column) {
            ['floor' => $floor, 'preferred' => $wanted] = $minimums[$index];
            $columnWidth = ($floor + $give * ($wanted - $floor)) * $scale;

            if (! ($column['fit'] ?? false) && $weights > 0) {
                $columnWidth += $spare * ($column['weight'] ?? 1.0) / $weights;
            } elseif ($weights <= 0 && $index === $last) {
                // nothing flexible to take the spare width: the last column
                // does, so the table always spans the text column
                $columnWidth += $spare;
            }

            $placed[] = [
                'key' => $column['key'],
                'label' => $column['label'],
                'x' => $x,
                'width' => $columnWidth,
                'align' => $column['align'] ?? 'L',
            ];
            $x += $columnWidth;
        }

        return $placed;
    }

    /**
     * The smallest width the columns need side by side at the given size, in
     * mm, with every flexible column at its floor - what decides between
     * portrait and landscape and between the sizes a dense table may be set
     * in.
     *
     * @param  list<Column>  $columns
     * @param  list<array<string, Cell>>  $rows
     * @param  array<string, Cell>|null  $footer
     */
    protected function minimumTableWidth(array $columns, array $rows = [], float $size = self::TABLE_FONT_SIZE, ?array $footer = null): float
    {
        return array_sum(array_column($this->columnMinimums($columns, $rows, $size, $footer), 'floor'));
    }

    /**
     * The minimum widths of each column, padding included: the floor no
     * layout goes below, and the preferred minimum it starts from.
     *
     * A fitted column has one width, that of its widest value or of the
     * longest word of its head. A flexible column prefers its 'min' hint and
     * gives way down to half of it, so a text cell keeps a few syllables to a
     * line - but never below the longest word of its head.
     *
     * @param  list<Column>  $columns
     * @param  list<array<string, Cell>>  $rows
     * @param  array<string, Cell>|null  $footer
     * @return list<array{floor: float, preferred: float}>
     */
    private function columnMinimums(array $columns, array $rows, float $size, ?array $footer): array
    {
        $this->setTableSize($size);

        // measured unbroken: a width is what a value needs on one line
        $this->breakMode(false, false);

        // a hair of slack, or rounding in the text cell can push the last
        // glyph of a fitted value on to a line of its own
        $padding = 2 * $this->cellPaddingX + 0.3;

        $minimums = [];
        foreach ($columns as $column) {
            $this->font('B', $size);
            $head = 0.0;
            foreach (preg_split('/\s+/u', $column['label'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                $head = max($head, $this->measureWidth($word));
            }

            if ($column['fit'] ?? false) {
                $content = $head;
                $this->font('', $size);
                foreach ($rows as $row) {
                    $cell = $row[$column['key']] ?? '';
                    if (is_string($cell) && $cell !== '') {
                        $content = max($content, $this->measureWidth($cell));
                    }
                }

                $total = $footer[$column['key']] ?? '';
                if (is_string($total) && $total !== '') {
                    $this->font('B', $size);
                    $content = max($content, $this->measureWidth($total));
                }

                $minimums[] = ['floor' => $content + $padding, 'preferred' => $content + $padding];

                continue;
            }

            // the hint is given for the table size and follows the type
            $hint = ($column['min'] ?? 0.0) * $size / self::TABLE_FONT_SIZE;
            $minimums[] = [
                'floor' => max($head, 0.5 * $hint) + $padding,
                'preferred' => max($head, $hint) + $padding,
            ];
        }

        $this->breakMode(true);

        return $minimums;
    }

    /**
     * The cell padding scales with the table's font size, so a dense list set
     * smaller does not spend its narrow columns on padding.
     */
    private function setTableSize(float $size): void
    {
        $this->cellPadding = self::CELL_PADDING * min(1.0, $size / self::TABLE_FONT_SIZE);
        $this->cellPaddingX = self::CELL_PADDING * min(1.0, ($size / self::TABLE_FONT_SIZE) ** 3);
    }

    /**
     * Height of the table head and its first row - what a heading above the
     * table has to keep with it.
     *
     * @param  list<PlacedColumn>  $columns
     * @param  list<array<string, Cell>>  $rows
     */
    protected function tableMinimum(array $columns, array $rows, float $size = self::TABLE_FONT_SIZE): float
    {
        $this->setTableSize($size);
        $first = $rows[0] ?? null;

        return $this->tableHeadHeight($columns, $size)
            + ($first === null ? 0.0 : min($this->tableRowHeight($columns, $first, $size), $this->usableHeight() / 2));
    }

    /**
     * A data table: a head of column labels, a hairline under every row and
     * between the columns, and an optional footer row in bold (a total).
     *
     * The head is only drawn together with the row that follows it, and it is
     * repeated at the top of every page the table continues on. A row never
     * splits across pages unless it is taller than a page on its own.
     *
     * @param  list<PlacedColumn>  $columns
     * @param  list<array<string, Cell>>  $rows  cells keyed by column key
     * @param  array<string, Cell>|null  $footer  cells keyed by column key
     */
    protected function table(array $columns, array $rows, ?array $footer = null, float $size = self::TABLE_FONT_SIZE): void
    {
        $this->setTableSize($size);
        $this->beginTag('Table');

        $headHeight = $this->tableHeadHeight($columns, $size);
        $footerHeight = $footer === null ? 0.0 : $this->tableRowHeight($columns, $footer, $size, 'B');

        // The head is only drawn once the row that follows it is known to fit
        // below it on the same page. Drawing it up front stranded it at the
        // foot of a page whenever the first row had to break to the next one,
        // where the head was then repeated - a column heading with nothing
        // under it, which reads as an empty table.
        $headPending = true;
        $last = count($rows) - 1;

        foreach ($rows as $index => $row) {
            $rowHeight = $this->tableRowHeight($columns, $row, $size);
            // the total stays with the last row it sums up
            $need = ($headPending ? $headHeight : 0.0) + $rowHeight + ($index === $last ? $footerHeight : 0.0);

            // A row taller than a whole page is not helped by a new page once
            // the current one holds nothing but the head; it is started where
            // it is and its rich cells flow on.
            if (! $this->hasSpace($need)
                && ($need <= $this->usableHeight() || $this->cursorY > self::MARGIN_TOP + $headHeight + 0.01)) {
                $this->newPage();
                $headPending = true;
            }

            if ($headPending) {
                $this->drawTableHead($columns, $size);
                $headPending = false;
            }

            $this->drawTableRow($columns, $row, $rowHeight, $size);
        }

        // A table without rows still needs its head - both so the columns are
        // named and so the element is not an empty Table in the tag tree.
        if ($headPending) {
            $this->ensureSpace($headHeight + $footerHeight);
            $this->drawTableHead($columns, $size);
        }

        if ($footer !== null) {
            $this->ensureSpace($footerHeight);
            $this->drawTableRow($columns, $footer, $footerHeight, $size, 'B', rules: false, columnRules: false);
        }

        $this->endTag();
    }

    /**
     * Height the table head takes, without drawing it. Heads are never
     * hyphenated: a column label broken into syllables reads as noise, and
     * every column is at least as wide as the longest word of its label.
     *
     * @param  list<PlacedColumn>  $columns
     */
    private function tableHeadHeight(array $columns, float $size): float
    {
        $this->font('B', $size);
        $this->breakMode(false, false);

        $height = $this->measure('Xg', $this->contentWidth);
        foreach ($columns as $column) {
            $height = max($height, $this->measure($column['label'], $column['width'] - 2 * $this->cellPaddingX));
        }

        $this->breakMode(true);

        return $height + self::HEAD_PADDING_BOTTOM;
    }

    /**
     * @param  list<PlacedColumn>  $columns
     */
    private function drawTableHead(array $columns, float $size): void
    {
        $top = $this->cursorY;
        $height = $this->tableHeadHeight($columns, $size);

        $this->font('B', $size);
        $this->breakMode(false, false);

        $this->beginTag('TR');
        foreach ($columns as $column) {
            // Scope tells a screen reader that this cell labels its whole
            // column, which is what lets it announce "Title: Beamer" when the
            // reader lands on a body cell. Empty cells stay in the tree
            // (required) so the column count matches every body row.
            //
            // Scope belongs to the Table attribute owner (ISO 32000-1 table
            // 349), so /O has to be declared alongside it - without one the
            // attribute is not read as a table attribute at all: veraPDF then
            // reports the column headers as not determinable.
            $this->beginTag('TH', null, ['O' => 'Table', 'Scope' => 'Column'], true);
            $this->text(
                $column['label'],
                $column['x'] + $this->cellPaddingX,
                $top,
                $column['width'] - 2 * $this->cellPaddingX,
                halign: $column['align'],
                color: self::COLOR_ZINC_600,
            );
            $this->endTag();
        }
        $this->endTag();

        $this->breakMode(true);

        $this->cursorY = $top + $height;
        $this->rule($this->cursorY, self::RULE_WIDTH, self::RULE_COLOR);
        $this->columnRules($columns, $top, $this->cursorY);
    }

    /**
     * Height of one table row, without drawing it.
     *
     * @param  list<PlacedColumn>  $columns
     * @param  array<string, Cell>  $row
     */
    private function tableRowHeight(array $columns, array $row, float $size, string $style = ''): float
    {
        $height = $this->lineHeight($size);
        foreach ($columns as $column) {
            $cell = $row[$column['key']] ?? '';
            $height = max($height, $this->cellHeight($cell, $column['width'] - 2 * $this->cellPaddingX, $size, $style, compact: true));
        }

        return $height + 2 * $this->cellPadding;
    }

    /**
     * @param  list<PlacedColumn>  $columns
     * @param  array<string, Cell>  $row
     */
    private function drawTableRow(array $columns, array $row, float $rowHeight, float $size, string $style = '', bool $rules = true, bool $columnRules = true): void
    {
        $top = $this->cursorY;
        $textY = $top + $this->cellPadding;
        $pageBefore = $this->pdf->page->getPageId();
        $end = $textY;

        // Cells are drawn in reading order and each one is bracketed, so the
        // row reads as one record rather than as unrelated runs of text.
        // Empty cells keep their element (required) so the column count stays.
        $this->beginTag('TR');
        foreach ($columns as $column) {
            $this->beginTag('TD', null, [], true);
            $end = max($end, $this->drawCell(
                $row[$column['key']] ?? '',
                $column['x'] + $this->cellPaddingX,
                $textY,
                $column['width'] - 2 * $this->cellPaddingX,
                $size,
                $column['align'],
                $style,
                compact: true,
            ));
            $this->endTag();
        }
        $this->endTag();

        if ($this->pdf->page->getPageId() !== $pageBefore) {
            // a rich cell taller than a page flowed on; the row ends with it
            $this->cursorY = $end + $this->cellPadding;
            $this->rule($this->cursorY, self::HAIRLINE, self::RULE_COLOR);

            return;
        }

        $this->cursorY = $top + $rowHeight;

        if ($rules) {
            $this->rule($this->cursorY, self::HAIRLINE, self::RULE_COLOR);
        }

        if ($columnRules) {
            $this->columnRules($columns, $top, $this->cursorY);
        }
    }

    /**
     * Vertical separators between columns. The first column's left edge is the
     * table edge and the last column has no right rule, so the table stays
     * open at both sides like the text column around it.
     *
     * @param  list<PlacedColumn>  $columns
     */
    private function columnRules(array $columns, float $top, float $bottom): void
    {
        foreach (array_slice($columns, 1) as $column) {
            $this->artifact($this->pdf->graph->getLine(
                $column['x'],
                $top,
                $column['x'],
                $bottom,
                ['lineWidth' => self::HAIRLINE, 'lineColor' => self::RULE_COLOR],
            ));
        }
    }

    /**
     * Height of a cell's content in the given width, without drawing it.
     *
     * @param  Cell  $cell
     */
    private function cellHeight(string|array $cell, float $width, float $size, string $style = '', bool $compact = false): float
    {
        if (is_array($cell)) {
            return $this->measureHtml($cell['html'], $size, $width, $compact);
        }

        $this->font($style, $size);

        return $this->measure($cell, $width);
    }

    /**
     * Draws a cell's content with its top at $y and returns the y position
     * just below it. A rich cell is laid out by the rich text renderer, which
     * may continue on the next page when the cell is taller than a page.
     *
     * @param  Cell  $cell
     */
    private function drawCell(string|array $cell, float $x, float $y, float $width, float $size, string $halign = 'L', string $style = '', bool $compact = false): float
    {
        if (is_array($cell)) {
            // The callers place the row from its own top and height; only when
            // the cell flowed on to a later page do they use what is returned.
            $saved = $this->cursorY;
            $this->cursorY = $y;
            $end = $this->html($cell['html'], $size, $x, $width, justify: false, compact: $compact);
            $this->cursorY = $saved;

            return $end;
        }

        if ($cell === '') {
            return $y;
        }

        $this->font($style, $size);
        $this->text($cell, $x, $y, $width, halign: $halign);

        return $y + $this->lastHeight();
    }

    /**
     * Starts a new page for a row of the given height unless it fits on this
     * one. A row taller than a whole page is started where it is, as long as
     * a few lines of it still fit.
     */
    private function ensureRowSpace(float $rowHeight, float $extra = 0.0): void
    {
        if ($this->hasSpace($rowHeight + $extra)) {
            return;
        }

        if ($rowHeight + $extra <= $this->usableHeight()) {
            $this->newPage();

            return;
        }

        $this->ensureSpace(3 * $this->lineHeight(self::BODY_FONT_SIZE) + 2 * self::CELL_PADDING + $extra);
    }

    // ===| Page furniture |=================================================

    /**
     * The bar beside a block quote, drawn in segments as the quote is laid
     * out: one per line and one per gap between its blocks. Segments meet, so
     * they read as one bar - and a quote broken across pages gets a bar on
     * each of them without any bookkeeping.
     */
    private function quoteRule(float $x, float $top, float $bottom): void
    {
        if ($bottom <= $top) {
            return;
        }

        $this->artifact($this->pdf->graph->getLine(
            $x,
            $top,
            $x,
            $bottom,
            ['lineWidth' => $this->quoteRuleWidth, 'lineColor' => self::RULE_COLOR],
        ));
    }

    /**
     * A horizontal rule across the text column.
     */
    protected function rule(float $y, float $width = self::HAIRLINE, string $color = self::RULE_COLOR): void
    {
        $this->artifact($this->pdf->graph->getLine(
            self::MARGIN_LEFT,
            $y,
            $this->pageWidth - self::MARGIN_RIGHT,
            $y,
            ['lineWidth' => $width, 'lineColor' => $color],
        ));
    }

    private function drawPageNumbers(): void
    {
        $pages = $this->pdf->page->getPages();
        $total = count($pages);

        $this->font('', self::BODY_FONT_SIZE);

        $number = 0;
        foreach ($pages as $page) {
            $pid = (int) $page['pid'];
            $this->pdf->setCurrentPage($pid);
            $number++;

            // Pagination is page furniture, not document content: marking it
            // as an artifact keeps "3 / 68" out of the reading order instead
            // of interrupting the last table row on every page.
            $this->pushStyle(['fillColor' => self::COLOR_ZINC_600]);
            // Anchored to the paper edge rather than to the text area, so the
            // gap that matters for printing cannot drift when the margin
            // changes.
            $content = $this->pdf->getTextCell(
                $number.' / '.$total,
                self::MARGIN_LEFT,
                $this->pageHeight - self::FOOTER_EDGE_GAP - $this->lineHeight(self::BODY_FONT_SIZE),
                $this->contentWidth,
                halign: 'R',
                drawcell: false,
            );
            $this->pdf->addArtifactContent($content, $pid, 'Pagination', 'Footer');
            $this->popStyle();
        }
    }

    /** Height of the text area of a page, in mm. */
    protected function usableHeight(): float
    {
        return $this->pageHeight - self::MARGIN_TOP - self::MARGIN_BOTTOM;
    }

    protected function hasSpace(float $need): bool
    {
        return $this->cursorY + $need <= $this->pageHeight - self::MARGIN_BOTTOM;
    }

    protected function ensureSpace(float $need): void
    {
        if (! $this->hasSpace($need)) {
            $this->newPage();
        }
    }

    protected function newPage(): void
    {
        $this->pdf->addPage(['format' => 'A4', 'orientation' => $this->orientation]);
        $this->cursorY = self::MARGIN_TOP;
    }

    // ===| Text primitives |================================================

    protected function font(string $style, float $size, string $family = self::FONT_SANS): void
    {
        $this->pdf->font->insert($this->pdf->pon, $family, $style, $size);
    }

    protected function text(
        string $txt,
        float $x,
        float $y,
        float $width,
        string $halign = 'L',
        string $color = self::COLOR_BLACK,
        bool $underline = false,
        bool $strike = false,
    ): void {
        if ($txt === '') {
            return;
        }

        $txt = self::keepDates($txt);

        // addTextCellXY takes the glyph colour from the current graphics
        // style, not from its own $styles argument (see Text::setPageContext),
        // so it has to be pushed onto the style stack around the call
        $this->pushStyle(['fillColor' => $color]);
        $this->pdf->addTextCellXY(
            $txt,
            posx: $x,
            posy: $y,
            width: $width,
            linespace: self::LINE_SPACING,
            halign: $halign,
            // J means "stretch to $width", and the library treats the only
            // line of a single-line string as the last one, which it leaves
            // alone unless jlast says otherwise
            jlast: false,
            underline: $underline,
            linethrough: $strike,
            drawcell: false,
        );
        $this->popStyle();
    }

    /**
     * Opens a structure element. Everything drawn until the matching endTag()
     * is attached to it, which is what gives the document its reading order.
     *
     * @param  array<string, string>  $attr
     */
    protected function beginTag(string $role, ?string $alt = null, array $attr = [], bool $required = false): void
    {
        $this->pdf->beginStructElem($role, $this->pdf->page->getPageId(), $alt, $attr, $required);
    }

    protected function endTag(): void
    {
        $this->pdf->endStructElem();
    }

    /**
     * Adds purely visual content - rules and separators. In a tagged document
     * every mark has to be either meaningful or declared an artifact, or
     * assistive technology tries to read the decoration.
     */
    protected function artifact(string $content): void
    {
        $this->pdf->addArtifactContent($content, $this->pdf->page->getPageId());
    }

    /**
     * @param  array{lineWidth?: float, lineColor?: string, fillColor?: string}  $style
     */
    private function pushStyle(array $style): void
    {
        $this->pdf->page->addContent($this->pdf->graph->add($style));
    }

    private function popStyle(): void
    {
        $this->pdf->page->addContent($this->pdf->graph->pop());
    }

    /** Height the text would need in the given width, without drawing it. */
    protected function measure(string $txt, float $width): float
    {
        if ($txt === '') {
            return 0.0;
        }

        $txt = self::keepDates($txt);

        $this->pdf->getTextCell($txt, 0, 0, $width, 0, linespace: self::LINE_SPACING, drawcell: false);

        return $this->pdf->getLastCellBBox()['h'];
    }

    /**
     * Adds an entry to the document outline - the bookmark tree a viewer shows
     * in its sidebar. This is a separate PDF feature from the structure tree:
     * the H1/H2 elements carry the semantics for assistive technology, but a
     * viewer's outline panel reads /Outlines and stays empty without it.
     */
    protected function bookmark(string $name, int $level): void
    {
        $this->pdf->setBookmark($name, '', $level, -1, self::MARGIN_LEFT, $this->cursorY);
    }

    /**
     * Chooses how the text drawn next may be broken.
     *
     * Words get hyphenated; e-mail addresses and phone numbers must not be,
     * because a hyphen inserted into them cannot be told apart from one that
     * belongs to the value when read back from paper. They instead get
     * zero-width break opportunities after their separators (. - @), which
     * keeps them inside their column without adding a character.
     */
    protected function breakMode(bool $hyphenate, bool $zeroWidth = true): void
    {
        $this->pdf->setTexHyphenPatterns($hyphenate ? $this->hyphenPatterns : []);
        $this->pdf->enableZeroWidthBreakPoints(! $hyphenate && $zeroWidth);
    }

    /**
     * How a word too wide for its line may be broken: an address (a URL or an
     * e-mail address) only after its separators, because a hyphen inserted
     * into it could not be told apart from one that belongs to it - any other
     * word by hyphenation.
     */
    private function longWordBreakMode(string $word): void
    {
        $address = preg_match('#[/@]|\.\w#u', $word) === 1;
        $this->breakMode(! $address, $address);
    }

    /**
     * Keeps a date and the time after it together on one line: the space
     * between them becomes a no-break space. Every plain text goes through
     * here, for drawing and measuring alike, so a fitted date column is
     * measured with exactly the string it draws.
     *
     * The date itself needs nothing - the library does not break at the
     * hyphen between two digits, and digits are never hyphenated. A range
     * "2026-06-01 – 2026-06-03" keeps its ordinary spaces around the dash,
     * which is where it may wrap.
     */
    protected static function keepDates(string $text): string
    {
        return (string) preg_replace(
            '/(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}(?::\d{2})?)/',
            "$1\u{00A0}$2",
            $text,
        );
    }

    /** Height of a single line at the given font size. */
    protected function lineHeight(float $fontSize): float
    {
        // keyed by family as well, or a size measured in one family would be
        // handed back for the other
        $key = self::FONT_SANS.'/'.$fontSize;

        if (! isset($this->lineHeightCache[$key])) {
            $this->font('', $fontSize);
            $this->lineHeightCache[$key] = $this->measure('X', $this->contentWidth);
        }

        return $this->lineHeightCache[$key];
    }

    /**
     * How far below the top of a line box the optical middle of the capitals
     * sits, in mm: the baseline is one ascent down, and the middle of a
     * capital half a cap height back up from there.
     *
     * Derived from the metrics of the currently selected font instead of kept
     * as a tuned fraction, so it follows the heading sizes on its own.
     */
    protected function capMiddleOffset(float $lineHeight): float
    {
        $metrics = $this->pdf->font->getCurrentFont();

        return $lineHeight * ($metrics['ascent'] - $metrics['capheight'] / 2) / $metrics['height'];
    }

    protected function measureWidth(string $txt): float
    {
        $txt = self::keepDates($txt);
        $this->pdf->getTextCell($txt, 0, 0, $this->contentWidth, 0, linespace: self::LINE_SPACING, drawcell: false);

        return $this->pdf->getLastTextBBox()['w'];
    }

    protected function lastHeight(): float
    {
        return $this->pdf->getLastCellBBox()['h'];
    }

    // ===| Rich text |======================================================

    /**
     * Splits one of the rich text fields into blocks of words.
     *
     * The field is laid out here rather than handed to the HTML cell
     * renderer, because that one cannot justify a line that carries more than
     * one inline style - see html() for the mechanics. Everything flux:editor
     * produces is covered: p and blockquote as blocks, ul/ol/li as blocks with
     * a marker, br as a forced break, strong/em/u/s as the styles of the words
     * between them, and a as a link. sup and sub keep their text on the line.
     *
     * @return list<RichBlock>
     */
    private function richBlocks(string $html): array
    {
        $doc = new DOMDocument;
        // the stored value is a fragment, and libxml needs the encoding
        // declared or it reads the bytes as Latin-1
        $doc->loadHTML(
            '<?xml encoding="UTF-8"><body>'.$html.'</body>',
            LIBXML_NOERROR | LIBXML_NOWARNING,
        );

        $body = $doc->getElementsByTagName('body')->item(0);

        $blocks = [];
        if ($body instanceof DOMNode) {
            $this->collectRichBlocks($body, $blocks, 0, 0.0, 0.0);
        }

        return array_values(array_filter($blocks, static fn (array $b): bool => $b['words'] !== []));
    }

    /**
     * @param  list<RichBlock>  $blocks
     */
    private function collectRichBlocks(DOMNode $node, array &$blocks, int $quote, float $indent, float $quoteIndent): void
    {
        $empty = ['style' => '', 'underline' => false, 'strike' => false, 'href' => ''];

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMText) {
                // text outside any block - values saved before the rich-text
                // editor are a single run of it
                $words = [];
                $this->collectRichWords($child, $empty, $words);
                if ($words !== []) {
                    $blocks[] = ['tag' => 'P', 'list' => 0, 'quote' => $quote, 'quoteIndent' => $quoteIndent, 'ordered' => false, 'marker' => '', 'indent' => $indent, 'words' => $words];
                }

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if ($tag === 'script' || $tag === 'style') {
                continue;
            }

            if ($tag === 'ul' || $tag === 'ol') {
                $this->richListId++;
                $ordered = $tag === 'ol';
                $number = 0;
                foreach ($child->childNodes as $item) {
                    if (! $item instanceof DOMElement || strtolower($item->tagName) !== 'li') {
                        continue;
                    }

                    $number++;
                    $words = [];
                    $this->collectRichWords($item, $empty, $words);
                    $blocks[] = [
                        'tag' => 'LI',
                        'list' => $this->richListId,
                        'quote' => $quote,
                        'quoteIndent' => $quoteIndent,
                        'ordered' => $ordered,
                        'marker' => $ordered ? $number.'.' : '•',
                        'indent' => $indent + $this->richIndent,
                        'words' => $words,
                    ];
                }

                continue;
            }

            if ($tag === 'blockquote') {
                $this->richQuoteId++;
                // the bar belongs to the quote, so it is drawn at the indent
                // the quote starts from - not at the one of whatever block
                // inside it happens to be deeper, such as a list
                $this->collectRichBlocks(
                    $child,
                    $blocks,
                    $this->richQuoteId,
                    $indent + $this->quoteIndent,
                    $indent,
                );

                continue;
            }

            // p, or anything else that got through: its inline content
            // becomes one block
            $words = [];
            $this->collectRichWords($child, $empty, $words);
            if ($words !== []) {
                $blocks[] = ['tag' => 'P', 'list' => 0, 'quote' => $quote, 'quoteIndent' => $quoteIndent, 'ordered' => false, 'marker' => '', 'indent' => $indent, 'words' => $words];
            }
        }
    }

    /**
     * @param  array{style: string, underline: bool, strike: bool, href: string}  $state
     * @param  list<RichWord>  $words
     * @param  array{break: bool, space: bool}  $flow
     * @return array{break: bool, space: bool}
     */
    private function collectRichWords(DOMNode $node, array $state, array &$words, array $flow = ['break' => false, 'space' => false]): array
    {
        $nodes = $node instanceof DOMText ? [$node] : $node->childNodes;

        foreach ($nodes as $child) {
            if ($child instanceof DOMText) {
                $text = $child->textContent;
                $chunks = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                if ($chunks === []) {
                    // whitespace only, but it still separates what surrounds it
                    $flow['space'] = $flow['space'] || $text !== '';

                    continue;
                }

                // Whether a space precedes a word cannot be recovered from the
                // words alone: "<s>text</s>." has none, "</s> and" has one.
                // Splitting on whitespace throws that away, so it is carried
                // along here - otherwise a full stop after an inline tag ends
                // up detached from the word it belongs to.
                $leading = $flow['space'] || preg_match('/^\s/u', $text) === 1;
                foreach ($chunks as $index => $word) {
                    $words[] = $state + [
                        'text' => $word,
                        'break' => $flow['break'],
                        'space' => $words !== [] && ($index > 0 || $leading),
                    ];
                    $flow['break'] = false;
                }

                $flow['space'] = preg_match('/\s$/u', $text) === 1;

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if ($tag === 'script' || $tag === 'style') {
                continue;
            }

            if ($tag === 'br') {
                $flow['break'] = true;

                continue;
            }

            if ($tag === 'a') {
                $link = $state;
                $link['href'] = trim($child->getAttribute('href'));
                $flow = $this->collectRichWords($child, $link, $words, $flow);

                continue;
            }

            $next = $state;
            if ($tag === 'strong' || $tag === 'b') {
                $next['style'] = str_contains($next['style'], 'I') ? 'BI' : 'B';
            } elseif ($tag === 'em' || $tag === 'i') {
                $next['style'] = str_contains($next['style'], 'B') ? 'BI' : 'I';
            } elseif ($tag === 'u') {
                $next['underline'] = true;
            } elseif ($tag === 's') {
                $next['strike'] = true;
            }

            $flow = $this->collectRichWords($child, $next, $words, $flow);
        }

        return $flow;
    }

    /**
     * Drops a <p> that is the only child of an <li>.
     *
     * Such a paragraph says nothing the <li> does not already say, but laid
     * out as a block it would break the line after the list marker and put
     * paragraph gaps between the items. The rich-text editor emits this shape
     * routinely, so it is unwrapped at render time rather than in the stored
     * value - on the web it renders correctly either way.
     *
     * Only an <li> whose entire content is that one paragraph matches, so an
     * item that genuinely holds several blocks keeps its structure.
     */
    public static function unwrapListParagraphs(string $html): string
    {
        // The content may not contain a paragraph tag of its own: with a plain
        // .*? the match would span from the first <p> to the last </p> of an
        // item that holds two paragraphs and splice them into one broken run.
        return (string) preg_replace(
            '#(<li(?:\s[^>]*)?>)\s*<p(?:\s[^>]*)?>((?:(?!</?p[\s/>]).)*)</p>\s*(</li>)#is',
            '$1$2$3',
            $html,
        );
    }

    /**
     * Sets the spacing a rich text field is laid out with. Running text keeps
     * the document's rhythm. A table cell is compact: it is narrow and sits
     * between hairlines that already separate it, so the gap between blocks
     * shrinks to one unit at the table size - still clearly more than the
     * gap between two lines - and list and quote indents shrink with the
     * type, so a bullet or the quote bar does not eat a third of the column.
     */
    private function richSpacing(float $size, bool $compact): void
    {
        $scale = $size / self::BODY_FONT_SIZE;

        $this->richIndent = $compact ? 2.5 * self::SPACE * $scale : self::RICH_INDENT;
        $this->quoteIndent = $compact ? 1.25 * self::SPACE * $scale : self::QUOTE_INDENT;
        $this->richGap = $compact ? self::SPACE * $scale : self::PARAGRAPH_GAP;
        $this->quoteRuleWidth = $compact ? 0.4 : self::QUOTE_RULE_WIDTH;
    }

    /**
     * Height a rich text field needs in the given width, without drawing it.
     * Mirrors html() step by step, so a table row measured with it encloses
     * exactly what is drawn into it.
     */
    protected function measureHtml(string $html, float $size, float $width, bool $compact = false): float
    {
        $this->richSpacing($size, $compact);
        $blocks = $this->richBlocks(self::unwrapListParagraphs($html));
        if ($blocks === []) {
            return 0.0;
        }

        $this->breakMode(false, false);
        $lineHeight = $this->lineHeight($size);

        $height = 0.0;
        $previous = null;
        foreach ($blocks as $block) {
            if ($previous !== null) {
                $height += $block['list'] !== 0 && $block['list'] === $previous['list'] ? 0.0 : $this->richGap;
            }

            $available = $width - $block['indent'];
            foreach ($this->breakRichLines($block['words'], $available, $size) as $index => $line) {
                if ($index > 0) {
                    $height += self::LINE_SPACING;
                }

                $word = count($line['words']) === 1 ? $line['words'][0] : null;
                if ($word !== null && $word['width'] > $available + 0.01) {
                    $this->longWordBreakMode($word['text']);
                    $this->font($word['style'], $size);
                    $height += $this->measure($word['text'], $available);
                    $this->breakMode(false, false);
                } else {
                    $height += $lineHeight;
                }
            }

            $previous = $block;
        }

        $this->breakMode(true);

        return $height;
    }

    /**
     * Renders one of the rich text fields with its top at the cursor and
     * returns the y position just below it, so the caller can carry on
     * flowing content. Without $x and $width it spans the text column.
     */
    protected function html(string $html, float $size, ?float $x = null, ?float $width = null, bool $justify = true, bool $compact = false): float
    {
        $this->richSpacing($size, $compact);
        $blocks = $this->richBlocks(self::unwrapListParagraphs($html));
        if ($blocks === []) {
            return $this->cursorY;
        }

        $this->richX = $x ?? self::MARGIN_LEFT;
        $this->richWidth = $width ?? $this->contentWidth;
        $this->richJustify = $justify;

        // The lines are broken here, not by the HTML cell renderer, because
        // that one cannot justify a line carrying more than one inline style:
        // it drops the TJ array that composite fonts need - the Tw operator
        // applies only to the single-byte code 32, which an Identity-H font
        // never emits (ISO 32000-2, 9.3.3) - writes each run as a plain Tj
        // instead and puts the whole of a run's allowance into the gap before
        // the next one, measured at 2.27 space widths where one belongs.
        //
        // The text API justifies a single run to any target width correctly,
        // so each run is drawn against its own target and the gaps between
        // runs are advanced by hand.
        $this->breakMode(false, false);

        $openList = 0;
        $openQuote = 0;
        $previous = null;
        foreach ($blocks as $block) {
            if ($previous !== null) {
                $gapTop = $this->cursorY;

                // items of one list stay tight; between blocks it is the same
                // gap the field keeps to whatever follows it
                $this->cursorY += $block['list'] !== 0 && $block['list'] === $previous['list']
                    ? 0.0
                    : $this->richGap;

                // the bar runs through the gap as well, or it would break into
                // one piece per block
                if ($block['quote'] !== 0 && $block['quote'] === $previous['quote']) {
                    $this->quoteRule(
                        $this->richX + $block['quoteIndent'],
                        $gapTop,
                        $this->cursorY,
                    );
                }
            }

            // a quote may hold a list, so it is opened first and closed last
            if ($block['quote'] !== $openQuote) {
                if ($openList !== 0) {
                    $this->endTag();
                    $openList = 0;
                }

                if ($openQuote !== 0) {
                    $this->endTag();
                }

                $openQuote = $block['quote'];
                if ($openQuote !== 0) {
                    $this->beginTag('BlockQuote');
                }
            }

            if ($block['list'] !== $openList) {
                if ($openList !== 0) {
                    $this->endTag();
                }

                $openList = $block['list'];
                if ($openList !== 0) {
                    // An L whose items carry an Lbl has to say how they are
                    // numbered, and not with None (PDF/UA-2, 8.2.5.25).
                    // ListNumbering belongs to the List attribute owner, so /O
                    // has to be declared with it - the library writes the pairs
                    // into /A verbatim and adds no owner of its own.
                    $this->beginTag('L', null, [
                        'O' => 'List',
                        'ListNumbering' => $block['ordered'] ? 'Decimal' : 'Disc',
                    ]);
                }
            }

            $this->drawRichBlock($block, $size);
            $previous = $block;
        }

        if ($openList !== 0) {
            $this->endTag();
        }

        if ($openQuote !== 0) {
            $this->endTag();
        }

        $this->breakMode(true);

        return $this->cursorY;
    }

    /**
     * @param  RichBlock  $block
     */
    private function drawRichBlock(array $block, float $size): void
    {
        $available = $this->richWidth - $block['indent'];
        $lines = $this->breakRichLines($block['words'], $available, $size);
        $lineHeight = $this->lineHeight($size);
        $item = $block['tag'] === 'LI';

        if ($item) {
            $this->beginTag('LI');
        }

        foreach ($lines as $index => $line) {
            // A single word wider than the column - a URL, or a long compound
            // in a narrow table cell. Our own breaking works on words and
            // cannot see inside one, but the library can break it - at the
            // zero-width points of an address, by hyphenation otherwise - so
            // that one line is handed over whole. Left ragged: there is
            // nothing to distribute slack between.
            $word = count($line['words']) === 1 ? $line['words'][0] : null;
            $long = $word !== null && $word['width'] > $available + 0.01;

            if ($long) {
                $this->longWordBreakMode($word['text']);
                $this->font($word['style'], $size);
                $height = $this->measure($word['text'], $available);
            } else {
                $height = $lineHeight;
            }

            $this->ensureSpace($height + ($index > 0 ? self::LINE_SPACING : 0.0));

            if ($index > 0 && $this->cursorY > self::MARGIN_TOP) {
                $this->cursorY += self::LINE_SPACING;
            }

            // captured after the space check, so a page break has already
            // moved the cursor and the segment lands on the right page
            $ruleTop = $this->cursorY - ($index > 0 && $this->cursorY > self::MARGIN_TOP ? self::LINE_SPACING : 0.0);

            if ($item && $index === 0) {
                // the marker sits in the indent, right-aligned against the
                // text so single and double digit numbers line up
                $this->beginTag('Lbl');
                $this->font('', $size);
                $this->text(
                    $block['marker'],
                    $this->richX + $block['indent'] - $this->richIndent,
                    $this->cursorY,
                    $this->richIndent - $this->richIndent / 4,
                    halign: 'R',
                );
                $this->endTag();
                $this->beginTag('LBody');
            } elseif ($index === 0) {
                $this->beginTag('P');
            }

            if ($long) {
                $this->text(
                    $word['text'],
                    $this->richX + $block['indent'],
                    $this->cursorY,
                    $available,
                    color: $word['href'] !== '' ? self::LINK_COLOR : self::COLOR_BLACK,
                    underline: $word['underline'],
                    strike: $word['strike'],
                );

                if ($word['href'] !== '') {
                    $this->linkArea($word['href'], $this->richX + $block['indent'], $this->cursorY, $available, $height);
                }

                $this->breakMode(false, false);
            } else {
                $this->drawRichLine(
                    $line['words'],
                    $this->richX + $block['indent'],
                    $available,
                    $size,
                    $line['justify'] && $this->richJustify,
                );
            }

            $this->cursorY += $height;

            if ($block['quote'] !== 0) {
                $this->quoteRule(
                    $this->richX + $block['quoteIndent'],
                    $ruleTop,
                    $this->cursorY,
                );
            }
        }

        if ($item) {
            $this->endTag();
            $this->endTag();
        } elseif ($lines !== []) {
            $this->endTag();
        }
    }

    /**
     * Greedy line breaking over the words of one block.
     *
     * A line is only stretched when it was broken because it ran out of room.
     * One that ends at a <br>, like the last line of the block, keeps its
     * natural width - stretching it would leave a hole rather than a straight
     * edge.
     *
     * @param  list<RichWord>  $words
     * @return list<array{words: non-empty-list<MeasuredWord>, justify: bool}>
     */
    private function breakRichLines(array $words, float $available, float $size): array
    {
        $lines = [];
        $line = [];
        $width = 0.0;

        foreach ($words as $word) {
            $wordWidth = $this->richWordWidth($word, $size);
            $space = $line === [] || ! $word['space']
                ? 0.0
                : $this->richSpaceWidth($line[count($line) - 1]['style'], $size);

            $forced = $word['break'] && $line !== [];
            $overflows = $line !== [] && ($width + $space + $wordWidth) > $available + 0.01;

            if ($forced || $overflows) {
                $lines[] = ['words' => $line, 'justify' => ! $forced];
                $line = [];
                $width = 0.0;
                $space = 0.0;
            }

            $line[] = $word + ['width' => $wordWidth];
            $width += $space + $wordWidth;
        }

        if ($line !== []) {
            $lines[] = ['words' => $line, 'justify' => false];
        }

        return $lines;
    }

    /**
     * Draws one line, run by run. A run is a maximal group of words sharing a
     * style: the library justifies each of them to the target width handed to
     * it, and the gaps between runs are advanced here.
     *
     * @param  non-empty-list<MeasuredWord>  $line
     */
    private function drawRichLine(array $line, float $x, float $available, float $size, bool $justify): void
    {
        /** @var list<array{key: string, word: MeasuredWord, words: non-empty-list<MeasuredWord>}> $runs */
        $runs = [];
        foreach ($line as $word) {
            $key = $word['style'].($word['underline'] ? 'u' : '').($word['strike'] ? 's' : '')
                .'|'.$word['href'];
            $last = count($runs) - 1;
            if ($last >= 0 && $runs[$last]['key'] === $key) {
                $runs[$last]['words'][] = $word;

                continue;
            }

            $runs[] = ['key' => $key, 'word' => $word, 'words' => [$word]];
        }

        // natural width of the line: every run as its own string, plus a space
        // at each boundary that had one, in the font of the run before it
        $natural = 0.0;
        $gaps = 0;
        foreach ($runs as $index => $run) {
            $this->font($run['word']['style'], $size);
            $natural += $this->measureWidth($this->richRunText($run['words']));
            $gaps += $this->richRunGaps($run['words']);

            $next = $runs[$index + 1] ?? null;
            if ($next !== null && $next['word']['space']) {
                $natural += $this->richSpaceWidth($run['word']['style'], $size);
                $gaps++;
            }
        }

        $share = $justify && $gaps > 0 ? max(0.0, $available - $natural) / $gaps : 0.0;

        // more slack than the gaps can absorb: leave the line ragged
        if ($share > self::RICH_MAX_STRETCH * $this->richSpaceWidth($runs[0]['word']['style'], $size)) {
            $share = 0.0;
        }

        foreach ($runs as $index => $run) {
            $style = $run['word']['style'];
            $this->font($style, $size);
            $text = $this->richRunText($run['words']);
            $inner = $this->richRunGaps($run['words']);
            $target = $this->measureWidth($text) + ($inner * $share);

            $href = $run['word']['href'];

            $this->text(
                $text,
                $x,
                $this->cursorY,
                $target,
                // stretching needs a gap to put the slack in
                halign: $inner > 0 && $share > 0.0 ? 'J' : 'L',
                // Set apart by colour rather than by an underline, the same
                // way the interface marks its links.
                color: $href !== '' ? self::LINK_COLOR : self::COLOR_BLACK,
                underline: $run['word']['underline'],
                strike: $run['word']['strike'],
            );

            if ($href !== '') {
                $this->linkArea($href, $x, $this->cursorY, $target, $this->lineHeight($size));
            }

            $x += $target;
            $next = $runs[$index + 1] ?? null;
            if ($next !== null && $next['word']['space']) {
                $x += $this->richSpaceWidth($style, $size) + $share;
            }
        }
    }

    /**
     * Makes the box a run occupies clickable.
     *
     * The annotation has to be referenced from its page, and the library hangs
     * it into the structure tree itself - it walks the page's annotations when
     * writing and gives each one that no structure element claims a Link
     * element of its own.
     */
    protected function linkArea(string $href, float $x, float $y, float $width, float $height): void
    {
        $oid = $this->pdf->setLink($x, $y, $width, $height, $href);
        if ($oid > 0) {
            $this->pdf->page->addAnnotRef($oid);
        }
    }

    /**
     * The text of a run, with a space only where one stood in the markup.
     *
     * @param  list<MeasuredWord>  $words
     */
    private function richRunText(array $words): string
    {
        $text = '';
        foreach ($words as $index => $word) {
            if ($index > 0 && $word['space']) {
                $text .= ' ';
            }

            $text .= $word['text'];
        }

        return $text;
    }

    /**
     * How many spaces inside a run can take a share of the slack.
     *
     * @param  list<MeasuredWord>  $words
     */
    private function richRunGaps(array $words): int
    {
        $gaps = 0;
        foreach ($words as $index => $word) {
            if ($index > 0 && $word['space']) {
                $gaps++;
            }
        }

        return $gaps;
    }

    /**
     * @param  RichWord  $word
     */
    private function richWordWidth(array $word, float $size): float
    {
        $this->font($word['style'], $size);

        return $this->measureWidth($word['text']);
    }

    /**
     * Width of a space in one style, in mm. Measured as the difference between
     * two glyphs with and without a space between them - measuring the space
     * on its own returns nothing, the text cell trims it.
     */
    private function richSpaceWidth(string $style, float $size): float
    {
        $key = $style.'/'.$size;

        if (! isset($this->richSpaceWidths[$key])) {
            $this->font($style, $size);
            $this->richSpaceWidths[$key] = $this->measureWidth('a a') - $this->measureWidth('aa');
        }

        return $this->richSpaceWidths[$key];
    }

    /**
     * A list of links as rich text, separated by commas - for the project and
     * receipt numbers, which point into other systems. A value without a base
     * URL to resolve against stays plain text.
     *
     * @param  iterable<mixed>  $values
     * @return array{html: string}
     */
    protected static function links(iterable $values, ?string $baseUrl): array
    {
        $parts = [];
        foreach ($values as $value) {
            if (! is_scalar($value)) {
                continue;
            }

            $text = e((string) $value);
            $parts[] = $baseUrl !== null && $baseUrl !== ''
                ? '<a href="'.e($baseUrl.$value).'">'.$text.'</a>'
                : $text;
        }

        // one paragraph, or the commas between the links would each become
        // a block of their own
        return ['html' => '<p>'.implode(', ', $parts).'</p>'];
    }

    /**
     * An e-mail address as a rich text link, so it is not hyphenated and can
     * be tapped on screen.
     *
     * @return array{html: string}
     */
    protected static function mailLink(string $address): array
    {
        $address = trim($address);

        return ['html' => '<p><a href="mailto:'.e($address).'">'.e($address).'</a></p>'];
    }

    /**
     * The project and receipt columns hold JSON arrays of numbers.
     *
     * @return list<mixed>
     */
    protected static function decodeList(mixed $json): array
    {
        if (is_array($json)) {
            return array_values($json);
        }

        $decoded = is_string($json) ? json_decode($json, true) : null;

        return is_array($decoded) ? array_values($decoded) : [];
    }

    protected static function configString(string $key): ?string
    {
        $value = config($key);

        return is_string($value) ? $value : null;
    }
}
