<?php

namespace PgFactory\PageFactory;

use Kirby;
use Kirby\Http\Url;
use ScssPhp\ScssPhp\Exception\SassException;
use PgFactory\MarkdownPlus\Permission;

 // System Paths:
 // defined in config.php:
 //  PFY_DOCROOT            = /path/to/localhost/
 //  PFY_APP_BASE_PATH      = /path/to/localhost/app/
 //  PFY_BASE_OFFSET        = onair/
 //  PFY_KIRBY_BASE_PATH    = /path/to/localhost/app/onair/     = PFY_APP_BASE_PATH . PFY_BASE_OFFSET

$pfyOverridePage = null;

 // System URLs:
define('PFY_HOST_URL',                  ($_SERVER['REQUEST_SCHEME']??'') . '://' . ($_SERVER['HTTP_HOST']??'') . '/'); // https://domain.net/
define('PFY_APP_BASE_URL',              URL::index().'/');    // https://domain.net/webapp/
define('PFY_PAGE_URL',                  pfyPage()->url() . '/'); // https://domain.net/webapp/pg1/

 // Further Urls and Paths:
define('PFY_PLUGIN_PATH',               dirname(__DIR__) . '/'); // site/plugins/pagefactory/
define('PFY_CONTENT_ASSETS_PATH',       PFY_KIRBY_BASE_PATH . 'content/assets/');

define('PFY_PAGE_PATH',                 pfyPage()->root() . '/');
define('PFY_PAGE_URI',                  pfyPage()->uri() . '/');
define('PFY_PAGE_ID',                   pfyPage()->id());

define('PFY_SVG_ICONS_PATH',            PFY_KIRBY_BASE_PATH . 'site/plugins/markdownplus/assets/svg-icons/');
define('PFY_CONFIG_PATH',               PFY_KIRBY_BASE_PATH . 'site/config/');
define('PFY_CONFIG_FILE',               PFY_CONFIG_PATH.'config.php');
define('PFY_CUSTOM_PATH',               PFY_KIRBY_BASE_PATH . 'site/custom/');
define('PFY_CUSTOM_DATA_PATH',          PFY_CUSTOM_PATH.'data/');
if (!defined('PFY_LOGS_PATH')) {
    define('PFY_LOGS_PATH',             PFY_KIRBY_BASE_PATH . 'site/logs/');
}
if (!defined('PFY_CACHE_PATH')) {
    define('PFY_CACHE_PATH',            PFY_KIRBY_BASE_PATH . 'site/cache/pagefactory/');
}
if (!defined('PFY_LOGIN_LOG_FILE')) {
    define('PFY_LOGIN_LOG_FILE', 'login-log.txt');
}
define('PFY_PUBLIC_DOWNLOAD_PATH',      '~/download/');      // public download folder
if (!defined('PFY_PROTECTED_DOWNLOAD_PATH')) {  // protected folder to download from
    define('PFY_PROTECTED_DOWNLOAD_PATH','~/download/_/');
}

const PFY_GITTAG_FILE =                 PFY_KIRBY_BASE_PATH.'site/custom/gittag.txt';
const PFY_CRASH_RELOAD_FILE =           PFY_KIRBY_BASE_PATH.'site/logs/first-reload-after-crash.txt';
const PFY_SITEMAP_FILE =                '~/sitemap.txt';

const PFY_UPLOAD_FOLDER =               '~/uploads/';
define('PFY_DEFAULT_MAX_UPLOAD_SIZE',    intval(ini_get('upload_max_filesize')));

define('PFY_WEBMASTER_EMAIL_CACHE',     PFY_CACHE_PATH.'webmaster-email.txt');
define('PFY_INSTALLATION_PATH_CHECK',   PFY_CACHE_PATH.'installation-path.txt');
define('PFY_TIMESTAMP', '_timestamp');
define('PFY_RECKEY', '_reckey');


 // misc constants:
