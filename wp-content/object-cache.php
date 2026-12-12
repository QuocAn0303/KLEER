<?php

/**
 * Object Cache drop-in cho KLEER (dung ext-redis).
 *
 * Day la "drop-in" cua WordPress: file nay nam o wp-content/object-cache.php se duoc
 * WordPress nap AUTOMATIC, khong can kich hoat trong admin. Neu khong ton tai,
 * WordPress fallback sang cache trong bo nho.
 *
 * Cac ham day phai ton tai theo dung chu ky cua WordPress Object Cache API.
 *
 * @package KLEER
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

// Drop-in nam o namespace global trong khi KleerCache dang nam trong namespace
// cua plugin. `use` nay giup tat ca cac tham chieu KleerCache ben duoi tro dung
// classname du (Kleer\Support\Cache\KleerCache) thay vi \KleerCache khong ton tai.
use Kleer\Support\Cache\KleerCache;

if (!defined('KLEER_REDIS_AVAILABLE')) {
    // Redis bat buoc phai co san truoc khi nap drop-in, neu khong thi bo qua de
    // WordPress dung cache mac dinh thay vi sinh loi fatal.
    if (!extension_loaded('redis')) {
        return;
    }

    define('KLEER_REDIS_AVAILABLE', true);
    define('KLEER_REDIS_DROPIN_FILE', __FILE__);
}

// Drop-in duoc WordPress nap TRUOC khi cac plugin/mu-plugin khoi dong, nen class
// KleerCache cua plugin phai duoc require tai day, khong duoc cho plugin tu load.
// Neu file cua plugin khong ton tai thi return som de WordPress dung cache trong
// bo nho mac dinh thay vi chet voi fatal "Class KleerCache not found".
if (!class_exists('Kleer\\Support\\Cache\\KleerCache')) {
    $kleerCacheSource = __DIR__ . '/plugins/kleer-plugin/src/Support/Cache/KleerCache.php';

    if (!file_exists($kleerCacheSource)) {
        return;
    }

    require_once $kleerCacheSource;
}

/**
 * Adapter dua KleerCache len WordPress Object Cache API.
 *
 * @see KleerCache Trai nhiem chuan hoa duoc trong src/Support/Cache/KleerCache.php
 */
final class KleerObjectCache
{
    private KleerCache $cache;

    public function __construct(?KleerCache $cache = null)
    {
        $this->cache = $cache ?? KleerCache::fromEnvironment();

        // Cac nhom WordPress mac dinh khong nen luu lau: chi doc va phai luon moi.
        $this->cache->addIgnoredGroups(['counts', 'plugins', 'theme_json']);
    }

    public function cache(): KleerCache
    {
        return $this->cache;
    }

    /**
     * @return array{hits: int, misses: int, hit_rate: float, prefix: string}
     */
    public function stats(): array
    {
        return $this->cache->stats();
    }

    /**
     * @param string $key
     * @param string $group
     * @param bool $force
     * @param bool &$found
     *
     * @return mixed
     */
    public function get($key, $group = 'default', $force = false, &$found = null)
    {
        $group = $this->normalizeGroup($group);
        $value = $this->cache->get((string) $key, $group);

        if ($value === false) {
            $found = false;

            return false;
        }

        $found = true;

        return $this->unserialize((string) $value);
    }

    /**
     * @param string $key
     * @param mixed $data
     * @param string $group
     * @param int|false $expire
     *
     * @return bool
     */
    public function set($key, $data, $group = 'default', $expire = false)
    {
        return $this->cache->set((string) $key, $this->serialize($data), $this->normalizeGroup($group), is_int($expire) ? $expire : false);
    }

    /**
     * @param string $key
     * @param mixed $data
     * @param string $group
     * @param int|false $expire
     *
     * @return bool
     */
    public function add($key, $data, $group = 'default', $expire = false)
    {
        return $this->cache->add((string) $key, $this->serialize($data), $this->normalizeGroup($group), is_int($expire) ? $expire : false);
    }

