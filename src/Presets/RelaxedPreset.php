<?php

namespace MarcoKoepfli\LaravelPatrol\Presets;

use MarcoKoepfli\LaravelPatrol\Rules\NoDebugStatements;
use MarcoKoepfli\LaravelPatrol\Rules\NoEnvOutsideConfig;
use MarcoKoepfli\LaravelPatrol\Rules\NoUnescapedRequestData;

class RelaxedPreset implements Preset
{
    public function rules(): array
    {
        return [
            NoDebugStatements::class,
            NoEnvOutsideConfig::class,
            NoUnescapedRequestData::class,
        ];
    }
}
