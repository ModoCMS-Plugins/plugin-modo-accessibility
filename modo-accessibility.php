<?php
/**
 * Plugin Name: Modo Accessibility
 * Description: Lokalny widget dostępności — większy tekst, kontrast, skala szarości, podkreślone linki, czytelna czcionka i ograniczenie animacji. Bez zewnętrznych usług.
 * Version: 1.0.0
 * Author: multicolor-rgb
 * Author URI: https://ko-fi.com/multicolorplugins
 * Plugin URI: https://github.com/ModoCMS-Plugins/plugin-modo-accessibility
 * Text Domain: modo-accessibility
 * Credits: All in One Accessibility by Skynet (functional inspiration).
 *
 * @package ModoAccessibility
 */

declare(strict_types=1);

if (!defined('MODO_A11Y_VERSION')) {
    define('MODO_A11Y_VERSION', '1.0.0');
    define('MODO_A11Y_ID', 'modo-accessibility');
    define('MODO_A11Y_DIR', __DIR__);
}

if (!class_exists('ModoA11y_I18n')) {
    final class ModoA11y_I18n
    {
        /** @var array<string,array<string,string>> */
        private static array $dictionaries = [];
        /** @var array<string,bool> */
        private static array $loaded = [];

        public static function locale(): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true && class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getAdminLocale();
            }
            if (class_exists('\Core\I18n')) {
                return (string) \Core\I18n::getLocale();
            }
            return 'en';
        }

        /** @return array<string,string> */
        private static function dictionary(string $locale): array
        {
            $locale = strtolower((string) preg_replace('/[^a-z0-9_-]/i', '', $locale));
            if ($locale === '') {
                $locale = 'en';
            }
            if (isset(self::$loaded[$locale])) {
                return self::$dictionaries[$locale] ?? [];
            }
            $data = [];
            $directories = [MODO_A11Y_DIR . '/assets/lang/', MODO_A11Y_DIR . '/lang/'];
            $candidates = [$locale];
            if (strlen($locale) > 2) {
                $candidates[] = substr($locale, 0, 2);
            }
            $candidates[] = 'en';
            foreach ($candidates as $candidate) {
                foreach ($directories as $directory) {
                    $file = $directory . $candidate . '.php';
                    if (!is_file($file)) {
                        continue;
                    }
                    $tmp = include $file;
                    if (is_array($tmp)) {
                        $data += $tmp;
                    }
                    break;
                }
            }
            self::$loaded[$locale] = true;
            self::$dictionaries[$locale] = $data;
            return $data;
        }

        /** @param array<int,string|int|float> $args */
        public static function t(string $key, array $args = []): string
        {
            $dictionary = self::dictionary(self::locale());
            $value = isset($dictionary[$key]) && is_string($dictionary[$key]) && $dictionary[$key] !== ''
                ? $dictionary[$key]
                : $key;
            if ($args !== []) {
                try {
                    $value = vsprintf($value, $args);
                } catch (\Throwable $e) {
                    $value = $key;
                }
            }
            return $value;
        }

        /** @param array<int,string|int|float> $args */
        public static function e(string $key, array $args = []): void
        {
            echo htmlspecialchars(self::t($key, $args), ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoA11y')) {
    final class ModoA11y
    {
        public const ID = MODO_A11Y_ID;
        public const VERSION = MODO_A11Y_VERSION;
        public const PREFIX = 'mac_';
        private static bool $booted = false;

        /** @var array<string,string>|null */
        private static ?array $settingsCache = null;

        /** @var array<string,string> */
        private static array $defaults = [
            'enabled'  => '1',
            'position' => 'right',
            'modules'  => 'font,contrast,grayscale,underline,readable,motion',
            'label'    => 'Accessibility',
        ];

        public static function init(): void
        {
            if (self::$booted) {
                return;
            }
            self::$booted = true;

            if (function_exists('register_plugin')) {
                register_plugin(
                    self::ID,
                    'Modo Accessibility',
                    self::VERSION,
                    'multicolor-rgb',
                    'https://ko-fi.com/multicolorplugins',
                    self::t('Local accessibility toolbar with text size, contrast, grayscale, underline, readable font and reduced motion.'),
                    'settings',
                    'ModoA11y_Admin::render'
                );
            }
            if (defined('IN_ADMIN') && IN_ADMIN === true
                && function_exists('createSideMenu')
                && class_exists('\Core\Auth')
                && \Core\Auth::can('manage_settings')) {
                createSideMenu(
                    self::ID,
                    self::t('Modo Accessibility'),
                    self::ID,
                    '<svg class="nav-icon" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4a2 2 0 100 4 2 2 0 000-4zM5 8h14m-7 0v6m0 0l-3 6m3-6l3 6"/></svg>'
                );
            }

            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                ModoA11y_Admin::init();
            } else {
                if (class_exists('\Core\Hooks')) {
                    \Core\Hooks::addAction('theme-header', [ModoA11y_Frontend::class, 'headAssets']);
                    \Core\Hooks::addAction('theme-footer', [ModoA11y_Frontend::class, 'footerAssets']);
                    \Core\Hooks::addFilter('the_content', [ModoA11y_Frontend::class, 'filterContent'], 20);
                }
            }
        }

        /** @return array<string,string> */
        public static function settings(): array
        {
            if (self::$settingsCache !== null) {
                return self::$settingsCache;
            }
            $settings = self::$defaults;
            try {
                $db = \Core\Database::getConnection();
                foreach ($db->query("SELECT key, value FROM settings WHERE key GLOB 'mac_*'")->fetchAll() ?: [] as $row) {
                    $key = (string) ($row['key'] ?? '');
                    if (str_starts_with($key, self::PREFIX)) {
                        $settings[substr($key, strlen(self::PREFIX))] = (string) ($row['value'] ?? '');
                    }
                }
            } catch (\Throwable $e) {
                // Defaults.
            }
            self::$settingsCache = $settings;
            return $settings;
        }

        public static function opt(string $key, ?string $default = null): string
        {
            $settings = self::settings();
            return (string) ($settings[$key] ?? $default ?? self::$defaults[$key] ?? '');
        }

        public static function setOption(string $key, string $value): void
        {
            try {
                $db = \Core\Database::getConnection();
                $stmt = $db->prepare("INSERT INTO settings (key, value) VALUES (:k, :v) ON CONFLICT(key) DO UPDATE SET value = :v2");
                $stmt->execute([':k' => self::PREFIX . $key, ':v' => $value, ':v2' => $value]);
                if (self::$settingsCache !== null) {
                    self::$settingsCache[$key] = $value;
                }
            } catch (\Throwable $e) {
                // Silent.
            }
        }

        public static function modules(): array
        {
            $all = ['font', 'contrast', 'grayscale', 'underline', 'readable', 'motion'];
            $selected = array_map('trim', explode(',', self::opt('modules', '')));
            $selected = array_values(array_intersect($all, $selected));
            return $selected !== [] ? $selected : $all;
        }

        public static function assetUrl(string $file): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            return $base . '/plugins/' . self::ID . '/assets/' . ltrim($file, '/') . '?v=' . rawurlencode(self::VERSION);
        }

        public static function adminUrl(string $query = ''): string
        {
            $base = class_exists('\Core\Router') ? rtrim(\Core\Router::getBaseSubdirectory(), '/') : '';
            $url = $base . '/admin/plugins.php?id=' . urlencode(self::ID);
            return $query !== '' ? $url . '&' . ltrim($query, '&') : $url;
        }

        public static function t(string $key, array $args = []): string
        {
            return ModoA11y_I18n::t($key, $args);
        }

        public static function e(string $key, array $args = []): void
        {
            ModoA11y_I18n::e($key, $args);
        }
    }
}

