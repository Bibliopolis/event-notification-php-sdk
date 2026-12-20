<?php

/*
 * *
 *  * Copyright 2022 eBay Inc.
 *  *
 *  * Licensed under the Apache License, Version 2.0 (the "License");
 *  * you may not use this file except in compliance with the License.
 *  * You may obtain a copy of the License at
 *  *
 *  *  http://www.apache.org/licenses/LICENSE-2.0
 *  *
 *  * Unless required by applicable law or agreed to in writing, software
 *  * distributed under the License is distributed on an "AS IS" BASIS,
 *  * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 *  * See the License for the specific language governing permissions and
 *  * limitations under the License.
 *  *
 */

namespace EventNotificationPHPSdk\lib;

use EventNotificationPHPSdk\lib\Constants;
use EventNotificationPHPSdk\lib\Oauth;
use EventNotificationPHPSdk\lib\Utils;
use GuzzleHttp\Client as Httpclient;

class Client {
    private $constants;
    private $cache;
    private $oauth;
	private $utils;

    function __construct() {
        $this->cache = new \LRUCache\LRUCache(1000);
        $this->constants = new Constants();
		$this->utils = new Utils($this->cache);
    }

	/**
	 * Create a destination to subscribe to for an eBay Notification.
	 *
	 * @param array $body
	 * @param array $config
	 * @return string public key
	 */
	public function createDestination(array $body, array $config) {
		$cacheId = 'destination_' . strtolower($body['name']);
		$this->utils->processCache($cacheId);
		try {
			$uri = $this->utils->getEndpoint('destination', $config['environment']);
			$accessToken = $this->getAppToken($config);
			$headers = array(
				'Authorization' => $this->constants::BEARER.$accessToken,
				'Content-Type' => $this->constants::HEADERS['APPLICATION_JSON']
			);
			$httpclient = new Httpclient();
			$notificationApiResponse = $httpclient->post($uri, [
				'headers' => $headers,
				'body' => json_encode($body),
			]);
			if ($notificationApiResponse === null || $notificationApiResponse->getStatusCode() !== $this->constants::HTTP_STATUS_CODE['OK']) {
				throw new \Exception("Create destination failed with " . $notificationApiResponse->getStatusCode() . " for " . $uri);
			}
			$responseBody = json_decode($notificationApiResponse->getBody(), true);
			$this->cache->put($cacheId, $notificationApiResponse->getBody()->getContents());
			return $responseBody;
		} catch(\Exception $e) {
			throw $e;
		}
	}

	/**
	 * Create a subscription for eBay Notification API.
	 *
	 * @param array $body
	 * @param array $config
	 * @return string public key
	 */
	public function createSubscription(array $body, array $config) {
		$cacheId = 'subscription_' . strtolower($body['topicId']);
		$this->utils->processCache($cacheId);
		try {
			$uri = $this->utils->getEndpoint('subscription', $config['environment']);
			$accessToken = $this->getAppToken($config);
			$headers = array(
				'Authorization' => $this->constants::BEARER.$accessToken,
				'Content-Type' => $this->constants::HEADERS['APPLICATION_JSON']
			);
			$httpclient = new Httpclient();
			$notificationApiResponse = $httpclient->post($uri, [
				'headers' => $headers,
				'body' => json_encode($body),
			]);
			if ($notificationApiResponse === null || $notificationApiResponse->getStatusCode() !== $this->constants::HTTP_STATUS_CODE['OK']) {
				throw new \Exception("Create subscription failed with " . $notificationApiResponse->getStatusCode() . " for " . $uri);
			}
			$responseBody = json_decode($notificationApiResponse->getBody(), true);
			$this->cache->put($cacheId, $notificationApiResponse->getBody()->getContents());
			return $responseBody;
		} catch(\Exception $e) {
			throw $e;
		}
	}

	/**
	 * Get app token.
	 *
	 * @param array $config
	 * @return application token
	 */
	private function getAppToken($config) {
		$this->oauth = new Oauth(array(
			'clientId' => $config['clientId'],
			'clientSecret' => $config['clientSecret'],
			'env' => $config['environment'],
			'redirectUri' => ''
		));
		$token = $this->oauth->getApplicationToken($config['environment']);
		return $token;
	}

	/**
	 * Get all possible destinations for eBay Notification API.
	 *
	 * @param array $params
	 * @param array $config
	 * @return string public key
	 */
	public function getDestinations($params, $config) {
		$cacheId = 'destinations';
		$this->utils->processCache($cacheId);
		try {
			$notificationApiEndpoint = $this->utils->getEndpoint('destination', $config['environment']);
			$accessToken = $this->getAppToken($config);
			$uri = $this->utils->appendEndpoint($notificationApiEndpoint, $params);
			$headers = array(
				'Authorization' => $this->constants::BEARER.$accessToken,
				'Content-Type' => $this->constants::HEADERS['APPLICATION_JSON']
			);
			$httpclient = new Httpclient();
			$notificationApiResponse = $httpclient->get($uri, [
				'headers' => $headers,
			]);
			if ($notificationApiResponse === null || $notificationApiResponse->getStatusCode() !== $this->constants::HTTP_STATUS_CODE['OK']) {
				throw new \Exception("Get destinations failed with " . $notificationApiResponse->getStatusCode() . " for " . $uri);
			}
			$responseBody = json_decode($notificationApiResponse->getBody(), true);
			$this->cache->put($cacheId, $notificationApiResponse->getBody()->getContents());
			return $responseBody;
		} catch(\Exception $e) {
			throw $e;
		}
	}

    /**
     * Look for the Public key in cache, if not found call eBay Notification API.
     * 
     * @param string $keyId
     * @param array $config
     * @return string public key
     */
    public function getPublicKey($keyId, $config) {
        $publicKey = $this->cache->get($keyId);
        if($publicKey !== null) {
            return $publicKey;
        }
        try {
            $notificationApiEndpoint = $config['environment'] === $this->constants::ENVIRONMENT['SANDBOX'] ?
                $this->constants::NOTIFICATION_API_ENDPOINT_SANDBOX :
                $this->constants::NOTIFICATION_API_ENDPOINT_PRODUCTION;
            $accessToken = $this->getAppToken($config);
            $uri = $notificationApiEndpoint.$keyId;
            $headers = array(
                'Authorization' => $this->constants::BEARER.$accessToken,
                'Content-Type' => $this->constants::HEADERS['APPLICATION_JSON']
            );
            $httpclient = new Httpclient();
            $notificationApiResponse = $httpclient->get($uri, [
                'headers' => $headers,
            ]);
            if ($notificationApiResponse === null || $notificationApiResponse->getStatusCode() !== $this->constants::HTTP_STATUS_CODE['OK']) {
                throw new \Exception("Public key retrieval failed with " . $notificationApiResponse->getStatusCode() . " for " . $uri);
            }
            $responseBody = json_decode($notificationApiResponse->getBody(), true);
            $this->cache->put($keyId, $notificationApiResponse->getBody()->getContents());
            return $responseBody;
        } catch(\Exception $e) {
            throw $e;
        }
    }
}