    /**
     * @param string $key
     * @param mixed $data
     * @param string $group
     * @param int|false $expire
     *
     * @return bool
     */
    public function replace($key, $data, $group = 'default', $expire = false)
    {
        $group = $this->normalizeGroup($group);
        if (!$this->cache->exists((string) $key, $group)) {
            return false;
        }

        return $this->cache->set((string) $key, $this->serialize($data), $group, is_int($expire) ? $expire : false);
    }

    /**
     * @param string $key
     * @param string $group
     *
     * @return bool
     */
    public function delete($key, $group = 'default')
    {
        return $this->cache->delete((string) $key, $this->normalizeGroup($group));
    }

    /**
     * @param string $key
     * @param string $group
     *
     * @return bool
     */
    public function exists($key, $group = 'default')
    {
        return $this->cache->exists((string) $key, $this->normalizeGroup($group));
    }

    /**
     * @param string $key
     * @param int $offset
     * @param string $group
     *
     * @return int|false
     */
    public function incr($key, $offset = 1, $group = 'default')
    {
        return $this->cache->incr((string) $key, (int) $offset, $this->normalizeGroup($group));
    }

    /**
     * @param string $key
     * @param int $offset
     * @param string $group
     *
     * @return int|false
     */
    public function decr($key, $offset = 1, $group = 'default')
    {
        return $this->cache->decr((string) $key, (int) $offset, $this->normalizeGroup($group));
    }

    /**
     * @param string|null $group
     *
     * @return bool
     */
    public function flush($group = null)
    {
        $this->cache->flushRuntime();

        return $this->cache->flush($group !== null && $group !== '' ? (string) $group : null);
    }

    public function flush_runtime(): bool
    {
        $this->cache->flushRuntime();

        return true;
    }

    /**
     * @param string $group
     *
     * @return array<int, string>
     */
    public function addGlobalGroups($group)
    {
        $groups = is_array($group) ? $group : [$group];

        foreach ($groups as $single) {
            $this->cache->addGlobalGroup((string) $single);
        }

        return $this->cache->globalGroups();
    }

    /**
     * @param string|string[] $group
     *
     * @return array<int, string>
     */
    public function addNonPersistentGroups($group)
    {
        $groups = is_array($group) ? $group : [$group];
        $this->cache->addIgnoredGroups(array_map('strval', $groups));

        return $this->cache->ignoredGroups();
    }

