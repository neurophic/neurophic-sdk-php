<?php

declare(strict_types=1);

use Neurophic\Laravel\Facades\Neurophic as NeurophicFacade;
use Neurophic\Laravel\NeurophicManager;
use Neurophic\Neurophic;

it('registers the manager as a singleton', function (): void {
    expect($this->app->make(NeurophicManager::class))
        ->toBe($this->app->make(NeurophicManager::class));
});

it('resolves the manager through the facade', function (): void {
    expect(NeurophicFacade::client())->toBeInstanceOf(Neurophic::class);
});

it('binds the core client to the manager instance', function (): void {
    expect($this->app->make(Neurophic::class))
        ->toBe($this->app->make(NeurophicManager::class)->client());
});

it('aliases the manager for container access by name', function (): void {
    expect($this->app->make('neurophic'))->toBeInstanceOf(NeurophicManager::class);
});
