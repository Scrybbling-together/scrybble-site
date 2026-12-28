<?php

namespace App\Services;

use App\Enums\GumroadSubscriptionEnd;
use App\Exceptions\Gumroad\GumroadLicenseNotFoundException;
use App\Exceptions\Gumroad\GumroadUnavailableException;
use App\Services\Gumroad\GumroadLicenseVerification;
use App\Services\Gumroad\GumroadPurchase;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use JsonException;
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
     * @throws GumroadLicenseNotFoundException Gumroad answered 404: it does not know this license
     * @throws GumroadUnavailableException anything else went wrong: network, 5xx, bad token, unreadable reply
     */
    public function verifyLicense(string $license): GumroadLicenseVerification
    {
        try {
            $reply = $this->client->post('licenses/verify', [
                'json' => [
                    'product_permalink' => 'remarkable-to-obsidian',
                    'license_key' => $license,
                ],
            ]);
        } catch (ClientException $e) {
            if ($e->getCode() === Response::HTTP_NOT_FOUND) {
                throw new GumroadLicenseNotFoundException(previous: $e);
            }

            throw new GumroadUnavailableException(previous: $e);
        } catch (GuzzleException $e) {
            throw new GumroadUnavailableException(previous: $e);
        }

        try {
            $data = json_decode($reply->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new GumroadUnavailableException(previous: $e);
        }

        if (! $data['success']) {
            return new GumroadLicenseVerification(accepted: false);
        }

        $purchase = $data['purchase'];

        return new GumroadLicenseVerification(
            accepted: true,
            uses: $data['uses'],
            purchase: new GumroadPurchase(
                orderNumber: $purchase['order_number'],
                saleId: $purchase['sale_id'],
                subscriptionId: $purchase['subscription_id'],
                subscriptionActive: collect(GumroadSubscriptionEnd::cases())
                    ->every(fn (GumroadSubscriptionEnd $end) => $purchase[$end->value] === null),
            ),
        );
    }
}
