<?php

use App\Livewire\Inventory\Export;
use App\Livewire\Inventory\Items\ItemsView;
use App\Livewire\Lending\LendingsView;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\LendingItem;
use App\Models\LendingMessage;
use App\Models\LendingRequest;
use App\Models\Place;
use App\Models\User;
use App\Pdf\InventoryExportPdf;
use App\Pdf\ItemPdf;
use App\Pdf\LendingPdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/**
 * The text of a PDF as pdftotext extracts it, or null when pdftotext is not
 * installed - the text assertions are skipped then, the rest still runs.
 */
function pdfText(string $pdf, bool $collapse = true): ?string
{
    $binary = is_executable('/usr/bin/pdftotext') ? '/usr/bin/pdftotext' : null;
    if ($binary === null) {
        return null;
    }

    $file = tempnam(sys_get_temp_dir(), 'gisela-pdf-');
    if ($file === false) {
        return null;
    }

    try {
        file_put_contents($file, $pdf);
        $text = shell_exec(escapeshellarg($binary).' -layout -enc UTF-8 '.escapeshellarg($file).' - 2>/dev/null');

        // collapse the layout spacing, so a phrase can be found whatever
        // column width it was set in
        if (! is_string($text)) {
            return null;
        }

        return $collapse ? (string) preg_replace('/\s+/u', ' ', $text) : $text;
    } finally {
        File::delete($file);
    }
}

/**
 * Asserts the PDF contains each of the given phrases, unless the text cannot
 * be extracted on this machine.
 *
 * @param  list<string>  $phrases
 */
function expectPdfText(string $pdf, array $phrases): void
{
    $text = pdfText($pdf);
    if ($text === null) {
        test()->markTestSkipped('pdftotext is not installed.');
    }

    foreach ($phrases as $phrase) {
        expect($text)->toContain($phrase);
    }
}

beforeEach(function (): void {
    app()->setLocale('en');
    config([
        'app.project_base_url' => 'https://projects.example.org/',
        'app.receipt_base_url' => 'https://receipts.example.org/',
    ]);

    $this->rich = '<p>A <strong>bright</strong> projector, see <a href="https://example.org/manual">the manual</a>.</p>'
        .'<ul><li><p>HDMI cable</p></li><li>Remote control</li></ul>';

    $this->category = Category::create(['title' => 'Event technology']);
    $this->place = Place::create(['title' => 'Store room']);
    $this->group = Group::create(['title' => 'Culture', 'email' => 'culture@example.org']);
    $this->parent = Item::create([
        'title' => 'Media trolley',
        'category' => $this->category->id,
        'place' => $this->place->id,
        'group' => $this->group->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => false,
        'image' => '[]',
    ]);
    $this->item = Item::create([
        'title' => 'Projector',
        'description' => $this->rich,
        'condition' => '<p>Lamp <em>replaced</em></p>',
        'category' => $this->category->id,
        'place' => $this->place->id,
        'group' => $this->group->id,
        'number' => 2,
        'date_of_receipt' => '2024-03-01',
        'acquisition_cost' => 1234.5,
        'project' => json_encode(['4711']),
        'receipt' => json_encode(['R-99']),
        'supplier' => 'Example Supplies Ltd',
        'guarantee_until' => '2027-01-01',
        'borrowable' => true,
        'image' => '[]',
        'parent_item' => $this->parent->id,
    ]);

    $this->admin = User::factory()->withGroups(['admin'])->create();
    $this->lending = LendingRequest::create([
        'user_id' => $this->admin->id,
        'name' => 'Erika Mustermann',
        'email' => 'applicant@example.org',
        'phone' => '+49 351 123456',
        'address' => 'Street 1',
        'organization' => 'Student council',
        'project_name' => 'Summer festival',
        'project_description' => $this->rich,
        'project_begin' => '2026-12-01',
        'project_end' => '2026-12-02',
        'pickup' => '2026-12-01 10:00',
        'return' => '2026-12-02 10:00',
        'pickup_notes' => '<p>Ring at the <strong>back door</strong></p>',
        'return_notes' => '<p>Return on <strong>a pallet</strong></p>',
        'notes' => '<p>Pick-up by <strong>van</strong></p>',
        'terms_accepted' => true,
        'group_id' => $this->group->id,
        'status' => '7',
        'deposit' => 50,
        'reject_date' => '2026-11-20 10:00:00',
        'reject_name' => 'Hanna Budget',
        'reject_reason' => '<p>Already <strong>booked</strong></p><ol><li>Try July</li></ol>',
    ]);
    LendingItem::create(['lending' => $this->lending->id, 'item' => $this->item->id, 'number' => 1]);
    LendingMessage::create([
        'lending' => $this->lending->id,
        'name' => 'Erika Mustermann',
        'user_id' => $this->admin->id,
        'date' => '2026-11-19 09:00:00',
        'text' => '<p>Is the <em>projector</em> still free?</p>',
    ]);
});

