<?php

use App\Models\Application;
use App\Models\Server;
use App\Models\StandaloneDocker;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

uses(TestCase::class);

it('preserves mapping and list forms of raw compose labels', function () {
    Process::fake();

    $application = new Application;
    $application->uuid = 'compose-label-test';
    $application->docker_compose_raw = <<<'YAML'
services:
  map:
    image: nginx:alpine
    labels:
      example.description: "one=two"
  list:
    image: nginx:alpine
    labels:
      - example.description=one=two
YAML;

    $server = new Server;
    $server->ip = '127.0.0.1';
    $server->user = 'root';

    $destination = new StandaloneDocker;
    $destination->setRelation('server', $server);
    $application->setRelation('destination', $destination);

    $application->oldRawParser();

    $services = Yaml::parse($application->docker_compose_raw)['services'];

    expect($services['map']['labels'])->toBe([
        'example.description' => 'one=two',
        'coolify.managed' => 'true',
        'coolify.applicationUuid' => 'compose-label-test',
        'coolify.type' => 'application',
    ])->and($services['list']['labels'])->toBe([
        'example.description=one=two',
        'coolify.managed=true',
        'coolify.applicationUuid=compose-label-test',
        'coolify.type=application',
    ]);
});
