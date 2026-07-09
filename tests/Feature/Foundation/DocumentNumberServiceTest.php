<?php

use App\Models\FundCluster;
use App\Services\DocumentNumberService;
use Illuminate\Support\Carbon;

function dns_fundCluster(string $code = '01'): FundCluster
{
    return FundCluster::create([
        'code' => $code,
        'name' => "Test Fund Cluster {$code}",
        'is_active' => true,
    ]);
}

it('generates sequential monthly jev numbers', function () {
    $fundCluster = dns_fundCluster();
    $service = app(DocumentNumberService::class);
    $date = Carbon::parse('2026-07-15');

    expect($service->next('jev', $fundCluster->id, $date))->toBe('01-2026-07-0001')
        ->and($service->next('jev', $fundCluster->id, $date))->toBe('01-2026-07-0002')
        ->and($service->next('jev', $fundCluster->id, $date))->toBe('01-2026-07-0003');
});

it('resets jev numbering each month', function () {
    $fundCluster = dns_fundCluster();
    $service = app(DocumentNumberService::class);

    expect($service->next('jev', $fundCluster->id, Carbon::parse('2026-07-15')))->toBe('01-2026-07-0001')
        ->and($service->next('jev', $fundCluster->id, Carbon::parse('2026-08-01')))->toBe('01-2026-08-0001');
});

it('generates dv numbers in the monthly format', function () {
    $fundCluster = dns_fundCluster('05');
    $service = app(DocumentNumberService::class);

    expect($service->next('dv', $fundCluster->id, Carbon::parse('2026-01-05')))->toBe('05-2026-01-0001');
});

it('generates ors numbers per year across months', function () {
    $fundCluster = dns_fundCluster();
    $service = app(DocumentNumberService::class);

    expect($service->next('ors', $fundCluster->id, Carbon::parse('2026-01-15')))->toBe('01-2026-00001')
        ->and($service->next('ors', $fundCluster->id, Carbon::parse('2026-09-20')))->toBe('01-2026-00002')
        ->and($service->next('ors', $fundCluster->id, Carbon::parse('2027-01-04')))->toBe('01-2027-00001');
});

it('generates deposit numbers with the DEP prefix', function () {
    $fundCluster = dns_fundCluster();
    $service = app(DocumentNumberService::class);

    expect($service->next('dep', $fundCluster->id, Carbon::parse('2026-07-15')))->toBe('DEP-2026-07-0001');
});

it('keeps independent sequences per document type and fund cluster', function () {
    $regular = dns_fundCluster('01');
    $internal = dns_fundCluster('05');
    $service = app(DocumentNumberService::class);
    $date = Carbon::parse('2026-07-15');

    expect($service->next('jev', $regular->id, $date))->toBe('01-2026-07-0001')
        ->and($service->next('dv', $regular->id, $date))->toBe('01-2026-07-0001')
        ->and($service->next('jev', $internal->id, $date))->toBe('05-2026-07-0001')
        ->and($service->next('jev', $regular->id, $date))->toBe('01-2026-07-0002');
});

it('rejects unknown document types', function () {
    $fundCluster = dns_fundCluster();
    $service = app(DocumentNumberService::class);

    $service->next('invoice', $fundCluster->id, Carbon::parse('2026-07-15'));
})->throws(DomainException::class);

it('rejects an unknown fund cluster', function () {
    $service = app(DocumentNumberService::class);

    $service->next('jev', 999, Carbon::parse('2026-07-15'));
})->throws(DomainException::class);