test('the item PDF lists all fields of the item', function (): void {
    // loaded the way ItemsView loads it: with the titles of category, place and group
    $item = Item::where('items.id', $this->item->id)
        ->join('categories', 'categories.id', '=', 'items.category')
        ->join('groups', 'groups.id', '=', 'items.group')
        ->join('places', 'places.id', '=', 'items.place')
        ->select('items.*', 'categories.title as category', 'groups.title as group', 'places.title as place')
        ->firstOrFail();

    $pdf = new ItemPdf()->render($item, $this->parent);

    expect($pdf)->toStartWith('%PDF');
    // the link annotations of the rich text and of the project number
    expect($pdf)->toContain('https://example.org/manual');
    expect($pdf)->toContain('https://projects.example.org/4711');

    expectPdfText($pdf, [
        'Projector',
        'bright',
        'HDMI cable',
        'Remote control',
        'the manual',
        'Event technology',
        'Store room',
        'Culture',
        '€1,234.50',
        '4711',
        'R-99',
        'Example Supplies Ltd',
        'Media trolley ('.$this->parent->id.')',
    ]);
});

test('the lending PDF contains every section of the request', function (): void {
    $items = DB::table('lending_items')
        ->where('lending', $this->lending->id)
        ->join('items', 'items.id', '=', 'lending_items.item')
        ->join('places', 'places.id', '=', 'items.place')
        ->select('items.id', 'items.title', 'places.title as place_title', 'lending_items.number')
        ->get();

    $pdf = new LendingPdf()->render(
        $this->lending->fresh() ?? $this->lending,
        $items,
        LendingMessage::where('lending', $this->lending->id)->get(),
    );

    expect($pdf)->toStartWith('%PDF');
    expect($pdf)->toContain('mailto:applicant@example.org');

    expectPdfText($pdf, [
        'Lending '.$this->lending->id,
        'Summer festival',
        'back door',
        'a pallet',
        'bright',
        'HDMI cable',
        'Student council',
        'applicant@example.org',
        '+49 351 123456',
        '2026-12-01 10:00',
        'van',
        'Projector',
        'Store room',
        'AB-OK',
        'HV-OK',
        'Pending',
        'Hanna Budget',
        'booked',
        'Try July',
        '€50.00',
        'Erika Mustermann (2026-11-19 09:00:00)',
        'still free?',
    ]);
});

test('the export PDF lists the selected columns and the cost total', function (): void {
    $rows = DB::table('items')
        ->join('categories', 'categories.id', '=', 'items.category')
        ->join('groups', 'groups.id', '=', 'items.group')
        ->join('places', 'places.id', '=', 'items.place')
        ->select('items.*', 'categories.title as category', 'groups.title as group', 'places.title as place')
        ->orderBy('items.id')
        ->get();

    $pdf = new InventoryExportPdf()->render(
        $rows,
        ['id', 'title', 'description', 'place', 'acquisition_cost'],
        ['Culture'],
    );

    expect($pdf)->toStartWith('%PDF');

    expectPdfText($pdf, [
        'Inventory',
        'Culture',
        'Projector',
        'Media trolley',
        'bright',
        'HDMI cable',
        'the manual',
        'Store room',
        '€1,234.50',
    ]);
});

test('the export PDF turns to landscape for many columns', function (): void {
    $rows = DB::table('items')
        ->join('categories', 'categories.id', '=', 'items.category')
        ->join('groups', 'groups.id', '=', 'items.group')
        ->join('places', 'places.id', '=', 'items.place')
        ->select('items.*', 'categories.title as category', 'groups.title as group', 'places.title as place')
        ->get();

    $portrait = new InventoryExportPdf()->render($rows, ['id', 'title']);
    $landscape = new InventoryExportPdf()->render($rows, InventoryExportPdf::COLUMNS);

    // A4 in points: 595.28 x 841.89
    expect($portrait)->toMatch('#/MediaBox \[0(\.0+)? 0(\.0+)? 595\.\d+ 841\.\d+\]#');
    expect($landscape)->toMatch('#/MediaBox \[0(\.0+)? 0(\.0+)? 841\.\d+ 595\.\d+\]#');
});

test('table heads are never hyphenated', function (): void {
    $rows = DB::table('items')->select('items.id', 'items.number')->get();

    // the number column is fitted to its values, which are far narrower
    // than its head; the head still has to stay one word
    $pdf = new InventoryExportPdf()->render($rows, ['id', 'number']);

    expectPdfText($pdf, ['Number']);
    expect(pdfText($pdf))->not->toContain('Num-');
});