const PFY_CSS_LAYER_NAME =              'base';
const PFY_CSS_COMPONENT_LAYER_NAME =    'components';
const PFY_KIRBY_ASSETS_BASE_URL =       PFY_APP_BASE_URL . PFY_BASE_OFFSET;
const PAGED_POLYFILL_SCRIPT =           PFY_KIRBY_ASSETS_BASE_URL.'media/plugins/pgfactory/pagefactory/js/paged.polyfill.min.js';
const PFY_DEFAULT_LOCALE =              'en_GB';
const PFY_DEFAULT_FAVICON_FILE =        PFY_KIRBY_BASE_PATH . 'assets/favicon/favicon.png';
const PFY_IMG_PLACEHOLDER =             PFY_KIRBY_ASSETS_BASE_URL.'media/plugins/pgfactory/pagefactory/icons/hourglass.png';


 // use this name for meta-files (aka text-files) in page folders:
if (!defined('PFY_PAGE_META_FILE_BASENAME')) {
    define('PFY_PAGE_META_FILE_BASENAME', 'z');
}

define('OPTIONS_DEFAULTS', [
    'defaultLanguage'               => 'en',  // default language used, if none is available from Kirby
    'default-nav'                   => true,  // automatically loads NAV assets
    'externalLinksToNewWindow'      => true,  // -> used by Link() -> whether to open external links in new window
    'imageAutoQuickzoom'            => true,  // -> default for Img() macro
    'imageAutoSrcset'               => true,  // -> default for Img() macro
    'includeMetaFileContent'        => false, // -> option for website using '(include: *.md)' in metafile
                                              // e.g. when converting from MdP site to Pfy
    'screenSizeBreakpoint'          => 480,   // Value used by JS to switch body classes ('pfy-large-screen' and 'pfy-small-screen')
    'webmaster_email'               => '',    // email address of webmaster
    // 'timezone' => 'Europe/Zurich', // PageFactory tries to guess the timezone - you can override this manually
]);



require_once __DIR__ . '/helper.php';


class PageFactory
{
    public static $debug;
    public static $dev;
    public static $productionMode;
    public static $lang;
    public static $langCode;
    public static $defaultLanguage;
    public static $supportedLanguages;
    public static $webmasterEmail;
    public static $pg;
    public static $md;
    public static string $timezone;
    public static string $locale;
    public static $isLocalhost;
    public static $user;
    public static $userName;
    public static $availableIcons;
    public static $assets;
    public static $config;
    public static $customConfigPath = PFY_CONFIG_PATH;
    public static $dataPath = PFY_CUSTOM_DATA_PATH;
    public static bool $forceAssetsUpdate = false;

    public static bool $lazyLoading = false;
    public static bool $renderingClosed = false;
    public static bool $addSectionInnerWrapper = false;
    public static string $sectionWrapperClass = '';
    public static bool $slidingPanels = false;
    public static object|null $overridePage = null;
    public static array|null $allPagesContent = null;


    public function __construct()
    {
        self::checkInstallation();

        self::$dev = Utils::determineDevState();
        self::$productionMode = !self::$dev;
        \PgFactory\MarkdownPlus\Host::setDev(self::$dev);
        Utils::prepareDataPaths();
        Cache::init(); // force cache reset on first request every day, inhibit cache in debug mode

        // find available icons:
        self::$availableIcons = findAvailableIcons();

        Extensions::findExtensions();

        Utils::loadPfyConfig();
        Utils::determineLanguage();
        self::$isLocalhost = isLocalhost();
    } // __construct


    /**
     * @return array
     * @throws Kirby\Exception\InvalidArgumentException
     * @throws Kirby\Exception\LogicException
     */
    public function prepareTemplateFields(): array
    {
        $pageFields = null;
        if (Cache::$pageCachingEnabled && $this->checkAccessRestriction()) {
            $pageFields = Cache::checkPageCache();
        }

        if (!$pageFields) {
            self::init();
            Utils::prepareUserRelatedVars();
            $pageFields = [
                'lang'                      => self::$langCode,
                'baseUrl'                   => PFY_APP_BASE_URL,
                'generator'                 => Utils::renderGenerator(),
                'adminPanelLink'            => Utils::renderAdminPanelLink(),
                'favicon'                   => Utils::renderFavicon(),
                'homeLink'                  => Utils::renderHomeLink(),
                'loggedInAs'                => Utils::$loggedIn,
                'loginLink'                 => Utils::$loginLink,
                'username'                  => self::$userName,
                'loginButton'               => Utils::$loginButton,

                'pageContent'               => $this->renderPageContent(),

                // variables that might be defined in Frontmatter:
                'headTitle'                 => Utils::renderHeadTitle(),
                'smallScreenHeader'         => Utils::renderSmallScreenHeader(),
                'langSelection'             => Utils::renderLanguageSelector(),

                // the major page defining variables:
                'headInjections'            => Page::renderHeadInjections(),
                'bodyTagClasses'            => Utils::renderBodyTagClasses(),
                'bodyTagAttributes'         => Page::get('bodyTagAttributes'),
                'bodyEndInjections'         => Page::renderBodyEndInjections(),
                'cacheIndicator'            => '',
            ];

            if (kirby()->option('pgfactory.pagefactory.variablesAvailableInTemplates')) {
                foreach (TransVars::$variables as $varName => $varValue) {
                    $pageFields[$varName] = $varValue;
                }
            }
            self::$renderingClosed = true;
            Cache::updatePageCache($pageFields);
        }
        $pageFields['localhost'] = isLocalhost();
        $pageFields['debug'] = self::$debug;
        $pageFields['dev'] = self::$dev;
        return $pageFields;
    } // prepareTemplateFields