    /**
     * @param string|string[] $groups
     *
     * @return array<int, string>
     */
    public function addIgnoredGroups($groups)
    {
        return $this->addNonPersistentGroups($groups);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function get_multiple($keys, $group = 'default', $force = false)
    {
        $group = $this->normalizeGroup($group);
        $values = [];

        foreach ((array) $keys as $single) {
            $found = false;
            $value = $this->get((string) $single, $group, (bool) $force, $found);
            $values[(string) $single] = $found ? $value : false;
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $data
     * @param string $group
     * @param int|false $expire
     *
     * @return array<string, bool>
     */
    public function set_multiple($data, $group = 'default', $expire = false)
    {
        $group = $this->normalizeGroup($group);
        $results = [];

        foreach ((array) $data as $key => $value) {
            $results[(string) $key] = $this->set((string) $key, $value, $group, $expire);
        }

        return $results;
    }

    /**
     * @param array<string, mixed> $data
     * @param string $group
     * @param int|false $expire
     *
     * @return array<string, bool>
     */
    public function add_multiple($data, $group = 'default', $expire = false)
    {
        $group = $this->normalizeGroup($group);
        $results = [];

        foreach ((array) $data as $key => $value) {
            $results[(string) $key] = $this->add((string) $key, $value, $group, $expire);
        }

        return $results;
    }

    /**
     * @param array<int|string, string> $keys
     * @param string $group
     *
     * @return array<string, bool>
     */
    public function delete_multiple($keys, $group = 'default')
    {
        $group = $this->normalizeGroup($group);
        $results = [];

        foreach ((array) $keys as $key) {
            $results[(string) $key] = $this->delete((string) $key, $group);
        }

        return $results;
    }

    /**
     * WordPress goi ham nay de biet cache co ho tro flush nhom hay khong.
     *
     * @param string $group
     *
     * @return bool
     */
    public function flush_group($group)
    {
        return $this->flush($this->normalizeGroup($group));
    }

    public function switch_to_blog($blog_id): void
    {
        // Single-site KLEER setup; kept for WordPress Object Cache API compliance.
    }

    private function normalizeGroup($group): string
    {
        $g = (string) $group;

        return $g === '' ? 'default' : $g;
    }

    /**
     * Serialize du dung PHP serialize de giu nguyen kieu du lieu cua WordPress.
     *
     * @param mixed $data
     */
    private function serialize($data): string
    {
        return serialize($data);
    }

    /**
     * @return mixed
     */
    private function unserialize(string $value)
    {
        $result = @unserialize($value);

        // unserialize tra false khi gia tri cu la false, nen can phan biet.
        if ($result === false && $value !== serialize(false)) {
            return $value;
        }

        return $result;
    }
}

// =========================================================================
// WordPress Procedural Object Cache API (required so wp_using_ext_object_cache() === true)
// =========================================================================

function wp_cache_init(): void
{
    global $wp_object_cache;
    $wp_object_cache = new KleerObjectCache();
}

function wp_cache_add($key, $data, $group = '', $expire = 0): bool
{
    global $wp_object_cache;

    return $wp_object_cache->add($key, $data, $group, (int) $expire);
}

function wp_cache_add_multiple(array $data, $group = '', $expire = 0): array
{
    global $wp_object_cache;

    return $wp_object_cache->add_multiple($data, $group, (int) $expire);
}

function wp_cache_replace($key, $data, $group = '', $expire = 0): bool
{
    global $wp_object_cache;

    return $wp_object_cache->replace($key, $data, $group, (int) $expire);
}

function wp_cache_set($key, $data, $group = '', $expire = 0): bool
{
    global $wp_object_cache;

    return $wp_object_cache->set($key, $data, $group, (int) $expire);
}

function wp_cache_set_multiple(array $data, $group = '', $expire = 0): array
{
    global $wp_object_cache;

    return $wp_object_cache->set_multiple($data, $group, (int) $expire);
}

function wp_cache_get($key, $group = '', $force = false, &$found = null)
{
    global $wp_object_cache;

    return $wp_object_cache->get($key, $group, (bool) $force, $found);
}

function wp_cache_get_multiple($keys, $group = '', $force = false): array
{
    global $wp_object_cache;

    return $wp_object_cache->get_multiple($keys, $group, (bool) $force);
}

function wp_cache_delete($key, $group = ''): bool
{
    global $wp_object_cache;

    return $wp_object_cache->delete($key, $group);
}

function wp_cache_delete_multiple(array $keys, $group = ''): array
{
    global $wp_object_cache;

    return $wp_object_cache->delete_multiple($keys, $group);
}

function wp_cache_incr($key, $offset = 1, $group = '')
{
    global $wp_object_cache;

    return $wp_object_cache->incr($key, (int) $offset, $group);
}

function wp_cache_decr($key, $offset = 1, $group = '')
{
    global $wp_object_cache;

    return $wp_object_cache->decr($key, (int) $offset, $group);
}

function wp_cache_flush(): bool
{
    global $wp_object_cache;

    return $wp_object_cache->flush();
}

function wp_cache_flush_runtime(): bool
{
    global $wp_object_cache;

    return $wp_object_cache->flush_runtime();
}

function wp_cache_flush_group($group): bool
{
    global $wp_object_cache;

    return $wp_object_cache->flush_group($group);
}

function wp_cache_supports($feature): bool
{
    return in_array(
        (string) $feature,
        ['add_multiple', 'set_multiple', 'get_multiple', 'delete_multiple', 'flush_runtime', 'flush_group'],
        true
    );
}

function wp_cache_close(): bool
{
    return true;
}

function wp_cache_add_global_groups($groups): void
{
    global $wp_object_cache;
    $wp_object_cache->addGlobalGroups($groups);
}

function wp_cache_add_non_persistent_groups($groups): void
{
    global $wp_object_cache;
    $wp_object_cache->addNonPersistentGroups($groups);
}

function wp_cache_switch_to_blog($blog_id): void
{
    global $wp_object_cache;
    $wp_object_cache->switch_to_blog($blog_id);
}

// Khoi tao global $wp_object_cache theo quy uoc cua WordPress.
wp_cache_init();
