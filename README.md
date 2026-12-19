[![Laravel QuickBooks](.github/banner.png)](https://wearepixel.com.au/docs/laravel-quickbooks)

[![Latest Version on Packagist](https://img.shields.io/packagist/v/wearepixel/laravel-quickbooks.svg)](https://packagist.org/packages/wearepixel/laravel-quickbooks)
[![PHP Version](https://img.shields.io/packagist/php-v/wearepixel/laravel-quickbooks.svg)](https://packagist.org/packages/wearepixel/laravel-quickbooks)
[![Total Downloads](https://img.shields.io/packagist/dt/wearepixel/laravel-quickbooks.svg)](https://packagist.org/packages/wearepixel/laravel-quickbooks)
[![License](https://img.shields.io/packagist/l/wearepixel/laravel-quickbooks.svg)](https://packagist.org/packages/wearepixel/laravel-quickbooks)

Connect a Laravel app to QuickBooks Online. The package wraps Intuit's [QuickBooks PHP SDK](https://github.com/intuit/QuickBooks-V3-PHP-SDK) and adds the OAuth 2.0 connect flow, token storage per user and access token refresh. Full documentation is at [wearepixel.com.au/docs/laravel-quickbooks](https://wearepixel.com.au/docs/laravel-quickbooks).

## Requirements

- PHP 8.3+
- Laravel 10, 11 or 12

## Installation

```bash
composer require wearepixel/laravel-quickbooks
php artisan migrate
```

Add the trait to your user model:

```php
use Wearepixel\QuickBooks\HasQuickBooksToken;

class User extends Authenticatable
{
    use HasQuickBooksToken;
}
```

Set the keys of your [Intuit Developer](https://developer.intuit.com/) app, and add `https://your-app.test/quickbooks/token` to its redirect URIs:

```bash
QUICKBOOKS_CLIENT_ID=
QUICKBOOKS_CLIENT_SECRET=
```

## Usage

Send a logged-in user to `/quickbooks/connect` to link their QuickBooks company. After that, resolve the client and call the SDK through it:

```php
use Wearepixel\QuickBooks\Client;

$company = app(Client::class)->getDataService()->getCompanyInfo();
```

Expired access tokens are refreshed for you.

By default any logged-in user can open the connect page. See [Connecting an Account](https://wearepixel.com.au/docs/laravel-quickbooks/v2/connecting-an-account) to restrict it, and the rest of the docs for the `quickbooks` middleware, reports, queued jobs and configuration.

## Upgrading from 1.x

See the [upgrade guide](https://wearepixel.com.au/docs/laravel-quickbooks/v2/upgrade-guide).

## Testing

```bash
./vendor/bin/pest
```

## License

MIT