test('description and condition stay table columns in a wide export', function (): void {
    app()->setLocale('de');

    $rows = DB::table('items')
        ->join('categories', 'categories.id', '=', 'items.category')
        ->join('groups', 'groups.id', '=', 'items.group')
        ->join('places', 'places.id', '=', 'items.place')
        ->select('items.*', 'categories.title as category', 'groups.title as group', 'places.title as place')
        ->get();

    $pdf = new InventoryExportPdf()->render($rows, InventoryExportPdf::COLUMNS);

    // no cell spanning the columns: every value sits in its own column
    expect($pdf)->not->toContain('/ColSpan');
    expectPdfText($pdf, [__('inventory.description'), __('inventory.condition'), 'bright', 'HDMI cable', 'replaced']);
});

test('dates are never broken across lines', function (): void {
    app()->setLocale('de');

    $rows = DB::table('items')
        ->join('categories', 'categories.id', '=', 'items.category')
        ->join('groups', 'groups.id', '=', 'items.group')
        ->join('places', 'places.id', '=', 'items.place')
        ->select('items.*', 'categories.title as category', 'groups.title as group', 'places.title as place')
        ->get();

    // the widest export, set at the smallest size: the date columns are
    // fitted to their values, so each one stays on a single line
    $export = pdfText(new InventoryExportPdf()->render($rows, InventoryExportPdf::COLUMNS), collapse: false);

    $items = DB::table('lending_items')
        ->where('lending', $this->lending->id)
        ->join('items', 'items.id', '=', 'lending_items.item')
        ->join('places', 'places.id', '=', 'items.place')
        ->select('items.id', 'items.title', 'places.title as place_title', 'lending_items.number')
        ->get();
    $lending = pdfText(new LendingPdf()->render(
        $this->lending->fresh() ?? $this->lending,
        $items,
        LendingMessage::where('lending', $this->lending->id)->get(),
    ), collapse: false);

    if ($export === null || $lending === null) {
        $this->markTestSkipped('pdftotext is not installed.');
    }

    // read in layout mode, a broken date would end up on two lines
    expect($export)->toContain('2024-03-01');
    expect($export)->toContain('2027-01-01');
    expect($export)->toMatch('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}/');
    expect($lending)->toContain('2026-12-01 10:00');
    expect($lending)->toContain('2026-11-20 10:00');
    expect($lending)->toContain('(2026-11-19 09:00:00)');
});

test('an export without matching items says so', function (): void {
    $pdf = new InventoryExportPdf()->render([], ['id', 'title']);

    expect($pdf)->toStartWith('%PDF');
    expectPdfText($pdf, [__('common.noEntriesFound')]);
});

test('the item page downloads its PDF', function (): void {
    Livewire::actingAs($this->admin)
        ->test(ItemsView::class, ['id' => $this->item->id])
        ->call('exportPdf')
        ->assertFileDownloaded(contentType: 'application/pdf');
});

test('the lending page downloads its PDF', function (): void {
    Livewire::actingAs($this->admin)
        ->test(LendingsView::class, ['id' => $this->lending->id])
        ->call('generatePdf')
        ->assertFileDownloaded(contentType: 'application/pdf');
});

test('the export page downloads a PDF', function (): void {
    Livewire::actingAs($this->admin)
        ->test(Export::class)
        ->set('columnAcquisitionCostActive', true)
        ->call('export', 'pdf')
        ->assertFileDownloaded(contentType: 'application/pdf');
});

test('only web and mail links from rich text end up in a PDF', function (): void {
    $html = '<p><a href="https://example.org/safe">safe</a> <a href="file:///etc/evil">file</a>'
        .' <a href="javascript:evil()">script</a></p>';

    $this->lending->update(['project_description' => $html, 'pickup_notes' => $html, 'return_notes' => $html, 'notes' => $html, 'reject_reason' => $html]);
    $message = LendingMessage::create([
        'lending' => $this->lending->id,
        'name' => 'Erika Mustermann',
        'user_id' => $this->admin->id,
        'date' => now(),
        'text' => $html,
    ]);
    $row = (object) ['id' => 1, 'description' => $html, 'condition' => $html];

    $pdfs = [
        [new LendingPdf()->render($this->lending->refresh(), [], [$message]), 6],
        [new InventoryExportPdf()->render([$row], ['id', 'description', 'condition'], []), 2],
    ];

    foreach ($pdfs as [$pdf, $links]) {
        // The safe link of every field is found, so a missing one means it was removed
        expect(substr_count($pdf, 'https://example.org/safe'))->toBe($links)
            ->and($pdf)->not->toContain('evil');
    }
});
