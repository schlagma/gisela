<?php

use App\Mail\LendingMessage;
use App\Mail\LendingReady;
use App\Mail\LendingRequest;

beforeEach(function (): void {
    config(['app.url' => 'https://gisela.example.org']);
});

test('mails about a lending name the project and link to it', function (string $mail, string $subject): void {
    $project = 'Summer & <b>Fest</b>';
    $mailable = $mail === 'ready' ? new LendingReady(42, $project) : new LendingMessage(42, $project, []);

    $mailable->assertHasSubject($subject);
    $mailable->assertSeeInHtml('Summer &amp; &lt;b&gt;Fest&lt;/b&gt;', false);
    $mailable->assertSeeInHtml('href="https://gisela.example.org/lending/42"', false);
    $mailable->assertSeeInText($project);
    $mailable->assertSeeInText('https://gisela.example.org/lending/42');
})->with([
    ['ready', 'Ausleihe bereit'],
    ['message', 'Neue Nachricht zur Ausleihe'],
]);

test('the mail about a new request links to the current requests', function (): void {
    $mailable = new LendingRequest;

    $mailable->assertHasSubject('Ausleihe-Anfrage');
    $mailable->assertSeeInHtml('href="https://gisela.example.org/lending/current"', false);
    $mailable->assertSeeInText('https://gisela.example.org/lending/current');
    expect(route('lending-all', absolute: false))->toBe('/lending/current');
});

test('mails are in the language of the recipient', function (string $locale, string $subject, string $text, string $otherText): void {
    $mailable = new LendingReady(42, 'Party')->locale($locale);

    $mailable->assertHasSubject($subject);
    $mailable->assertSeeInText($text);
    $mailable->assertDontSeeInText($otherText);
    $mailable->assertSeeInHtml($subject);
    $mailable->assertDontSeeInHtml($otherText);
})->with([
    'German' => ['de', 'Ausleihe bereit', 'Deine Ausleihe für Party ist bereit.', 'Your lending'],
    'English' => ['en', 'Lending ready', 'Your lending for Party is ready.', 'Deine Ausleihe'],
]);

test('mails are in the default language if the one of the recipient is unknown', function (?string $locale): void {
    app()->setLocale('en');
    $mailable = new LendingReady(42, 'Party')->locale($locale);

    $mailable->assertHasSubject('Ausleihe bereit');
    $mailable->assertSeeInText('Deine Ausleihe für Party ist bereit.');
    $mailable->assertDontSeeInText('Your lending');
    $mailable->assertDontSeeInHtml('Your lending');

    config(['app.email_locales.default' => 'en']);
    $mailable = new LendingReady(42, 'Party')->locale($locale);

    $mailable->assertHasSubject('Lending ready');
    $mailable->assertDontSeeInText('Deine Ausleihe');
})->with(['missing' => [null], 'not available' => ['fr']]);
