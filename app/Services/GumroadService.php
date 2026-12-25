<?php

namespace App\Services;

use App\Exceptions\Gumroad\GumroadLicenseNotFoundException;
use App\Exceptions\Gumroad\GumroadUnavailableException;
use Illuminate\Support\Facades\Auth;

class GumroadService
{
    public function __construct(private GumroadApi $gumroadApi) {}

    public function licenseInfo(): ?array
    {
        $licenseObj = Auth::user()->gumroadLicense;
        if ($licenseObj === null) {
            return null;
        }
        $license = $licenseObj->license;
        $response = ['license' => $license];
        $isLifetime = boolval($licenseObj->lifetime);

        try {
            $verification = $this->gumroadApi->verifyLicense($license);
        } catch (GumroadLicenseNotFoundException) {
            $response['exists'] = false;
            $response['lifetime'] = $isLifetime;

            return $response;
        } catch (GumroadUnavailableException $e) {
            report($e);

            $response['exists'] = null;
            $response['lifetime'] = $isLifetime;

            return $response;
        }

        $purchase = $verification->purchase;

        $response['exists'] = true;
        $response['licenseInformation'] = [
            'uses' => $verification->uses,
            'order_number' => $purchase->orderNumber,
            'sale_id' => $purchase->saleId,
            'subscription_id' => $purchase->subscriptionId,
            'active' => $purchase->subscriptionActive,
        ];
        $response['lifetime'] = $isLifetime;

        return $response;
    }
}
