<?php

use App\Livewire\Inventory\Export;
use App\Models\Category;
use App\Models\Group;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->actingAs(User::factory()->withGroups(['admin'])->create());

    /** @var array<string, array<string, int>> $ids */
    $ids = [];
    foreach (['A', 'B', 'C'] as $name) {
        $ids['category'][$name] = Category::create(['title' => 'Category '.$name])->id;
        $ids['group'][$name] = Group::create(['title' => 'Group '.$name, 'email' => 'group@example.org'])->id;
        $ids['place'][$name] = Place::create(['title' => 'Place '.$name])->id;
    }
    $this->id = fn (string $relation, string $name): string => (string) $ids[$relation][$name];
    $createItem = fn (string $title, string $name, array $attributes): Item => Item::create($attributes + [
        'title' => $title,
        'category' => $ids['category'][$name],
        'group' => $ids['group'][$name],
        'place' => $ids['place'][$name],
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->old = $createItem('Old', 'A', ['date_of_receipt' => '2020-01-01', 'acquisition_cost' => 100]);
    $createItem('New', 'B', ['date_of_receipt' => '2025-01-01', 'acquisition_cost' => 500, 'borrowable' => false]);
    $createItem('Gone', 'C', ['date_of_receipt' => '2019-01-01', 'date_of_retirement' => '2024-06-01']);

    $this->export = function (array $properties): array {
        $page = Livewire::test(Export::class)->set($properties)->call('export', 'csv')->assertFileDownloaded();
        $lines = explode("\n", trim(base64_decode((string) $page->effects['download']['content'])));

        return array_map(fn (string $line): array => str_getcsv($line, escape: '\\'), $lines);
    };
});

test('the CSV export contains the items matching the filters', function (array $filters, array $titles): void {
    foreach (['category', 'group', 'place'] as $relation) {
        if (isset($filters[$relation])) {
            $filters[$relation] = array_map(fn (string $name): string => ($this->id)($relation, $name), $filters[$relation]);
        }
    }

    $rows = ($this->export)($filters);

    expect(array_column(array_slice($rows, 1), 1))->toBe($titles);
})->with([
    'default' => [[], ['Old', 'New']],
    'all' => [['notRetiredActive' => false], ['Old', 'New', 'Gone']],
    'retired only' => [['notRetired' => 'false'], ['Gone']],
    'received since' => [['dateOfReceiptActive' => true, 'dateOfReceipt' => '2025-01-01'], ['New']],
    'received before' => [['dateOfReceiptActive' => true, 'dateOfReceipt' => '2025-01-01', 'dateOfReceiptRelation' => '<'], ['Old']],
    'retired since' => [['notRetiredActive' => false, 'dateOfRetirementActive' => true, 'dateOfRetirement' => '2024-01-01'], ['Gone']],
    'cost from' => [['acquisitionCostActive' => true], ['New']],
    'cost below' => [['acquisitionCostActive' => true, 'acquisitionCostRelation' => '<'], ['Old']],
    'borrowable' => [['borrowableActive' => true], ['Old']],
    'not borrowable' => [['borrowableActive' => true, 'borrowable' => 'no'], ['New']],
    'one category' => [['categoryActive' => true, 'category' => ['B']], ['New']],
    'several categories' => [['notRetiredActive' => false, 'categoryActive' => true, 'category' => ['A', 'C']], ['Old', 'Gone']],
    'several categories without retired' => [['categoryActive' => true, 'category' => ['A', 'C']], ['Old']],
    'several groups' => [['groupActive' => true, 'group' => ['B', 'C']], ['New']],
    'several places' => [['placeActive' => true, 'place' => ['A', 'B']], ['Old', 'New']],
    'active filter without selection' => [['categoryActive' => true], ['Old', 'New']],
    'filter not active' => [['category' => ['B']], ['Old', 'New']],
]);

test('the CSV export contains all selected columns', function (): void {
    $this->old->update([
        'description' => '<p>Bright, "new"</p>',
        'condition' => 'Good',
        'number' => 4,
        'parent_item' => $this->old->id + 1,
        'date_of_retirement' => '2024-01-02',
        'acquisition_cost' => 99.5,
        'project' => '["P-1","P-2"]',
        'receipt' => '["R-1"]',
        'supplier' => 'Supplier',
        'date_of_accounting' => '2020-01-03',
        'guarantee_until' => '2022-01-04',
        'next_technical_inspection' => '2023-01-05',
    ]);
    $columns = [
        'InventoryNumber' => ['inventory.inventoryNumberShort', (string) $this->old->id],
        'Title' => ['inventory.title', 'Old'],
        'Description' => ['inventory.description', '<p>Bright, "new"</p>'],
        'Condition' => ['inventory.condition', 'Good'],
        'Number' => ['inventory.number', '4'],
        'PartOf' => ['inventory.partOf', (string) ($this->old->id + 1)],
        'Group' => ['inventory.group', 'Group A'],
        'Category' => ['inventory.category', 'Category A'],
        'Place' => ['inventory.place', 'Place A'],
        'DateOfReceipt' => ['inventory.dateOfReceipt', '2020-01-01'],
        'DateOfRetirement' => ['inventory.dateOfRetirement', '2024-01-02'],
        'AcquisitionCost' => ['inventory.acquisitionCost', '99.5 €'],
        'Project' => ['inventory.project', 'P-1, P-2'],
        'Receipt' => ['inventory.receipt', 'R-1'],
        'Supplier' => ['inventory.supplier', 'Supplier'],
        'DateOfAccounting' => ['inventory.dateOfAccounting', '2020-01-03'],
        'GuaranteeUntil' => ['inventory.guaranteeUntil', '2022-01-04'],
        'NextTechnicalInspection' => ['inventory.nextTechnicalInspection', '2023-01-05'],
        'Borrowable' => ['inventory.borrowable', __('inventory.yes')],
    ];
    $properties = ['notRetiredActive' => false];
    foreach (array_keys($columns) as $column) {
        $properties['column'.$column.'Active'] = true;
    }

    $rows = ($this->export)($properties);

    expect($rows[0])->toBe(array_map(fn (array $column): string => __($column[0]), array_values($columns)))
        ->and($rows[1])->toBe(array_column($columns, 1));
});

test('columns that are not selected are left out', function (): void {
    $rows = ($this->export)([
        'columnInventoryNumberActive' => false,
        'columnDescriptionActive' => false,
        'columnNumberActive' => false,
        'columnGroupActive' => false,
        'columnPlaceActive' => false,
    ]);

    expect($rows)->toBe([[__('inventory.title')], ['Old'], ['New']]);
});

test('the PDF export accepts filters', function (): void {
    Livewire::test(Export::class)
        ->set(['categoryActive' => true, 'category' => [($this->id)('category', 'A')]])
        ->call('export', 'pdf')
        ->assertFileDownloaded(contentType: 'application/pdf');
});

test('unknown export types are ignored', function (): void {
    Livewire::test(Export::class)->call('export', 'xml')->assertOk()->assertNoFileDownloaded();
});
