<?php

use Aws\Credentials\Credentials;
use Aws\S3\S3Client;
use Aws\Textract\TextractClient;
use JCFrane\PdfTextExtractor\Strategies\TextractStrategy;

function textractClients(TextractStrategy $strategy): array
{
    $reflection = new ReflectionClass($strategy);

    return [
        $reflection->getProperty('client')->getValue($strategy),
        $reflection->getProperty('s3Client')->getValue($strategy),
    ];
}

function withAwsEnvCredentials(string $key, string $secret, Closure $callback): void
{
    $previous = [
        'AWS_ACCESS_KEY_ID' => getenv('AWS_ACCESS_KEY_ID'),
        'AWS_SECRET_ACCESS_KEY' => getenv('AWS_SECRET_ACCESS_KEY'),
        'AWS_SESSION_TOKEN' => getenv('AWS_SESSION_TOKEN'),
    ];

    putenv("AWS_ACCESS_KEY_ID={$key}");
    putenv("AWS_SECRET_ACCESS_KEY={$secret}");
    putenv('AWS_SESSION_TOKEN');

    try {
        $callback();
    } finally {
        foreach ($previous as $name => $value) {
            $value === false ? putenv($name) : putenv("{$name}={$value}");
        }
    }
}

it('passes explicit static credentials to both clients', function () {
    $strategy = new TextractStrategy(region: 'eu-west-2', key: 'AKIAEXPLICIT', secret: 'explicit-secret');

    [$textract, $s3] = textractClients($strategy);

    expect($textract)->toBeInstanceOf(TextractClient::class)
        ->and($s3)->toBeInstanceOf(S3Client::class);

    foreach ([$textract, $s3] as $client) {
        $credentials = $client->getCredentials()->wait();

        expect($credentials)->toBeInstanceOf(Credentials::class)
            ->and($credentials->getAccessKeyId())->toBe('AKIAEXPLICIT')
            ->and($credentials->getSecretKey())->toBe('explicit-secret');
    }
});

it('keeps positional constructor arguments working', function () {
    $strategy = new TextractStrategy('eu-west-2', 'AKIAPOSITIONAL', 'positional-secret', 'latest', 'bucket');

    [$textract] = textractClients($strategy);

    expect($textract->getCredentials()->wait()->getAccessKeyId())->toBe('AKIAPOSITIONAL');
});

it('omits static credentials when key and secret are missing or empty', function (?string $key, ?string $secret) {
    expect(TextractStrategy::buildClientConfig('eu-west-2', 'latest', $key, $secret))
        ->toBe(['region' => 'eu-west-2', 'version' => 'latest']);
})->with([
    'both null' => [null, null],
    'both empty' => ['', ''],
    'whitespace' => ['  ', '  '],
    'key only' => ['AKIAONLY', null],
    'secret only' => [null, 'only-secret'],
]);

it('uses the AWS default credential chain when no key or secret is given', function (?string $key, ?string $secret) {
    withAwsEnvCredentials('AKIAFROMENV', 'env-secret', function () use ($key, $secret) {
        $strategy = new TextractStrategy(region: 'eu-west-2', key: $key, secret: $secret);

        foreach (textractClients($strategy) as $client) {
            $credentials = $client->getCredentials()->wait();

            expect($credentials->getAccessKeyId())->toBe('AKIAFROMENV')
                ->and($credentials->getSecretKey())->toBe('env-secret');
        }
    });
})->with([
    'omitted' => [null, null],
    'empty strings' => ['', ''],
]);

it('can be built with only a region', function () {
    expect(new TextractStrategy(region: 'eu-west-2'))->toBeInstanceOf(TextractStrategy::class);
});
