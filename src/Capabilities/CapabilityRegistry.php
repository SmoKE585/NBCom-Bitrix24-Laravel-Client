<?php

declare(strict_types=1);

namespace Nbcom\Bitrix24\Capabilities;

use Illuminate\Contracts\Config\Repository;

final class CapabilityRegistry
{
    public function __construct(private readonly Repository $config) {}

    /**
     * @return array<string, list<string>>
     */
    public function featureMethods(): array
    {
        $features = $this->config->get('bitrix24.features', []);
        $features = is_array($features) ? $features : [];
        $methods = [];

        if ((bool) ($features['users'] ?? true)) {
            $methods['users.get'] = ['im.user.get'];
            $methods['users.list'] = ['im.user.list.get'];
            $methods['users.search'] = ['im.search.user.list'];
            $methods['users.current'] = ['im.user.get'];
        }

        if ((bool) ($features['departments'] ?? true)) {
            $methods['departments.get'] = ['im.department.get'];
            $methods['departments.list'] = ['im.search.department.list'];
            $methods['departments.search'] = ['im.search.department.list'];
            $methods['departments.employees'] = ['im.department.employees.get'];
        }

        $notifications = $features['notifications'] ?? [];

        if (is_array($notifications)) {
            if ((bool) ($notifications['system'] ?? true)) {
                $methods['notifications.system'] = ['im.notify.system.add', 'im.notify'];
            }

            if ((bool) ($notifications['personal'] ?? true)) {
                $methods['notifications.personal'] = ['im.notify.personal.add', 'im.notify'];
            }

            if ((bool) ($notifications['chat'] ?? true)) {
                $methods['notifications.chat'] = ['im.message.add'];
            }
        }

        if ((bool) ($features['live_feed'] ?? false)) {
            $methods['live_feed.post'] = ['log.blogpost.add'];
        }

        if ((bool) ($features['disk'] ?? false)) {
            $methods['disk.storages'] = ['disk.storage.getlist'];
            $methods['disk.storage'] = ['disk.storage.get'];
            $methods['disk.children'] = ['disk.folder.getchildren'];
            $methods['disk.file'] = ['disk.file.get'];
        }

        return $methods;
    }

    /**
     * @return list<string>
     */
    public function scopes(): array
    {
        $features = $this->config->get('bitrix24.features', []);
        $features = is_array($features) ? $features : [];
        $scopes = [];

        if ((bool) ($features['users'] ?? true)
            || (bool) ($features['departments'] ?? true)
        ) {
            $scopes[] = 'im';
        }

        $notifications = $features['notifications'] ?? [];

        if (is_array($notifications) && (
            (bool) ($notifications['system'] ?? true)
            || (bool) ($notifications['personal'] ?? true)
            || (bool) ($notifications['chat'] ?? true)
        )) {
            $scopes[] = 'im';
        }

        if ((bool) ($features['live_feed'] ?? false)) {
            $scopes[] = 'log';
        }

        if ((bool) ($features['disk'] ?? false)) {
            $scopes[] = 'disk';
        }

        return array_values(array_unique($scopes));
    }

    /**
     * @return list<string>
     */
    public function allMethods(): array
    {
        $methods = [];

        foreach ($this->featureMethods() as $alternatives) {
            foreach ($alternatives as $method) {
                $methods[] = $method;
            }
        }

        return array_values(array_unique($methods));
    }

    public function primaryMethod(string $feature): string
    {
        $methods = $this->featureMethods()[$feature] ?? null;

        if ($methods === null || $methods === []) {
            throw new \InvalidArgumentException("Unknown Bitrix24 feature [{$feature}].");
        }

        return $methods[0];
    }
}