    /**
     * @return void
     */
    private function init(): void
    {
        Utils::importKirbyFieldsToVariables();
        TransVars::init();
        Utils::prepareWebmasterEmail();

        if (!file_exists(PFY_KIRBY_BASE_PATH.'site/plugins/pagefactory/assets/css/-pagefactory.css')) {
            self::$forceAssetsUpdate = true;
        }

        SiteNav::init(); // determines site structure, prev and next pages/links

        self::$timezone = Utils::getTimezone();
        self::$locale = Utils::getCurrentLocale();

        self::$user = Permission::checkPageAccessCode();
        self::$userName = is_object(self::$user) ? (string)self::$user->nameOrEmail() : (self::$user ?: '');

        // load custom variables:
        TransVars::loadVariablesFromFolder('site/custom/variables/');

        Extensions::loadExtensions();
        Utils::checkInstallationPath();
        if (Extensions::$loadedExtensions['PageElements']??false) {
            (Extensions::$loadedExtensionObjects['PageElements'])->handleAdminRequests();
        }

        if (self::$dev) {
            Assets::compileAssets();
        }

        Utils::prepareGenericVariables();
        preparePath(PFY_LOGS_PATH);
        Utils::showPendingMessage();
        Utils::handleAgentRequests();
        Macros::initMacros();

        // handle site-search query:
        if ($_GET['q'] ?? false) {
            self::$allPagesContent = $this->renderAllPages();
        }

        Utils::queuePfyIconDefinitions();

        Download::handler(); // handle '?download=filename' requests
    } // init



    /**
     * Wrapper for renderPageContentInner(). Catches errors and redirects to error page while in productive mode.
     * @return string
     * @throws Kirby\Exception\LogicException
     * @throws SassException
     */
    public function renderPageContent(): string
    {
        Extensions::extensionsFinalCode();
        Utils::handleAgentRequestsOnRenderedPage();

        // in dev mode: let exceptions propagate for debugging:
        if (self::$dev) {
            return $this->renderPageContentInner();
        }

        // in productive mode: catch errors, try flush-cache-and-reload once, then give up:
        try {
            return $this->renderPageContentInner();

        } catch (\Exception $e) {
            // first attempt: flush cache and reload page:
            if (!file_exists(PFY_CRASH_RELOAD_FILE)) {
                mylog($e->getMessage().".\n=> Now clearing cache and reloading page.");
                writeFile(PFY_CRASH_RELOAD_FILE, '');
                Utils::sendMail([
                    'to'          => self::$webmasterEmail,
                    'subject'     => 'PageFactory: Fatal error on page '.pfyPage()->url(),
                    'body'        => $e->getMessage()."\n\nNow clearing cache and reloading page.",
                ]);
                Cache::flushAll();
                mylog("=== reloading after first attempt to flush cache. ===");
                reloadAgent();
            }
            // second attempt failed: give up and return error msg:
            unlink(PFY_CRASH_RELOAD_FILE);
            mylog($e->getMessage().".\n=> Second attempt to flush cache failed.\nGiving up now.");
            Utils::sendMail([
                'to'          => self::$webmasterEmail,
                'subject'     => 'PageFactory: Fatal error second run on page '.pfyPage()->url(),
                'body'        => $e->getMessage()."\n\nSecond attempt to flush cache failed. Giving up now.",
            ]);
            return 'An error occurred on the server - please try again later';
        }
    } // renderPageContent


