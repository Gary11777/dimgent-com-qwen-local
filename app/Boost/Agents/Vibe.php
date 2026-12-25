<?php

declare(strict_types=1);

namespace App\Boost\Agents;

use Illuminate\Support\Facades\File;
use Laravel\Boost\Contracts\SupportsGuidelines;
use Laravel\Boost\Contracts\SupportsMcp;
use Laravel\Boost\Contracts\SupportsSkills;
use Laravel\Boost\Install\Agents\Agent;
use Laravel\Boost\Install\Enums\Platform;

use function Orchestra\Sidekick\working_path;

class Vibe extends Agent implements SupportsGuidelines, SupportsMcp, SupportsSkills
{
    public function name(): string
    {
        return 'vibe';
    }

    public function displayName(): string
    {
        return 'Mistral Vibe';
    }

    /**
     * Vibe spawns MCP servers without a shell, so bare command names like "php"
     * do not resolve through PATHEXT on Windows. Absolute paths always work.
     */
    public function useAbsolutePathForMcp(): bool
    {
        return true;
    }

    public function systemDetectionConfig(Platform $platform): array
    {
        return match ($platform) {
            Platform::Darwin, Platform::Linux => [
                'paths' => ['~/.vibe'],
            ],
            Platform::Windows => [
                'paths' => ['%USERPROFILE%\\.vibe', '%LOCALAPPDATA%\\Programs\\le-chat-desktop'],
            ],
        };
    }

    public function projectDetectionConfig(): array
    {
        return [
            'paths' => ['.vibe'],
        ];
    }

    public function mcpConfigPath(): string
    {
        return config('boost.agents.vibe.mcp_config_path', '.vibe/config.toml');
    }

    public function guidelinesPath(): string
    {
        return config('boost.agents.vibe.guidelines_path', 'AGENTS.md');
    }

    public function skillsPath(): string
    {
        return config('boost.agents.vibe.skills_path', '.vibe/skills');
    }

    /**
     * @param  array<int, string>  $args
     * @param  array<string, string>  $env
     */
    public function installMcp(string $key, string $command, array $args = [], array $env = []): bool
    {
        $fields = [
            'name' => $key,
            'transport' => 'stdio',
            'command' => $command,
        ];

        if ($args !== []) {
            $fields['args'] = $args;
        }

        return $this->writeServerBlock($key, $fields, $env);
    }

    public function installHttpMcp(string $key, string $url): bool
    {
        return $this->writeServerBlock($key, [
            'name' => $key,
            'transport' => 'streamable-http',
            'url' => $url,
        ]);
    }

    /**
     * Write an MCP server as a [[mcp_servers]] array-of-tables entry, the format
     * Vibe reads from .vibe/config.toml. Boost's own TomlFileWriter emits
     * [mcp_servers.<key>] tables, which Vibe does not understand.
     *
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $env
     */
    protected function writeServerBlock(string $key, array $fields, array $env = []): bool
    {
        $path = $this->absoluteMcpConfigPath();

        File::ensureDirectoryExists(dirname($path));

        $content = File::exists($path) ? File::get($path) : '';

        $content = $this->removeExistingServer($content, $key);

        $trimmed = rtrim($content);
        $separator = $trimmed === '' ? '' : "\n\n";

        return File::put($path, $trimmed.$separator.$this->buildServerBlock($fields, $env)."\n") !== false;
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  array<string, string>  $env
     */
    protected function buildServerBlock(array $fields, array $env = []): string
    {
        $lines = ['[[mcp_servers]]'];

        foreach ($fields as $field => $value) {
            $lines[] = $field.' = '.$this->formatValue($value);
        }

        if ($env !== []) {
            $lines[] = '';
            $lines[] = '[mcp_servers.env]';

            foreach ($env as $envKey => $envValue) {
                $lines[] = $envKey.' = '.$this->formatValue($envValue);
            }
        }

        return implode("\n", $lines);
    }

    /**
     * Drop the [[mcp_servers]] block naming the given server, along with any
     * sub-tables that belong to it, so repeated installs stay idempotent.
     */
    protected function removeExistingServer(string $content, string $key): string
    {
        $blocks = preg_split('/(?=^[ \t]*\[)/m', $content) ?: [];

        $kept = [];
        $dropSubTables = false;

        foreach ($blocks as $block) {
            $header = ltrim($block);

            if (str_starts_with($header, '[[mcp_servers]]')) {
                $dropSubTables = (bool) preg_match(
                    '/^name\s*=\s*["\']'.preg_quote($key, '/').'["\']/m',
                    $block,
                );

                if ($dropSubTables) {
                    continue;
                }
            } elseif ($dropSubTables && str_starts_with($header, '[mcp_servers.')) {
                continue;
            } else {
                $dropSubTables = false;
            }

            $kept[] = $block;
        }

        return implode('', $kept);
    }

    protected function absoluteMcpConfigPath(): string
    {
        $path = $this->mcpConfigPath();

        if (str_starts_with($path, '/') || str_starts_with($path, '\\\\') || (strlen($path) > 1 && $path[1] === ':')) {
            return $path;
        }

        return working_path($path);
    }

    /**
     * Format a value as TOML. Literal strings (single quotes) keep Windows
     * backslashes readable; values containing a single quote fall back to an
     * escaped basic string.
     */
    protected function formatValue(mixed $value): string
    {
        if (is_array($value)) {
            return '['.implode(', ', array_map($this->formatValue(...), $value)).']';
        }

        $value = (string) $value;

        if (! str_contains($value, "'")) {
            return "'".$value."'";
        }

        return '"'.strtr($value, ['\\' => '\\\\', '"' => '\\"']).'"';
    }
}
