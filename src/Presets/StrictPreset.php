<?php

namespace MarcoKoepfli\LaravelPatrol\Presets;

use MarcoKoepfli\LaravelPatrol\Rules\NoBusinessLogicInControllers;
use MarcoKoepfli\LaravelPatrol\Rules\NoDebugStatements;
use MarcoKoepfli\LaravelPatrol\Rules\NoEnvOutsideConfig;
use MarcoKoepfli\LaravelPatrol\Rules\NoExit;
use MarcoKoepfli\LaravelPatrol\Rules\NoQueriesInBlade;
use MarcoKoepfli\LaravelPatrol\Rules\NoRawSqlInterpolation;
use MarcoKoepfli\LaravelPatrol\Rules\NoStringRouteActions;
use MarcoKoepfli\LaravelPatrol\Rules\NoSuperglobals;
use MarcoKoepfli\LaravelPatrol\Rules\NoUnescapedRequestData;
use MarcoKoepfli\LaravelPatrol\Rules\NoUnguardedModels;
use MarcoKoepfli\LaravelPatrol\Rules\NoUnvalidatedMassAssignment;
use MarcoKoepfli\LaravelPatrol\Rules\PreventLazyLoading;
use MarcoKoepfli\LaravelPatrol\Rules\UseAttributeAccessors;
use MarcoKoepfli\LaravelPatrol\Rules\UseBladeComponents;
use MarcoKoepfli\LaravelPatrol\Rules\UseFormRequests;
use MarcoKoepfli\LaravelPatrol\Rules\UseResourceControllers;

class StrictPreset implements Preset
{
    public function rules(): array
    {
        return [
            NoDebugStatements::class,
            NoEnvOutsideConfig::class,
            NoUnescapedRequestData::class,
            NoExit::class,
            NoQueriesInBlade::class,
            NoRawSqlInterpolation::class,
            NoStringRouteActions::class,
            NoSuperglobals::class,
            NoUnvalidatedMassAssignment::class,
            UseFormRequests::class,
            NoBusinessLogicInControllers::class,
            NoUnguardedModels::class,
            PreventLazyLoading::class,
            UseAttributeAccessors::class,
            UseBladeComponents::class,
            UseResourceControllers::class,
        ];
    }
}
