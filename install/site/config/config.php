<?php

if (!defined('PFY_DOCROOT')) {
    define('PFY_DOCROOT', $_SERVER['DOCUMENT_ROOT'].'/');
}
if (!defined('PFY_BASE_OFFSET')) { // if not defined in parent folder, offset is ''
    define('PFY_BASE_OFFSET', '');
}
if (!defined('PFY_APP_BASE_PATH')) {
    define('PFY_APP_BASE_PATH', dirname($_SERVER['SCRIPT_FILENAME']).'/');
}
if (!defined('PFY_KIRBY_BASE_PATH')) {
    define('PFY_KIRBY_BASE_PATH', PFY_APP_BASE_PATH . PFY_BASE_OFFSET);
}
if (!defined('PFY_PAGE_META_FILE_BASENAME')) {
    define('PFY_PAGE_META_FILE_BASENAME', 'z');
}


// Defaults recommended by PageFactory plugin:
return [
    'debug' => false,
    // 'languages' => true, // enables language option in Panel

    'thumbs' => [
        'interlace' => true,
        'format' => 'webp',
    ],
    // define Kirby's session times:
    // 'session' => [
    //     'durationNormal' => 86400,    //Standard: 2 hours = 7200
    //     'durationLong'   => 1209600,  // Standard: 2 weeks
    //     'timeout'        => 86400,    // Standard: 30 minutes inactivity = 1800
    // ],

    // define Kirby's login mode, e.g. allow login by mailed access-code:
    // 'auth' => [
    //    'methods' => ['webauthn','password','code']
    // ],
    // 'auth.challenge.email.from' => 'webmaster@domain.net',


    'pgfactory.markdownplus' => [
        // 'smartypants'        => false,  // activate smartypants (default: true)
        // 'processInlinePhp'   => true,   // activate inline PHP expressions, e.g. ≺?= $var ?≻ (default: false)
        // 'divblockChars'      => '@%:',  // chars identifying DIV-Blocks, (default: '@%')
        // 'autoConvertLinks'   => true,   // automatically convert URLs and email addresses to <link> tags  (default: false)
        // 'enableIcons'        => false,  // makes icons available in markdown (default: true)
        // 'compileCodeBlocks'  => false,  // If active, parses output, finds <code> elements and
        //  applies md-compilation to the content -> permits to
        // format code-blocks, e.g. highlight (default: true)
        // 'accessCodeKey'      => 'key' , // URL-query-key to submit AccessCode, default: 'a' (e.g. ?a=ABCDEF)
    ],

    'pgfactory.pagefactory' => [
        // 'defaultLanguage'               => 'de',   // multilang -> configure in panel instead! (Opt. use 'Code: de2' and 'PHP locale string: de_DE')
        // 'locale'                        => 'de_CH',// default: 'en_GB'
        'webmaster_email'               => true, // guess webmaster address based on $_SERVER['SERVER_NAME']
        // 'webmaster_email'               => 'webmaster@MY-DOMAIN.NET', // define a webmaster address
        // 'emailDevModeOverride'          => 'test@MY-DOMAIN.NET',     // email used for forms in dev mode
        // 'robots'                        => true,   // inject "robots" elem in HTML header
        'enableCodeBlock'               => 'before', // [b or a] whether and where to render code-blocks relative to output of .md files

        // Control Dev-Mode:
         'productionHostPathPattern'     => 'onair', // activates dev-mode, if false or pattern is not contained in path resp. PFY_BASE_OFFSET
        // 'productionHostPathPattern'     => false, // dev-mode is always enabled
        // 'productionHostPathPattern'     => true, // dev-mode is always disabled

        // 'productionModeDataPath'        => '../production_mode_db/', // if defined, ~data/ is redirected here in production mode
        // 'lazyLoading'                   => false,   // disable lazy loading of images
        // 'favicon'                       => PFY_BASE_OFFSET.'assets/favicon/favicon.png', // defines source favicon file
        // 'excludeFilesRegex'             => '\.old\.md$',// regex pattern to exclude certain .md files from rendering
        // 'pageSwipeEnabled'              => true,  // enables page switching by right and left swipes on touch devices
        // 'pageSwitchingKeysEnabled'      => true,  // enables page switching by right and left cursor keys
        // 'default-nav'                   => false,  // omit automatic loading of NAV resources
                // Note: normally, nav() is used in templates, but that's too late for loading assets.
                // Thus, Pfy loads NAV assets, unless option 'default-nav' is false
        // 'externalLinksToNewWindow'      => false,  // -> used by Link() -> whether to open external links in new window
        // 'imageAutoQuickzoom'            => false,  // -> default for Img() macro
        // 'imageAutoSrcset'               => false,  // -> default for Img() macro
        // 'includeMetaFileContent'        => false,  // -> option for website using '(include: *.md)' in metafile
                                                      // e.g. when converting from MdP site to Pfy
        // 'screenSizeBreakpoint'          => 480,    // Value used by JS to switch body classes ('pfy-large-screen' and 'pfy-small-screen')
        // 'supportExportAsIframe'         => '*',    // Enables Access-Control-Allow-Origin support, to activate use ?iframe

        // 'keepDbHistory'                 => 6,      // If true, old state is copied to dated file (e.g. /.history/xx) whenever 
                                                      // a DB is updated; int arg = number of month to keep
        // 'enablePageCache'               => true,   // -> caching of template variables, e.g. 'pageContent' etc.
        // 'variablesAvailableInTemplates' => true,   // if true, all TransVars are available in PHP templates
        // 'maintainSitemap'               => false,  // if false, sitemap.txt file generation is inhibited (default: !loggedIn)
        // 'activateSiteSearch'            => false,  // if true, site-search is activated as part of the navigation menu
        // 'autoPageBlueprint'             => true,   // if true, panel/site/pages -> blueprints are composed by Pagefactory to edit .md files

        // Options for dev phase:
        // 'debug_checkMetaFiles'          => true,   // if true, Pagefactory will skip checks for presence of metafiles
        // 'debug_compileScssWithSrcRef'   => true,   // injects ref to source SCSS file&line in compiled CSS
        // 'debug_logIP'                   => true,   // if true, serverLog() includes agent's IP address
    ],

  /* Uncomment to enable management of download folders starting with '_' (e.g. for _downloads):
    'routes' => [
        [
            // manage access to folders starting with '_' -> typically for downloads:
            'pattern' => '(_(:all))',
            'action'  => function () {
                $file = $this->arguments[0];
                require_once 'site/plugins/pagefactory/src/downloadHelper.php';
                respondWithDownload($file, accessCritearia: 'loggedin|localhost');
            }
        ],
    ],
  */
    
    /* Uncomment to enable Kirby-Cache support:
        // note: caching always disabled while in debug mode.
        'cache' => [
            'pages' => [
                'active' => true,
                'ignore' => function () {
                    $cacheFlagFile = 'site/cache/pagefactory/last-cache-update.txt';
                    $lastCacheRefresh = file_exists($cacheFlagFile) ? filemtime($cacheFlagFile) : 0;
                    if (date('d', $lastCacheRefresh) !== date('d')) {
                        return true; // cache expired, don't cache, let PageFactory re-build pages
                    }
                    return false; // page may be cached
                }
            ],
        ],
    */
];
