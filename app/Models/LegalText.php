<?php

namespace App\Models;

use App\Models\Concerns\RecordsActions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'type',
    'text_de',
    'text_en',
    'text_nl',
])]
#[Table(name: 'legal_texts')]
class LegalText extends Model
{
    use RecordsActions;

    protected function activityLogName(): string
    {
        return 'legal_text';
    }

    public function activityLogLabel(): string
    {
        $key = match ($this->getAttribute('type')) {
            'imprint' => 'common.imprint',
            'privacy' => 'common.privacyPolicy',
            'accessibility' => 'common.accessibility',
            default => null,
        };

        return $key === null ? (string) $this->getAttribute('type') : __($key, locale: config('app.locale'));
    }

    /** @return list<string> */
    protected function activityLogExcept(): array
    {
        return ['type'];
    }
}
