<?php

use App\Livewire\Inventory\Items\ItemImages;
use App\Models\Category;
use App\Models\Group;
use App\Models\InventoryImage;
use App\Models\Item;
use App\Models\Place;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake();

    $this->item = Item::create([
        'title' => 'Beamer',
        'category' => Category::create(['title' => 'Category'])->id,
        'place' => Place::create(['title' => 'Place'])->id,
        'group' => Group::create(['title' => 'Group', 'email' => 'group@example.org'])->id,
        'number' => 1,
        'project' => '[]',
        'receipt' => '[]',
        'borrowable' => true,
        'image' => '[]',
    ]);
    $this->actingAs(User::factory()->withGroups(['admin'])->create());
    $this->page = fn (): Testable => Livewire::test(ItemImages::class, ['id' => $this->item->id]);
});

/**
 * A JPEG file of 400 x 200 pixels, red on the left and blue on the right.
 */
function twoColoredJpeg(?int $orientation = null): UploadedFile
{
    $image = imagecreatetruecolor(400, 200);
    imagefilledrectangle($image, 0, 0, 199, 199, (int) imagecolorallocate($image, 255, 0, 0));
    imagefilledrectangle($image, 200, 0, 399, 199, (int) imagecolorallocate($image, 0, 0, 255));
    ob_start();
    imagejpeg($image, quality: 100);
    $jpeg = (string) ob_get_clean();

    if ($orientation !== null) {
        $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01".pack('n', $orientation)."\0\0\0\0\0\0";
        $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
    }

    return UploadedFile::fake()->createWithContent('photo.jpg', $jpeg);
}

/**
 * The name of the color of a pixel, given as a share of the width and height.
 */
function storedColor(float $x, float $y): string
{
    $image = imagecreatefromstring((string) Storage::get('item-images/'.InventoryImage::sole()->filename.'_200.avif'));
    assert($image !== false);
    $color = imagecolorsforindex($image, (int) imagecolorat($image, (int) (199 * $x), (int) (199 * $y)));

    return match (true) {
        $color['red'] > 200 && $color['blue'] < 60 => 'red',
        $color['blue'] > 200 && $color['red'] < 60 => 'blue',
        default => json_encode($color, JSON_THROW_ON_ERROR),
    };
}

test('the selected part of an image is stored in all sizes', function (): void {
    ($this->page)()
        ->set('imageUpload', twoColoredJpeg())
        ->assertSeeHtml('<cropper-canvas')
        ->call('uploadImage', 200, 0, 200, 200)
        ->assertHasNoErrors()
        ->assertSet('imageUpload', null)
        ->assertDontSeeHtml('<cropper-canvas');

    expect(storedColor(0.05, 0.5))->toBe('blue')->and(storedColor(0.95, 0.5))->toBe('blue');
    foreach ([200, 400, 600, 1000] as $size) {
        $dimensions = getimagesizefromstring((string) Storage::get('item-images/'.InventoryImage::sole()->filename."_{$size}.avif"));
        expect(array_slice((array) $dimensions, 0, 2))->toBe([$size, $size]);
    }
});

test('AVIF images can be cropped', function (): void {
    $image = imagecreatefromstring(twoColoredJpeg()->getContent());
    assert($image !== false);
    ob_start();
    imageavif($image, quality: 90);

    ($this->page)()
        ->set('imageUpload', UploadedFile::fake()->createWithContent('photo.avif', (string) ob_get_clean()))
        ->assertSeeHtml('<cropper-canvas')
        ->call('uploadImage', 200, 0, 200, 200)
        ->assertHasNoErrors();

    expect(storedColor(0.05, 0.5))->toBe('blue');
});

test('a selection outside of the image is limited to the image', function (int $x, int $y, int $width, int $height): void {
    ($this->page)()->set('imageUpload', twoColoredJpeg())->call('uploadImage', $x, $y, $width, $height)->assertHasNoErrors();

    expect(storedColor(0, 0))->toBe('red')->and(storedColor(1, 1))->toBe('blue');
})->with([
    'too large' => [0, 0, 5000, 5000],
    'negative' => [-50, -50, 400, 200],
]);

test('the selection refers to rotated photos as displayed', function (): void {
    // Displayed as 200 x 400 pixels with red at the top
    ($this->page)()->set('imageUpload', twoColoredJpeg(6))->call('uploadImage', 0, 200, 200, 200)->assertHasNoErrors();

    expect(storedColor(0.5, 0.05))->toBe('blue')->and(storedColor(0.5, 0.95))->toBe('blue');
});

test('unsuitable files are rejected', function (UploadedFile $file, string $rule): void {
    ($this->page)()
        ->set('imageUpload', $file)
        ->assertHasErrors(['imageUpload' => $rule])
        ->assertDontSeeHtml('<cropper-canvas')
        ->call('uploadImage', 0, 0, 100, 100)
        ->assertHasErrors('imageUpload');

    expect(InventoryImage::count())->toBe(0);
})->with([
    'no image' => fn (): array => [UploadedFile::fake()->create('manual.pdf', 10, 'application/pdf'), 'mimes'],
    'too large' => fn (): array => [UploadedFile::fake()->image('photo.jpg')->size(11000), 'max'],
    'too many pixels' => fn (): array => [UploadedFile::fake()->image('photo.png', 6001, 10), 'dimensions'],
]);

test('an upload can be canceled', function (): void {
    ($this->page)()->set('imageUpload', twoColoredJpeg())->call('cancelImageUpload')->assertSet('imageUpload', null);

    expect(InventoryImage::count())->toBe(0);
});
