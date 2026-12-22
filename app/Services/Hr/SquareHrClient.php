<?php

namespace App\Services\Hr;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Psr\Http\Client\ClientInterface;
use Square\Environments;
use Square\Exceptions\SquareApiException;
use Square\Exceptions\SquareException;
use Square\SquareClient;

/** The only way HR code reaches Square, so the production check can't be skipped. */
class SquareHrClient
{
    /** @param ?ClientInterface $http Replaces the network in tests. */
    public function __construct(private ?ClientInterface $http = null) {}

    /**
     * Run a Square request.
     *
     * @template T
     *
     * @param  callable(SquareClient): T  $request
     * @return T
     *
     * @throws SquareHrException
     */
    public function call(callable $request): mixed
    {
        $client = $this->client();

        try {
            return $request($client);
        } catch (SquareApiException $e) {
            $errors = $e->getErrors();
            $details = array_values(array_filter(array_map(function ($error) {
                $code = $error->getCode();
                $detail = $error->getDetail();
                $field = $error->getField();
                $part = trim(($code ? "{$code}: " : '') . ($detail ?: ''));
                if ($field) {
                    $part .= " ({$field})";
                }
                return $part !== '' ? $part : null;
            }, $errors)));

            Log::error('HR Square request failed', [
                'status' => $e->getStatusCode(),
                'codes' => array_map(fn ($error) => $error->getCode(), $errors),
                'details' => $details,
            ]);

            $detailSuffix = $details !== [] ? ' (' . implode('; ', $details) . ')' : '';

            throw new SquareHrException(match ($e->getStatusCode()) {
                401 => 'Square rejected the access token. Check SQUARE_ACCESS_TOKEN and SQUARE_ENVIRONMENT.',
                403 => 'The Square access token does not have permission for this.',
                429 => 'Square is receiving too many requests. Try again in a minute.',
                default => "Square returned an error (status {$e->getStatusCode()}){$detailSuffix}.",
            }, $e->getStatusCode());
        } catch (SquareException $e) {
            Log::error('HR could not reach Square', ['exception' => $e::class]);

            throw new SquareHrException('Could not reach Square. Try again later.');
        }
    }

    private function client(): SquareClient
    {
        $environment = strtolower(trim((string) config('services.square.environment')));
        $token = (string) config('services.square.token');

        if (! in_array($environment, ['sandbox', 'production'], true)) {
            throw new SquareHrException('SQUARE_ENVIRONMENT must be "sandbox" or "production".');
        }
        if ($environment === 'production' && config('hr.square.allow_production') !== true) {
            throw new SquareHrException('HR is not allowed to use the production Square account. Set HR_SQUARE_ALLOW_PRODUCTION=true to allow it.');
        }
        if ($token === '') {
            throw new SquareHrException('Square is not set up: SQUARE_ACCESS_TOKEN is empty.');
        }

        $guzzleOptions = ['timeout' => 15, 'connect_timeout' => 5];
        if (! ini_get('curl.cainfo') && ! ini_get('openssl.cafile')) {
            $localCa = 'C:/wamp64/apps/phpmyadmin5.2.3/vendor/composer/ca-bundle/res/cacert.pem';
            if (file_exists($localCa)) {
                $guzzleOptions['verify'] = $localCa;
            }
        }

        return new SquareClient(token: $token, options: [
            'baseUrl' => ($environment === 'production' ? Environments::Production : Environments::Sandbox)->value,
            'client' => $this->http ?? new Client($guzzleOptions),
        ]);
    }
}