    /**
     * Renders the actual content of the current page,
     *   i.e. what is invoked in template as {{ page.text.kirbytext | raw }}
     * @param object|null $page
     * @return string
     * @throws \Exception
     */
    private function renderPageContentInner(?object $page = null): string
    {
        $html = '';
        $inx = 0;
        $page = $page ?? pfyPage(); // allow for override of current page

        if (self::$config['includeMetaFileContent']) {
            // get and compile meta-file's text field:
            if ($mdStr = $page->text()->value()) {
                $html = TransVars::compile($mdStr. "\n\n", $inx);
            }
        }

        // load content from .md files:
        $html .= $this->loadMdFiles($page->root());

        // finalize:
        if ($html) {
            TransVars::lastPreparations();

            // resolve (nested) variables:
            $cnt = 3;
            while ($cnt-- && str_contains($html, '{{')) {
                $html = TransVars::resolveVariables($html);
            }
            $html = unshieldStr($html);

            // handle protected variables '{! ... !}:
            if (str_contains($html, '{! ')) {
                $html = str_replace(['{! ', ' !}'], ['{{ ', ' }}'], $html);
                $html = TransVars::resolveVariables($html);
            }

            $html = str_replace(['{!!{', '}!!}', '⟮'], ['{{', '}}', '('], $html);
        }

        return Page::renderBody($html);
    } // renderPageContentInner


    /**
     * @param string $path
     * @return string
     * @throws \Exception
     */
    private function loadMdFiles(string $path): string
    {
        // check page access restriction:
        if (!$this->checkAccessRestriction()) {
            // insufficient privilege -> show login form instead (via $pg->overrideContent)
            return '';
        }

        $excludePattern = kirby()->option('pgfactory.pagefactory.excludeFilesRegex');
        $files = getDir("$path/*.md");

        // first find .meta.md files (only containing frontmatter but no content):
        foreach ($files as $i => $file) {
            if (str_contains('#-_', basename($file)[0])) {
                unset($files[$i]);
                continue;
            }
            if (str_ends_with($file, '.meta.md')) {
                $mdStr = getFile($file, 'cstyle,emptylines,twig');
                Frontmatter::extract($mdStr);
                Frontmatter::propagateStyles('pfy-main');
                unset($files[$i]);

            // optionally exclude certain files from the rendering process:
            } elseif ($excludePattern && preg_match("/$excludePattern/", $file)) {
                unset($files[$i]);
            }
        }

        $slidingPanelsMode = !strcasecmp((string)pfyPage()->mode()->value(), 'slidingPanels');
        $slidingPanelsHeader = '';
        $sectionTitles = [];
        $mdContents = [];
        $outerWrapper1 = $outerWrapper2 = '';
        $abort = false;

        // sort out remaining files:
        foreach ($files as $i => $file) {
            // ignore language specific files in multilungual site, that don't match the current language:
            if ((sizeof(self::$supportedLanguages) > 1) && preg_match('/ \. (\w\w) \.md $/x', basename($file), $m)) {
                if ($m[1] !== self::$lang) {
                    unset($files[$i]);
                    continue;
                }
            }

            $mdStr = getFile($file, 'cstyle');

            // handle pseudo macro "{{ include() }} -> inject text from file:
            $mdStr = $this->handleIncludes($mdStr);

            // check for end-of-page tag:
            if (str_contains($mdStr, '__EOP__')) {
                $abort = true; // skip any further md files
                $mdStr = substr($mdStr, 0, strpos($mdStr, '__EOP__')); // cut off tag and all that follows
            }

            // extract frontmatter:
            if ((!$res = Frontmatter::extract($mdStr)) || !trim($res[0], " \n\t")) {
                // frontmatter indicated that this file shall be suppressed
                unset($files[$i]);
                continue;
            }

            $mdContents[] = $res;
            if (preg_match("/\n#\s+(.*?)\n/ms", "\n".$res[0], $m)) {
                $sectionTitle = $m[1];
                $sectionTitle = preg_replace('/\s*\{:.*/', '', $sectionTitle);
                $sectionTitles[] = $sectionTitle;
            } else {
                $sectionTitle = base_name($file, false);
                $sectionTitle = ucfirst(preg_replace('/^\d+_/', '', $sectionTitle));
                $sectionTitles[] = $sectionTitle;
            }

            if ($abort) {
                $files = array_slice($files, 0, $i+1);
                break;
            }
        }

        $slidingPanelsMode = $slidingPanelsMode || self::$slidingPanels;
        if ($slidingPanelsMode) {
            $outerWrapper1 = "<div>\n";
            $outerWrapper2 = "\n</div><!-- /.pfy-section-outer -->";
        }

        // process remaining .md files:
        $inx = 0;
        $finalHtml = '';
        foreach ($files as $file) {
            // inner wrappers for sections -> used by PresentationSupport:
            $innerWrapper1 = $innerWrapper2 = '';
            if (self::$addSectionInnerWrapper) {
                $innerWrapper1 = "<div class='pfy-section-inner'>\n";
                $innerWrapper2 = "\n</div><!-- /.pfy-section-inner -->";
            }

            list($mdStr, $wrapperTag, $wrapperClass) = $mdContents[$inx];
            $inx++;

            $wrapperClass .= self::$sectionWrapperClass; // -> used by Presentation

            if ($slidingPanelsMode) {
                list($wrapperCls, $innerWrapper1, $innerWrapper2, $slidingPanelsHeader) = $this->handleSlidingPanels($inx, $sectionTitles);
                $wrapperClass .= $wrapperCls;
            }

            $wrapperId = "pfy-part-$inx";
            $fileId = translateToClassName(base_name($file, false), false);
            $fileId = 'pfy-src-'.preg_replace('/^\d+[_\s\-]?/', '', $fileId);
            $wrapperClass = "pfy-$wrapperTag-wrapper$wrapperClass $wrapperId $fileId";
            $html = TransVars::compile($mdStr, $inx, removeComments: false);
            $html = <<<EOT

<$wrapperTag id='$wrapperId' class='$wrapperClass'>
$slidingPanelsHeader$innerWrapper1
$html

$innerWrapper2
</$wrapperTag>


EOT;

            // if some CSS/SCSS found in frontmatter, request rendering it now:
            Frontmatter::propagateStyles($wrapperId);

            $finalHtml .= $html;
        } // loop over files

        if ($slidingPanelsMode) {
            $finalHtml = <<<EOT
<div class="pfy-panels-wrapper">
$outerWrapper1$finalHtml$outerWrapper2
</div><!-- /panels-wrapper -->

EOT;

        }
        return $finalHtml;
    } // loadMdFiles


