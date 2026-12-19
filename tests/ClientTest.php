<?php

use QuickBooksOnline\API\DataService\DataService;
use QuickBooksOnline\API\Exception\ServiceException;
use Wearepixel\QuickBooks\Client;
use Wearepixel\QuickBooks\Token;

beforeEach(function () {
    $this->configs = [
        'data_service' => [
            'auth_mode' => 'oauth2',
            'base_url' => 'Development',
            'client_id' => 'QUICKBOOKS_CLIENT_ID',
            'client_secret' => 'QUICKBOOKS_CLIENT_SECRET',
            'scope' => 'com.intuit.quickbooks.accounting',
        ],
    ];

    $this->token_mock = Mockery::mock(Token::class);
    $this->client = new Client($this->configs, $this->token_mock);
});

it('can be constructed', function () {
    expect($this->client)->toBeInstanceOf(Client::class);
});

it('returns a data service configured to request oauth token when token is empty', function () {
    $this->token_mock
        ->shouldReceive('getAttribute')
        ->twice()
        ->with('hasValidAccessToken')
        ->andReturnFalse();

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('hasValidRefreshToken')
        ->andReturnFalse();

    expect(
        $this->client
            ->getDataService()
            ->getServiceContext()
            ->IppConfiguration->Security->isAccessTokenSet(),
    )->toBeFalse();
});

it('caches the data service once it is made', function () {
    $this->token_mock
        ->shouldReceive('getAttribute')
        ->twice()
        ->with('hasValidAccessToken')
        ->andReturnFalse();

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('hasValidRefreshToken')
        ->andReturnFalse();

    expect($this->client->getDataService())->toBeInstanceOf(DataService::class);
});

it('returns a data service with oauth token when valid access token exists', function () {
    $this->token_mock
        ->shouldReceive('getAttribute')
        ->twice()
        ->with('hasValidAccessToken')
        ->andReturnTrue();

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('access_token')
        ->andReturn('access_token');

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('realm_id')
        ->andReturn('realm_id');

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('refresh_token')
        ->andReturn('refresh_token');

    expect(
        $this->client
            ->getDataService()
            ->getServiceContext()
            ->IppConfiguration->Security->isAccessTokenSet(),
    )->toBeTrue();
});

it('returns a data service with refreshed token when access token expired but refresh token valid', function () {
    $this->token_mock
        ->shouldReceive('getAttribute')
        ->twice()
        ->with('hasValidAccessToken')
        ->andReturnFalse();

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('hasValidRefreshToken')
        ->andReturnTrue();

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->never()
        ->with('access_token');

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('realm_id')
        ->andReturn('realm_id');

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('refresh_token')
        ->andReturn('refresh_token');

    $this->client->getDataService();
})->throws(ServiceException::class);

it('puts the given state in the authorization uri', function () {
    parse_str((string) parse_url($this->client->authorizationUri('expected-state'), PHP_URL_QUERY), $query);

    expect($query['state'])->toBe('expected-state');
});

it('returns a report service using the data service')
    ->skip('Once we figure out how to test around the static DataService::Configure');

it('has logging off by default')
    ->skip('Have to figure out how to test this with the new code in 5.x');

it('allows logging turned on and pointed to expected file')
    ->skip('Have to figure out how to test this with the new code in 5.x');

it('returns self after deleting token', function () {
    $this->token_mock
        ->shouldReceive('remove')
        ->once()
        ->withNoArgs()
        ->andReturnSelf();

    expect($this->client->deleteToken())->toBeInstanceOf(Client::class);
});

it('clears cached data service when token is changed', function () {
    $this->token_mock
        ->shouldReceive('getAttribute')
        ->with('hasValidAccessToken')
        ->andReturnFalse();

    $this->token_mock
        ->shouldReceive('getAttribute')
        ->with('hasValidRefreshToken')
        ->andReturnFalse();

    $first = $this->client->getDataService();

    $new_token = Mockery::mock(Token::class);
    $new_token
        ->shouldReceive('getAttribute')
        ->with('hasValidAccessToken')
        ->andReturnFalse();

    $new_token
        ->shouldReceive('getAttribute')
        ->with('hasValidRefreshToken')
        ->andReturnFalse();

    $this->client->setToken($new_token);

    $second = $this->client->getDataService();

    expect($second)->not->toBe($first);
});

it('rebuilds the report service when the token is changed', function () {
    $token_for_realm = function (string $realm_id) {
        $token = Mockery::mock(Token::class);
        $token->shouldReceive('getAttribute')->with('hasValidAccessToken')->andReturnTrue();
        $token->shouldReceive('getAttribute')->with('access_token')->andReturn('access_token');
        $token->shouldReceive('getAttribute')->with('refresh_token')->andReturn('refresh_token');
        $token->shouldReceive('getAttribute')->with('realm_id')->andReturn($realm_id);

        return $token;
    };

    $client = new Client($this->configs, $token_for_realm('111'));
    $client->getReportService();

    $client->setToken($token_for_realm('222'));

    expect($client->getReportService()->getServiceContext()->realmId)->toBe('222');
});

it('rebuilds the report service after the data service is rebuilt', function () {
    $token = Mockery::mock(Token::class);
    $token->shouldReceive('getAttribute')->with('access_token')->andReturn('access_token');
    $token->shouldReceive('getAttribute')->with('refresh_token')->andReturn('refresh_token');
    $token->shouldReceive('getAttribute')->with('realm_id')->andReturn('111');
    $token->shouldReceive('getAttribute')->with('hasValidRefreshToken')->andReturnFalse();

    $access_token_is_valid = true;
    $token
        ->shouldReceive('getAttribute')
        ->with('hasValidAccessToken')
        ->andReturnUsing(function () use (&$access_token_is_valid) {
            return $access_token_is_valid;
        });

    $client = new Client($this->configs, $token);
    $first = $client->getReportService();

    $access_token_is_valid = false;
    $rebuilt = $client->getDataService();
    $access_token_is_valid = true;

    expect($client->getReportService())
        ->not->toBe($first)
        ->and($client->getReportService()->getServiceContext())
        ->toBe($rebuilt->getServiceContext());
});

it('delegates hasValidAccessToken to token', function () {
    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('hasValidAccessToken')
        ->andReturnTrue();

    expect($this->client->hasValidAccessToken())->toBeTrue();
});

it('delegates hasValidRefreshToken to token', function () {
    $this->token_mock
        ->shouldReceive('getAttribute')
        ->once()
        ->with('hasValidRefreshToken')
        ->andReturnFalse();

    expect($this->client->hasValidRefreshToken())->toBeFalse();
});
