<?php

use App\Election\PublicSimulation\PublicSimulationService;
use App\Election\Support\ElectionStorage;
use App\Election\Voting\AnonymousVoterAuthorization;
use App\Models\SimulationPrecinct;

beforeEach(function (): void {
    config()->set('election.review.access.enabled', false);
    config()->set('election.public_simulation.enabled', true);
    config()->set('election.public_simulation.participation_required', false);
    config()->set('election.voter.demo_random_fill_enabled', true);
    config()->set('election.voter.ballot_ui_profile', 'comelec_2022_facsimile');
    config()->set('session.driver', 'database');
    app(ElectionStorage::class)->reset();
});

test('role demo voter reaches a populated ballot and can fill remaining choices', function (): void {
    $simulations = app(PublicSimulationService::class);
    $round = $simulations->currentRound();
    $precinct = $round->precincts()->first();
    expect($precinct)->toBeInstanceOf(SimulationPrecinct::class);
    $simulations->open($precinct, $precinct->officer_code, '123456');
    $authorization = app(AnonymousVoterAuthorization::class)->issue();

    visit(route('election.role-demo.voter', ['code' => $authorization['code']]))
        ->assertSee('Enter your Voter Control Number')
        ->click('Begin voting')
        ->assertSee('Select your candidates')
        ->assertSee('ABELLA')
        ->assertSee('Fill remaining choices')
        ->click('@fill-remaining-choices')
        ->assertSee('Review:')
        ->assertSee('Sen. (12)')
        ->assertSee('Party List (1)')
        ->click('@review-ballot')
        ->assertSee('Review your ballot')
        ->click('Submit ballot')
        ->assertSee('Your ballot has been submitted')
        ->assertSee('Demo shortcut: tap the number to preview the printable ballot.')
        ->click('@open-voter-ballot-preview')
        ->assertSee('VVPAT preview')
        ->assertSee('This preview does not deposit, count, or accept the ballot.')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});

test('role demo voter defaults to one readable column and can use compact columns without losing a selection', function (): void {
    $simulations = app(PublicSimulationService::class);
    $round = $simulations->currentRound();
    $precinct = $round->precincts()->first();
    expect($precinct)->toBeInstanceOf(SimulationPrecinct::class);
    $simulations->open($precinct, $precinct->officer_code, '123456');
    $authorization = app(AnonymousVoterAuthorization::class)->issue();
    $candidateGridSelector = '[data-testid^="candidate-grid-"]';

    visit(route('election.role-demo.voter', ['code' => $authorization['code']]))
        ->on()->iPadPro()
        ->click('Begin voting')
        ->assertSee('Single-column view is active for easier reading.')
        ->assertAttribute('@toggle-compact-columns', 'aria-pressed', 'false')
        ->assertScript("document.querySelector('{$candidateGridSelector}').children.length === 1")
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->click('button[aria-label="Select candidate 1 ABELLA, ERNIE"]')
        ->click('@toggle-compact-columns')
        ->assertSee('Compact columns are active.')
        ->assertAttribute('@toggle-compact-columns', 'aria-pressed', 'true')
        ->assertScript("document.querySelector('{$candidateGridSelector}').children.length === 2")
        ->assertScript('document.documentElement.scrollWidth <= window.innerWidth')
        ->assertScript('document.querySelectorAll("[data-testid^=candidate-].bg-blue-50").length > 0')
        ->assertNoJavaScriptErrors()
        ->assertNoConsoleLogs();
});
