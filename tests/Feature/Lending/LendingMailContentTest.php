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
    ['ready', 'Ausleihe bereit | Lending ready'],
    ['message', 'Lending Message'],
]);

test('the mail about a new request links to the current requests', function (): void {
    $mailable = new LendingRequest;

    $mailable->assertHasSubject('Ausleihe-Anfrage | Lending Request');
    $mailable->assertSeeInHtml('href="https://gisela.example.org/lending/current"', false);
    $mailable->assertSeeInText('https://gisela.example.org/lending/current');
    expect(route('lending-all', absolute: false))->toBe('/lending/current');
});
