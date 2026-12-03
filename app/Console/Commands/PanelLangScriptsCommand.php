<?php

namespace App\Console\Commands;

use App\Support\PanelLanguage;
use Illuminate\Console\Command;

/**
 * Writes public/lang/{code}.js (window.LP_T = {...}) from lang/{code}.json, so the library panel's
 * JavaScript translations load as one cached file instead of inline on every page.
 * Run after changing any lang/*.json; until then the layout falls back to the inline dictionary.
 */
class PanelLangScriptsCommand extends Command
{
    protected $signature = 'panel-lang:js';

    protected $description = 'Build public/lang/{code}.js from lang/{code}.json for the library panel';

    public function handle(): int
    {
        foreach (PanelLanguage::codes() as $code) {
            if ($code === PanelLanguage::DEFAULT) {
                continue;
            }
            $path = PanelLanguage::scriptPath($code);
            $dict = PanelLanguage::dictionary($code);
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0755, true);
            }
            file_put_contents($path, 'window.LP_T=' . json_encode((object) $dict, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . ";\n");
            $this->line($code . ': ' . count($dict) . ' strings → public/lang/' . $code . '.js');
        }

        return self::SUCCESS;
    }
}