if (!class_exists('ModoA11y_Frontend')) {
    final class ModoA11y_Frontend
    {
        private static bool $assetsDone = false;
        private static bool $widgetDone = false;
        private static bool $shortcodeUsed = false;

        public static function headAssets(): void
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                return;
            }
            $content = class_exists('\ThemeState') ? (string) (\ThemeState::$currentPage['content'] ?? '') : '';
            $hasShortcode = stripos($content, '[modo_accessibility') !== false;
            if (ModoA11y::opt('enabled', '1') !== '1' && !$hasShortcode) {
                return;
            }
            echo '<link rel="stylesheet" href="' . self::esc(ModoA11y::assetUrl('accessibility.css')) . '">' . PHP_EOL;
            // Apply saved preferences before paint to avoid a flash of the wrong theme.
            echo '<script>(function(){try{var p=JSON.parse(localStorage.getItem("modoA11y")||"{}"),r=document.documentElement;if(p.font){r.classList.add("mac-font-"+p.font);}["contrast","grayscale","underline","readable","motion"].forEach(function(k){if(p[k]){r.classList.add("mac-"+k);}});}catch(e){}})();</script>' . PHP_EOL;
        }

        public static function footerAssets(): void
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                return;
            }
            if ((!self::isEnabled() && !self::$shortcodeUsed) || self::$assetsDone) {
                return;
            }
            self::$assetsDone = true;
            self::renderWidget();
            echo '<script src="' . self::esc(ModoA11y::assetUrl('accessibility.js')) . '" defer></script>' . PHP_EOL;
        }

        public static function filterContent(string $content): string
        {
            if (defined('IN_ADMIN') && IN_ADMIN === true) {
                return $content;
            }
            if ($content === '' || stripos($content, '[modo_accessibility') === false) {
                return $content;
            }
            return (string) preg_replace_callback('/\[modo_accessibility\b[^\]]*\]/i', static function (): string {
                self::$shortcodeUsed = true;
                self::renderWidget(true);
                return '';
            }, $content);
        }

        private static function isEnabled(): bool
        {
            return ModoA11y::opt('enabled', '1') === '1';
        }

        private static function renderWidget(bool $inline = false): void
        {
            if (self::$widgetDone && !$inline) {
                return;
            }
            self::$widgetDone = true;
            $modules = ModoA11y::modules();
            $position = ModoA11y::opt('position', 'right') === 'left' ? 'left' : 'right';
            $label = ModoA11y::opt('label', 'Accessibility');
            $id = 'mac-widget-' . substr(hash('sha256', (string) mt_rand()), 0, 8);
            echo '<div class="mac-widget mac-widget--' . self::esc($position) . '" data-mac-widget id="' . self::esc($id) . '">';
            echo '<button type="button" class="mac-trigger" data-mac-trigger aria-expanded="false" aria-controls="' . self::esc($id) . '-panel" aria-label="' . self::esc($label) . '"><span aria-hidden="true">♿</span></button>';
            echo '<div class="mac-panel" id="' . self::esc($id) . '-panel" data-mac-panel hidden role="region" aria-label="' . self::esc($label) . '">';
            echo '<div class="mac-panel__head"><strong>' . self::esc($label) . '</strong><button type="button" class="mac-close" data-mac-close aria-label="' . self::esc(ModoA11y::t('Close')) . '">×</button></div>';
            if (in_array('font', $modules, true)) {
                echo '<div class="mac-group"><span class="mac-group__title">' . self::esc(ModoA11y::t('Text size')) . '</span><div class="mac-row">';
                echo '<button type="button" class="mac-btn" data-mac-font="dec" aria-label="' . self::esc(ModoA11y::t('Decrease text size')) . '">A−</button>';
                echo '<button type="button" class="mac-btn" data-mac-font="reset" aria-label="' . self::esc(ModoA11y::t('Reset text size')) . '">A</button>';
                echo '<button type="button" class="mac-btn" data-mac-font="inc" aria-label="' . self::esc(ModoA11y::t('Increase text size')) . '">A+</button>';
                echo '</div></div>';
            }
            $toggles = [
                'contrast'  => 'High contrast',
                'grayscale' => 'Grayscale',
                'underline' => 'Underline links',
                'readable'  => 'Readable font',
                'motion'    => 'Reduce motion',
            ];
            $available = array_intersect_key($toggles, array_flip($modules));
            if ($available !== []) {
                echo '<div class="mac-group"><span class="mac-group__title">' . self::esc(ModoA11y::t('Display')) . '</span>';
                foreach ($available as $key => $labelText) {
                    echo '<button type="button" class="mac-toggle" data-mac-toggle="' . self::esc($key) . '" aria-pressed="false"><span>' . self::esc(ModoA11y::t($labelText)) . '</span><span class="mac-state" aria-hidden="true"></span></button>';
                }
                echo '</div>';
            }
            echo '<button type="button" class="mac-reset" data-mac-reset>' . self::esc(ModoA11y::t('Reset all')) . '</button>';
            echo '</div></div>';
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

if (!class_exists('ModoA11y_Admin')) {
    final class ModoA11y_Admin
    {
        public static function init(): void
        {
            self::handleActions();
            if (class_exists('\Core\Hooks')) {
                \Core\Hooks::addAction('admin_head', [self::class, 'headAssets']);
            }
        }

        private static function handleActions(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                return;
            }
            if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !isset($_POST['mac_save'])) {
                return;
            }
            if (($_GET['id'] ?? '') !== ModoA11y::ID) {
                return;
            }
            if (!\Core\Security::verifyCsrfToken((string) ($_POST['csrf_token'] ?? ''))) {
                self::redirect('mac_notice=csrf');
            }
            $all = ['font', 'contrast', 'grayscale', 'underline', 'readable', 'motion'];
            $modules = $_POST['modules'] ?? [];
            $modules = is_array($modules) ? array_values(array_intersect($all, array_map('strval', $modules))) : [];
            ModoA11y::setOption('enabled', isset($_POST['enabled']) ? '1' : '0');
            ModoA11y::setOption('position', ($_POST['position'] ?? 'right') === 'left' ? 'left' : 'right');
            ModoA11y::setOption('modules', implode(',', $modules));
            ModoA11y::setOption('label', trim(strip_tags((string) ($_POST['label'] ?? 'Accessibility'))));
            if (class_exists('\Core\Audit')) {
                \Core\Audit::log('modo_a11y.settings', ModoA11y::ID);
            }
            self::redirect('mac_notice=saved');
        }

        public static function headAssets(): void
        {
            if (($_GET['id'] ?? '') !== ModoA11y::ID) {
                return;
            }
            echo '<link rel="stylesheet" href="' . self::esc(ModoA11y::assetUrl('admin.css')) . '">' . PHP_EOL;
        }

        public static function render(): void
        {
            if (!class_exists('\Core\Auth') || !\Core\Auth::can('manage_settings')) {
                echo '<div class="card"><p>' . self::esc(ModoA11y::t('You do not have permission to manage accessibility settings.')) . '</p></div>';
                return;
            }
            $notice = (string) ($_GET['mac_notice'] ?? '');
            $modules = ModoA11y::modules();
            $all = ['font' => 'Text size', 'contrast' => 'High contrast', 'grayscale' => 'Grayscale', 'underline' => 'Underline links', 'readable' => 'Readable font', 'motion' => 'Reduce motion'];
            ?>
            <div class="mac-admin">
                <div class="page-header"><div><h1 class="page-title"><?= self::esc(ModoA11y::t('Modo Accessibility')) ?></h1>
                    <p style="color:var(--text-muted);font-size:13px;margin:4px 0 0;"><?= self::esc(ModoA11y::t('Local accessibility toolbar without external services.')) ?></p></div></div>
                <?php if ($notice === 'saved'): ?><div class="card" style="border-left:4px solid var(--success);padding:12px;margin-bottom:16px;"><?= self::esc(ModoA11y::t('Settings saved.')) ?></div><?php elseif ($notice === 'csrf'): ?><div class="card" style="border-left:4px solid var(--danger);padding:12px;margin-bottom:16px;"><?= self::esc(ModoA11y::t('Invalid security token.')) ?></div><?php endif; ?>
                <form method="post" action="<?= self::esc(ModoA11y::adminUrl()) ?>" class="card mac-settings">
                    <input type="hidden" name="csrf_token" value="<?= self::esc(\Core\Security::generateCsrfToken()) ?>">
                    <input type="hidden" name="mac_save" value="1">
                    <h2><?= self::esc(ModoA11y::t('Settings')) ?></h2>
                    <label class="mac-check"><input type="checkbox" name="enabled" value="1"<?= ModoA11y::opt('enabled') === '1' ? ' checked' : '' ?>> <span><?php ModoA11y::e('Show the floating accessibility button'); ?></span></label>
                    <div class="mac-grid">
                        <div class="form-group"><label class="form-label" for="mac-position"><?php ModoA11y::e('Position'); ?></label>
                            <select class="form-control" id="mac-position" name="position"><option value="right"<?= ModoA11y::opt('position') === 'right' ? ' selected' : '' ?>><?php ModoA11y::e('Right'); ?></option><option value="left"<?= ModoA11y::opt('position') === 'left' ? ' selected' : '' ?>><?php ModoA11y::e('Left'); ?></option></select></div>
                        <div class="form-group"><label class="form-label" for="mac-label"><?php ModoA11y::e('Button label'); ?></label><input class="form-control" id="mac-label" name="label" value="<?= self::esc(ModoA11y::opt('label')) ?>"></div>
                    </div>
                    <div class="form-group"><span class="form-label"><?php ModoA11y::e('Modules'); ?></span>
                        <div class="mac-checks"><?php foreach ($all as $key => $label): ?><label class="mac-check"><input type="checkbox" name="modules[]" value="<?= self::esc($key) ?>"<?= in_array($key, $modules, true) ? ' checked' : '' ?>> <span><?= self::esc(ModoA11y::t($label)) ?></span></label><?php endforeach; ?></div>
                    </div>
                    <button type="submit" class="btn btn-primary"><?php ModoA11y::e('Save settings'); ?></button>
                </form>
                <div class="card mac-help">
                    <h2><?php ModoA11y::e('Shortcode'); ?></h2>
                    <pre><code>[modo_accessibility]</code></pre>
                    <h2><?php ModoA11y::e('How it works'); ?></h2>
                    <p><?php ModoA11y::e('The toolbar is injected in the footer. Preferences are saved in localStorage and applied before paint on the next page load. No external service receives visitor data.'); ?></p>
                </div>
            </div>
            <?php
        }

        private static function redirect(string $query): void
        {
            if (!headers_sent()) {
                header('Location: ' . ModoA11y::adminUrl($query), true, 303);
            }
            exit;
        }

        private static function esc(string $value): string
        {
            return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }
    }
}

ModoA11y::init();
