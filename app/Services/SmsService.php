<?php

namespace App\Services;

use GuzzleHttp\Client;
use Illuminate\Http\JsonResponse;
use Throwable;

class SmsService
{
    protected Client $client;

    public function __construct(Client $client)
    {
        $this->client = $client;
    }

    /**
     * @param string $phone
     * @param string|array $content
     * @param string $template
     * @return JsonResponse
     */
    public function send(string $phone, string|array $content, string $template = 'verification'): array
    {
        try {
            $query = [
                'receptor' => $phone,
                'template' => $template,
            ];

            if (is_array($content)) {
                $query = array_merge($query, $content);
            } else {
                $query['token'] = $content;
            }

            $response = $this->client->get(
                config('services.verification.kavehNegarUrl') . config('services.verification.kavehNegarToken') . '/verify/lookup.json',
                [
                    'verify' => false,
                    'query' => $query
                ]
            );

            return json_decode($response->getBody()->getContents(), true);

        } catch (Throwable $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

}
