<?php

namespace MichaelOrenda\Etherpad;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use MichaelOrenda\Etherpad\Exceptions\EtherpadException;

/**
 * Class EtherpadClient
 *
 * A lightweight Etherpad API client supporting v1 API.
 * Works with any PHP framework or vanilla PHP.
 */
class EtherpadClient
{
    protected string $apiUrl;
    protected string $apiKey;
    protected ?Client $client;

    /**
     * EtherpadClient constructor.
     *
     * @param string $apiUrl Base URL to Etherpad (e.g. http://localhost:9001)
     * @param string $apiKey The API key from APIKEY.txt
     */
    public function __construct(string $apiUrl, string $apiKey)
    {
        $this->apiUrl = rtrim($apiUrl, '/');
        $this->apiKey = $apiKey;
        $this->client = class_exists(Client::class) ? new Client() : null;
    }

    /**
     * Make a request to the Etherpad API.
     */
    protected function request(string $endpoint, array $params = []): array
    {
        $params['apikey'] = $this->apiKey;
        $url = "{$this->apiUrl}/api/1/{$endpoint}";

        try {
            if ($this->client) {
                $response = $this->client->post($url, ['form_params' => $params]);
                $json = json_decode($response->getBody()->getContents(), true);
            } else {
                // Fallback to native curl if Guzzle is not installed
                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST => true,
                    CURLOPT_POSTFIELDS => http_build_query($params),
                    CURLOPT_SSL_VERIFYPEER => false,
                ]);
                $response = curl_exec($ch);
                curl_close($ch);
                $json = json_decode($response, true);
            }

            if (!isset($json['code']) || $json['code'] !== 0) {
                throw new EtherpadException($json['message'] ?? 'Unknown Etherpad API error');
            }

            return $json['data'] ?? [];

        } catch (RequestException $e) {
            throw new EtherpadException('HTTP Request failed: ' . $e->getMessage());
        }
    }

    // -------------------------------------------------
    // Core API Wrappers
    // -------------------------------------------------

    public function createGroup(): string
    {
        $data = $this->request('createGroup');
        return $data['groupID'];
    }

    public function createGroupPad(string $groupID, string $padName, string $text = ''): string
    {
        $data = $this->request('createGroupPad', [
            'groupID' => $groupID,
            'padName' => $padName,
            'text' => $text
        ]);
        return $data['padID'];
    }

    public function listPads(string $groupID): array
    {
        $data = $this->request('listPads', ['groupID' => $groupID]);
        return $data['padIDs'] ?? [];
    }

    public function deletePad(string $padID): bool
    {
        $this->request('deletePad', ['padID' => $padID]);
        return true;
    }

    public function getReadOnlyID(string $padID): string
    {
        $data = $this->request('getReadOnlyID', ['padID' => $padID]);
        return $data['readOnlyID'];
    }

    public function createAuthor(string $name, string $externalID): string
    {
        $data = $this->request('createAuthorIfNotExistsFor', [
            'name' => $name,
            'authorMapper' => $externalID
        ]);
        return $data['authorID'];
    }

    public function createSession(string $groupID, string $authorID, int $validUntil): string
    {
        $data = $this->request('createSession', [
            'groupID' => $groupID,
            'authorID' => $authorID,
            'validUntil' => $validUntil
        ]);
        return $data['sessionID'];
    }

    public function getText(string $padID): string
    {
        $data = $this->request('getText', ['padID' => $padID]);
        return $data['text'] ?? '';
    }

    public function setText(string $padID, string $text): bool
    {
        $this->request('setText', ['padID' => $padID, 'text' => $text]);
        return true;
    }

    public function getHTML(string $padID): string
    {
        $data = $this->request('getHTML', ['padID' => $padID]);
        return $data['html'] ?? '';
    }

    public function listAllPads(): array
    {
        $data = $this->request('listAllPads');
        return $data['padIDs'] ?? [];
    }
}
