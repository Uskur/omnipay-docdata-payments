<?php

namespace Omnipay\DocdataPayments\Tests\Message;

use Omnipay\Common\Message\RequestInterface;
use Omnipay\DocdataPayments\Message\OnePageCompleteAuthorizeResponse;
use Omnipay\DocdataPayments\Message\StatusResponse;
use PHPUnit\Framework\TestCase;

class StatusResponseTest extends TestCase
{
    public function testPendingUsesMostRecentPaymentAttempt(): void
    {
        $request = $this->createMock(RequestInterface::class);
        $data = json_decode(json_encode([
            'statusSuccess' => [
                'success' => ['code' => 'SUCCESS'],
                'report' => [
                    'payment' => [
                        [
                            'paymentMethod' => 'CREDITCARD',
                            'authorization' => ['status' => 'CANCELED'],
                        ],
                        [
                            'paymentMethod' => 'BANK_TRANSFER',
                            'authorization' => ['status' => 'AUTHORIZED'],
                        ],
                    ],
                    'approximateTotals' => [
                        'totalRegistered' => 100,
                        'totalCaptured' => 0,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);

        $response = new StatusResponse($request, $data);

        $this->assertTrue($response->isPending());
    }

    public function testUnknownAuthorizationStatusIsNotPending(): void
    {
        $response = new StatusResponse(
            $this->createMock(RequestInterface::class),
            $this->statusData('REFUSED', 'CREDITCARD'),
        );

        $this->assertFalse($response->isPending());
        $this->assertFalse($response->isCancelled());
    }

    public function testCanceledAuthorizationIsCanceled(): void
    {
        $response = new StatusResponse(
            $this->createMock(RequestInterface::class),
            $this->statusData('CANCELED', 'CREDITCARD'),
        );

        $this->assertFalse($response->isPending());
        $this->assertTrue($response->isCancelled());
    }

    public function testCompleteAuthorizationPreservesCanceledStatus(): void
    {
        $response = new OnePageCompleteAuthorizeResponse(
            $this->createMock(RequestInterface::class),
            $this->statusData('CANCELED', 'CREDITCARD'),
        );

        $this->assertTrue($response->isCancelled());
    }

    private function statusData(string $authorizationStatus, string $paymentMethod): object
    {
        return json_decode(json_encode([
            'statusSuccess' => [
                'success' => ['code' => 'SUCCESS'],
                'report' => [
                    'payment' => [
                        'paymentMethod' => $paymentMethod,
                        'authorization' => ['status' => $authorizationStatus],
                    ],
                    'approximateTotals' => [
                        'totalRegistered' => 0,
                        'totalShopperPending' => 0,
                        'totalAcquirerPending' => 0,
                        'totalAcquirerApproved' => 0,
                        'totalCaptured' => 0,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR), false, 512, JSON_THROW_ON_ERROR);
    }
}
