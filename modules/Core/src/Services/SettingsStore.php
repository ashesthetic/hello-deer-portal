<?php

declare(strict_types=1);

namespace Modules\Core\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Core\Models\Setting;

/**
 * App-level config editable from the UI, e.g. business hours, receipt
 * footer text, feature toggles — anything a manager should be able to
 * change without a deploy. Not the place for per-developer config
 * (that's still .env / config/*.php).
 */
final class SettingsStore
{
    public function get(string $key, mixed $default = null): mixed
    {
        $cacheKey = $this->cacheKey($key);

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $value = Setting::query()->where('key', $key)->value('value');

        if ($value === null) {
            return $default;
        }

        Cache::forever($cacheKey, $value);

        return $value;
    }

    public function set(string $key, mixed $value, ?string $group = null): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'group' => $group]
        );

        Cache::forever($this->cacheKey($key), $value);
    }

    public function forget(string $key): void
    {
        // A model-instance delete, not a bulk query ->delete() — the
        // latter bypasses Eloquent events entirely, which means the
        // global audit listener would never see a setting disappear.
        // See .claude/rules/auditing.md.
        Setting::query()->where('key', $key)->first()?->delete();
        Cache::forget($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        return 'core.settings.'.$key;
    }
}