    /**
     * @return bool
     * @throws \Exception
     */
    private function checkAccessRestriction(): bool
    {
        $pg = pfyPage();
        $accessRestriction = $pg->accessrestriction()->value() ?:
            $pg->visible()->value() ?:
                $pg->visibility()->value();
        if (!$accessRestriction) {
            return true;
        }
        $accessGranted = Permission::evaluate($accessRestriction);
        if ($accessGranted) {
            return true;
        }
        // access not granted -> respond with login form:
        if (Extensions::$loadedExtensions['PageElements']??false) {
            \PgFactory\PageFactoryElements\Login::init();
            $html = \PgFactory\PageFactoryElements\Login::render('{{ pfy-restricted-page }}');
            if ($html) {
                Page::overrideContent($html);
            }
            return false;

        } else {
            $loginLink = PFY_APP_BASE_URL.'panel/login/';
            reloadAgent($loginLink);
        }
    } // checkAccessRestriction


    /**
     * @param string $html
     * @return string
     * @throws \Exception
     */
    public static function cleanUp(string $html): string
    {
        $html = unshieldStr($html);
        $html = Utils::resolveUrls($html);
        return unshieldStr($html, true, true);
    } // cleanUp


    /**
     * @return void
     * @throws \Exception
     */
    private static function checkInstallation(): void
    {
        // DataStore is based on the DataManager plugin, expected in site/plugins/ next to PageFactory:
        if (!class_exists(\PgFactory\DataManager\DataManager::class)) {
            exit('Fatal error: PageFactory requires the DataManager plugin '
                . '(https://github.com/pgfactory/kirby-datamanager) in site/plugins/');
        }

        // check presence of .htaccess file in app root, depending on presence of app-base-offset:
        $htaccessFile = PFY_KIRBY_BASE_PATH . '.htaccess';
        $htaccessDisabledFile = PFY_KIRBY_BASE_PATH . '#.htaccess';
        if (PFY_BASE_OFFSET) {
            if (file_exists($htaccessFile)) {
                mylog("Installation Check: BASE_OFFSET active -> renaming '.htaccess' to '#.htaccess'");
                copy($htaccessFile, $htaccessDisabledFile);
                unlink($htaccessFile);
                reloadAgent(PFY_PAGE_URL);
            }
        } elseif (!file_exists($htaccessFile)) {
            if (file_exists($htaccessDisabledFile)) {
                mylog("Installation Check: BASE_OFFSET inactive -> renaming '#.htaccess' to '.htaccess'");
                copy($htaccessDisabledFile, $htaccessFile);
                unlink($htaccessDisabledFile);
                reloadAgent(PFY_PAGE_URL);
            } else {
                exit('Fatal error: file ".htaccess" is missing');
            }
        }
    } // checkInstallation


