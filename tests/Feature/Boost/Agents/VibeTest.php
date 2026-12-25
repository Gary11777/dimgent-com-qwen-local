<?php

use App\Boost\Agents\Vibe;
use Illuminate\Support\Facades\File;
use Laravel\Boost\Install\Detection\DetectionStrategyFactory;

use function Orchestra\Sidekick\working_path;

function makeVibeAgent(): Vibe
{
    return new Vibe(app(DetectionStrategyFactory::class));
}

function useTempVibeConfig(): string
{
    $path = 'tests/.tmp/vibe-config.toml';

    config(['boost.agents.vibe.mcp_config_path' => $path]);

    $absolutePath = working_path($path);

    File::ensureDirectoryExists(dirname($absolutePath));

    return $absolutePath;
}

afterEach(function () {
    foreach (glob(working_path('tests/.tmp/*.toml')) ?: [] as $file) {
        unlink($file);
    }

    @rmdir(working_path('tests/.tmp'));
});

test('exposes the vibe identity and default boost paths', function () {
    $agent = makeVibeAgent();

    expect($agent->name())->toBe('vibe')
        ->and($agent->displayName())->toBe('Mistral Vibe')
        ->and($agent->mcpConfigPath())->toBe('.vibe/config.toml')
        ->and($agent->guidelinesPath())->toBe('AGENTS.md')
        ->and($agent->skillsPath())->toBe('.vibe/skills')
        ->and($agent->useAbsolutePathForMcp())->toBeTrue();
});

test('writes the boost server as a vibe mcp servers array entry', function () {
    $path = useTempVibeConfig();

    $written = makeVibeAgent()->installMcp(
        'laravel-boost',
        'C:\Users\lenovo\.config\herd\bin\php85\php.exe',
        ['D:\Projects\app\artisan', 'boost:mcp'],
    );

    $expected = implode("\n", [
        '[[mcp_servers]]',
        "name = 'laravel-boost'",
        "transport = 'stdio'",
        'command = \'C:\Users\lenovo\.config\herd\bin\php85\php.exe\'',
        'args = [\'D:\Projects\app\artisan\', \'boost:mcp\']',
    ])."\n";

    expect($written)->toBeTrue()
        ->and(file_get_contents($path))->toBe($expected);
});

test('replaces an existing server block instead of duplicating it', function () {
    $path = useTempVibeConfig();

    file_put_contents($path, implode("\n", [
        '[[mcp_servers]]',
        'name = "laravel-boost"',
        'transport = "stdio"',
        'command = "php"',
        'args = ["artisan", "boost:mcp"]',
        '',
        '[mcp_servers.env]',
        'BOOST_ENABLED = "true"',
        '',
    ]));

    $agent = makeVibeAgent();

    $agent->installMcp('laravel-boost', 'php', ['artisan', 'boost:mcp']);
    $agent->installMcp('laravel-boost', 'php', ['artisan', 'boost:mcp']);

    $content = file_get_contents($path);

    expect(substr_count($content, '[[mcp_servers]]'))->toBe(1)
        ->and($content)->toContain("command = 'php'")
        ->and($content)->not->toContain('[mcp_servers.env]')
        ->and($content)->not->toContain('BOOST_ENABLED');
});

test('preserves unrelated settings and other servers in the config file', function () {
    $path = useTempVibeConfig();

    file_put_contents($path, implode("\n", [
        "active_model = 'mistral-5-0-flash'",
        '',
        '[[mcp_servers]]',
        "name = 'other-server'",
        "transport = 'stdio'",
        "command = 'npx'",
        "args = ['-y', '@my/mcp-server']",
        '',
    ]));

    makeVibeAgent()->installMcp('laravel-boost', 'php', ['artisan', 'boost:mcp']);

    $expected = implode("\n", [
        "active_model = 'mistral-5-0-flash'",
        '',
        '[[mcp_servers]]',
        "name = 'other-server'",
        "transport = 'stdio'",
        "command = 'npx'",
        "args = ['-y', '@my/mcp-server']",
        '',
        '[[mcp_servers]]',
        "name = 'laravel-boost'",
        "transport = 'stdio'",
        "command = 'php'",
        "args = ['artisan', 'boost:mcp']",
    ])."\n";

    expect(file_get_contents($path))->toBe($expected);
});

test('writes http servers with the streamable http transport', function () {
    $path = useTempVibeConfig();

    $written = makeVibeAgent()->installHttpMcp('nightwatch', 'https://nightwatch.laravel.com/mcp');

    $expected = implode("\n", [
        '[[mcp_servers]]',
        "name = 'nightwatch'",
        "transport = 'streamable-http'",
        "url = 'https://nightwatch.laravel.com/mcp'",
    ])."\n";

    expect($written)->toBeTrue()
        ->and(file_get_contents($path))->toBe($expected);
});

test('writes environment variables as an mcp servers env sub-table', function () {
    $path = useTempVibeConfig();

    makeVibeAgent()->installMcp('laravel-boost', 'php', ['artisan', 'boost:mcp'], ['BOOST_ENABLED' => 'true']);

    $expected = implode("\n", [
        '[[mcp_servers]]',
        "name = 'laravel-boost'",
        "transport = 'stdio'",
        "command = 'php'",
        "args = ['artisan', 'boost:mcp']",
        '',
        '[mcp_servers.env]',
        "BOOST_ENABLED = 'true'",
    ])."\n";

    expect(file_get_contents($path))->toBe($expected);
});
