<?php

namespace App\Services;

use App\Exceptions\Gumroad\GumroadLicenseNotFoundException;
use App\Exceptions\Gumroad\GumroadUnavailableException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpFoundation\Response;

class GumroadApi
{
    const string API_ROOT = 'https://api.gumroad.com/v2/';

    private Client $client;

    public function __construct(?Client $client = null)
    {
        $this->client = $client ?? new Client([
            'base_uri' => self::API_ROOT,
            'query' => [
                'access_token' => config('services.gumroad.token'),
            ],
        ]);
    }

    public function saleById(string $sale_id)
    {
        $contents = Cache::remember("gumroad:sales:$sale_id", Carbon::now()->addHour(),
            fn () => $this->client->get("sales/$sale_id")->getBody()->getContents()
        );
        $decoded = json_decode($contents, true);

        if ($decoded['success']) {
            return collect($decoded['sale']);
        }

        return null;
    }

    /**
     * @link https://app.gumroad.com/api#licenses
     *
     * @throws GuzzleException
     */
    public function verifyLicense(string $license): ResponseInterface
    {
        try {
            return $this->client->post('licenses/verify', [
                'json' => [
                    'product_permalink' => 'remarkable-to-obsidian',
                    'license_key' => $license,
                ],
            ])->withHeader('Content-Type', 'application/json');
        } catch (ClientException $e) {
            if ($e->getCode() === Response::HTTP_NOT_FOUND) {
                throw new GumroadLicenseNotFoundException(previous: $e);
            }

            throw new GumroadUnavailableException(previous: $e);
        } catch (GuzzleException $e) {
            throw new GumroadUnavailableException(previous: $e);
        }
    }
}