    /**
     * @param int $inx
     * @param array $sectionTitles
     * @return string[]
     */
    private function handleSlidingPanels(int $inx, array $sectionTitles): array
    {
        $wrapperClass = " pfy-panel pfy-panel-$inx";
        if ($inx === 1) {
            $wrapperClass .= ' pfy-panel-open';
        }

        $panelButtons = [];
        foreach ($sectionTitles as $i => $label) {
            $pInx = ($i + 1);
            $class = ($inx === $i+1) ? 'pfy-curr-panel' : '';
            $title = ($sectionTitles[$i] ?? false) ? " title='{$sectionTitles[$i]}'" : '';
            $panelButtons[] = "<button data-panel='$pInx' class='$class'$title>$pInx</button>";
        }
        $panelCenter = implode('<span></span>', $panelButtons);

        $innerWrapper1 = "  <div class='pfy-section-inner'>\n";
        $innerWrapper2 = "\n  </div><!-- /.pfy-section-inner -->";
        $labelPrev = ($sectionTitles[$inx-2] ?? false) ? '&larr; ' . ($inx-1) : '';
        $labelNext = ($sectionTitles[$inx] ?? false) ? ($inx+1) ." &rarr;" : '';
        $titlePrev = ($sectionTitles[$inx-2] ?? false) ? " title='{$sectionTitles[$inx-2]}'" : '';
        $titleNext = ($sectionTitles[$inx] ?? false) ? " title='{$sectionTitles[$inx]}'" : '';
        $slidingPanelsHeader = <<<EOT
    <div class='pfy-panel-arrows'>
        <button class='pfy-panel-arrow-prev'$titlePrev><span>$labelPrev</span></button>
        <div class='pfy-panel-header-center'>$panelCenter</div>
        <button class='pfy-panel-arrow-next'$titleNext><span>$labelNext</span></button>
    </div>

EOT;
        return [$wrapperClass, $innerWrapper1, $innerWrapper2, $slidingPanelsHeader];
    } // handleSlidingPanels


    /**
     * @param string $mdStr
     * @return string
     */
    private function handleIncludes(string $mdStr): string
    {
        while (preg_match("/(?<!\\\){{\s*include\((.*?)\)\s*}}/", $mdStr, $m)) {
            $fileToInclude = trim($m[1], ' "\'');
            $fileToInclude = Utils::resolvePath($fileToInclude);
            if ($fileToInclude && file_exists($fileToInclude)) {
                $toInclude = getFile($fileToInclude, 'cstyle');
                $mdStr = str_replace($m[0], $toInclude, $mdStr);
            }
        }
        return $mdStr;
    } // handleIncludes


    /**
     * @return array
     * @throws \Exception
     */
    private function renderAllPages(): array
    {
        $pageContents = [];
        $pages = SiteNav::getVisiblePages();
        foreach ($pages as $id => $pg) {
            $GLOBALS['pfyOverridePage'] = $pg;
            if ($html = $this->renderPageContentInner($pg)) {
                $pageContents[$id] = preg_replace('/\s\s+/', ' ', unshieldStr($html));
            }
        }
        $GLOBALS['pfyOverridePage'] = null;
        return $pageContents;
    } // renderAllPages

} // PageFactory
