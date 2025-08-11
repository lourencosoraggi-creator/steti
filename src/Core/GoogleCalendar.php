<?php

namespace App\Core;

use Google_Client;
use Google_Service_Calendar;
use Exception;

class GoogleCalendar
{
    private $client;
    private $service;

    public function __construct()
    {
        $this->client = new Google_Client();
        $this->client->setApplicationName('Clinic Appointment Scheduler');
        $this->client->setScopes(Google_Service_Calendar::CALENDAR);

        $credentialsPath = __DIR__ . '/../../credentials.json';
        if (file_exists($credentialsPath)) {
            $this->client->setAuthConfig($credentialsPath);
        } else {
            throw new Exception('Please configure your credentials.json file.');
        }

        $this->client->setAccessType('offline');
        $this->client->setPrompt('select_account consent');

        $this->service = new Google_Service_Calendar($this->client);
    }

    public function getAuthUrl()
    {
        return $this->client->createAuthUrl();
    }

    public function fetchAccessTokenWithAuthCode($authCode)
    {
        return $this->client->fetchAccessTokenWithAuthCode($authCode);
    }

    public function setAccessToken($accessToken)
    {
        if (is_string($accessToken)) {
            $accessToken = json_decode($accessToken, true);
        }
        $this->client->setAccessToken($accessToken);
    }

    public function isAccessTokenExpired()
    {
        return $this->client->isAccessTokenExpired();
    }

    public function refreshAccessToken($refreshToken)
    {
        return $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
    }

    public function getClient()
    {
        return $this->client;
    }

    public function listEvents($calendarId = 'primary')
    {
        $optParams = [
            'maxResults' => 250,
            'orderBy' => 'startTime',
            'singleEvents' => true,
            'timeMin' => date('c'),
        ];
        $results = $this->service->events->listEvents($calendarId, $optParams);
        return $results->getItems();
    }

    public function createEvent($calendarId, $eventData)
    {
        $event = new \Google_Service_Calendar_Event($eventData);
        return $this->service->events->insert($calendarId, $event);
    }
}
