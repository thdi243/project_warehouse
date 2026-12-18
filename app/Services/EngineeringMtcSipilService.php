<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EngineeringMtcSipilService
{
    private string $baseUrl;
    private string $apiKey;
    private int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.engineering.url', 'http://127.0.0.1:8000'), '/');
        $this->apiKey  = (string) config('services.engineering.api_key', '');
        $this->timeout = (int) config('services.engineering.timeout', 15);
    }

    private function client()
    {
        $headers = [
            'Accept' => 'application/json',
        ];

        if ($this->apiKey !== '') {
            $headers['X-API-KEY'] = $this->apiKey;
        }

        return Http::withHeaders($headers)->timeout($this->timeout);
    }

    private function endpoint(string $path): string
    {
        return $this->baseUrl . '/api/mtc/sipil-user/' . ltrim($path, '/');
    }

    private function formatResponse(Response $response): array
    {
        $json = $response->json();

        if (!is_array($json)) {
            return [
                'status'      => false,
                'http_status' => $response->status() ?: 502,
                'message'     => 'Respons tidak valid dari server API Engineering.',
            ];
        }

        $json['http_status'] = $response->status();
        return $json;
    }

    private function handleException(\Throwable $e, string $context): array
    {
        Log::error("EngineeringMtcSipilService [{$context}]: " . $e->getMessage());

        return [
            'status'      => false,
            'http_status' => 502,
            'message'     => 'Tidak dapat terhubung ke server API Engineering.',
        ];
    }

    public function getConfig(string $dept = 'warehouse'): array
    {
        try {
            $response = $this->client()->get($this->endpoint('config'), [
                'dept' => $dept,
            ]);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'getConfig');
        }
    }

    public function getAgenda(array $params): array
    {
        try {
            $response = $this->client()->get($this->endpoint('agenda'), $params);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'getAgenda');
        }
    }

    public function store(array $payload): array
    {
        try {
            $response = $this->client()->post($this->endpoint('store'), $payload);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'store');
        }
    }

    public function getData(array $filters): array
    {
        try {
            $response = $this->client()->get($this->endpoint('data'), $filters);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'getData');
        }
    }

    public function getDetail(int $id): array
    {
        try {
            $response = $this->client()->get($this->endpoint("detail/{$id}"));
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'getDetail');
        }
    }

    public function update(int $id, array $payload): array
    {
        try {
            $response = $this->client()->post($this->endpoint("update/{$id}"), $payload);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'update');
        }
    }

    public function delete(int $id, string $sourceApp = 'warehouse'): array
    {
        try {
            $response = $this->client()->delete($this->endpoint("delete/{$id}") . '?source_app=' . urlencode($sourceApp));
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'delete');
        }
    }

    public function getTracking(int $id): array
    {
        try {
            $response = $this->client()->get($this->endpoint("tracking/{$id}"));
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'getTracking');
        }
    }

    public function downloadPdf(int $id): Response|array
    {
        try {
            $headers = [];
            if ($this->apiKey !== '') {
                $headers['X-API-KEY'] = $this->apiKey;
            }

            return Http::withHeaders($headers)
                ->timeout($this->timeout)
                ->get($this->endpoint("download/{$id}"));
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'downloadPdf');
        }
    }

    public function getApprovals(array $params): array
    {
        try {
            $response = $this->client()->get($this->endpoint('approvals'), $params);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'getApprovals');
        }
    }

    public function approve(int $approvalId, array $payload): array
    {
        try {
            $response = $this->client()->post($this->endpoint("approvals/{$approvalId}/approve"), $payload);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'approve');
        }
    }

    public function reject(int $approvalId, array $payload): array
    {
        try {
            $response = $this->client()->post($this->endpoint("approvals/{$approvalId}/reject"), $payload);
            return $this->handleException($e, 'reject');
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'reject');
        }
    }

    public function massApprove(array $payload): array
    {
        try {
            $response = $this->client()->post($this->endpoint('approvals/mass-approve'), $payload);
            return $this->formatResponse($response);
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'massApprove');
        }
    }

    public function massReject(array $payload): array
    {
        try {
            $response = $this->client()->post($this->endpoint('approvals/mass-reject'), $payload);
            return $this->handleException($e, 'massReject');
        } catch (ConnectionException|\Throwable $e) {
            return $this->handleException($e, 'massReject');
        }
    }
}
