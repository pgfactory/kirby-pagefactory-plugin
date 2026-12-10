<?php

/**
 *
 * PageFactory for Kirby 4
 *
 * @version   0.5
 * @author    Dieter Stokar <https://pagefactory.info>
 * @copyright Usility GmbH <https://usility.ch>
 * @link      https://pagefactory.info
 * @license   MIT <https://opensource.org/licenses/MIT>
 */

require_once __DIR__ . '/vendor/autoload.php';

use PgFactory\PageFactory\PageFactory as PageFactory;
use PgFactory\PageFactory\Macros;
use PgFactory\PageFactory\TransVars;
use PgFactory\MarkdownPlus\Host;

// Provide MarkdownPlus with PageFactory's services. The closures are evaluated when MarkdownPlus needs them,
// so they see PageFactory's current state (language, override page). Dev mode is set in PageFactory::__construct().
Host::setTranslator(fn(string $key, string $default) =>
    PageFactory::$lang ? ((string)TransVars::getVariable($key, $default) ?: $default) : $default);
Host::setMacroHandler(fn(string $macroName, string $argStr) =>
    Macros::exists($macroName) ? Macros::execute($macroName, $argStr) : false);
Host::setPageResolver(fn() => $GLOBALS['pfyOverridePage'] ?? null);

if (!defined('PFY_PAGE_META_FILE_BASENAME')) {
    define('PFY_PAGE_META_FILE_BASENAME', 'z');
}

Kirby::plugin('pgfactory/pagefactory', [

    'controllers' => [
        'site' => function ($page, $pages, $site, $kirby) {
            return (new PageFactory())->prepareTemplateFields();
        }
    ],

    'snippets' => [     // Macros that are available in templates
        'css' =>            __DIR__ . '/snippets/_css.php',
        'img' =>            __DIR__ . '/snippets/img.php',
        'link' =>           __DIR__ . '/snippets/link.php',
        'field' =>          __DIR__ . '/snippets/field.php',
        'logo' =>           __DIR__ . '/snippets/logo.php',
        'nav' =>            __DIR__ . '/snippets/nav.php',
        'prevnextlinks' =>  __DIR__ . '/snippets/prevnextlinks.php',
        'sitemap' =>        __DIR__ . '/snippets/sitemap.php',
        //'sitesearch' =>     __DIR__ . '/snippets/sitesearch.php',
    ],

    'blueprints' => [
        'pages/'.PFY_PAGE_META_FILE_BASENAME => function() {    // == PFY_PAGE_META_FILE_BASENAME
            if (kirby()->option('pgfactory.pagefactory.autoPageBlueprint', false)) {
                require_once __DIR__ . '/src/panelHelper.php';
                return assembleBlueprint();
            }
        },
    ],

    'hooks' => [
        // experimental: avoid requests for .map files
        'route:before' => function (\Kirby\Http\Route $route, string $path) {
            if (str_ends_with($path, '.map')) {
                exit();
            }
            // when user opens panel -> update .txt files according to .md content:
            if (str_starts_with($path, 'panel/pages/')) {
                require_once __DIR__ . '/src/panelHelper.php';
                onPanelLoad($path);
            }
        },


        'page.render:after' => function (string $contentType, array $data, string $html, Kirby\Cms\Page $page) {
            return PageFactory::cleanUp($html);
        },

        // create initial .md content file for newly created pages:
        'page.create:after' => function (\Kirby\Cms\Page $page) {
            require_once __DIR__ . '/src/panelHelper.php';
            onPageCreateAfter($page);
        },

        // after user modified page content via panel -> update .md-files:
        'page.update:after' => function (\Kirby\Cms\Page $newPage, \Kirby\Cms\Page $oldPage) {
            require_once __DIR__ . '/src/panelHelper.php';
            onPageUpdateAfter($newPage);
        },

    ], // hooks

]);

